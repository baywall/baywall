<?php
declare(strict_types=1);

namespace Baywall\Core\Application\UseCase;

use Baywall\Core\Application\Logging\AppLogService;
use Baywall\Core\Application\Logging\AuditLogService;
use Baywall\Core\Application\Service\AppContractCrawlService;
use Baywall\Core\Application\Port\Clock;
use Baywall\Core\Application\Service\ConfirmationsService;
use Baywall\Core\Application\Service\TransactionRunner;
use Baywall\Core\Application\Port\InvoiceTokenCookieProvider;
use Baywall\Core\Application\Service\TokenCookieService;
use Baywall\Core\Domain\Exception\AuthenticationFailedException;
use Baywall\Core\Domain\Exception\PaymentNotCompletedException;
use Baywall\Core\Domain\Repository\ChainRepository;
use Baywall\Core\Domain\Repository\InvoiceTokenRepository;
use Baywall\Core\Domain\Service\InvoiceService;
use Baywall\Core\Domain\Service\InvoiceTokenService;
use Baywall\Core\Domain\ValueObject\InvoiceTokenString;
use Baywall\Core\Application\Port\CookieWriter;

/**
 * 請求書トークンとアクセストークン(+リフレッシュトークン)の引き換えを行うクラス
 *
 * オンチェーンの解除記録の有無と待機ブロックの判定(`ConfirmationsSpecification`)で請求書トークンの持ち主の確定を行います。
 * 待機ブロック未達は未確認(402)として扱われます。
 * また、オンチェーンの解除時請求書IDが引き換え中の請求書と一致しない場合は認証失敗(401)として拒否します。
 * 失効済み・期限切れの請求書トークンは、支払い確認の有無にかかわらず認証失敗(401)として拒否します。
 */
class IssueAccessTokenByInvoiceToken {
	public function __construct(
		private readonly AppLogService $app_log_service,
		private readonly TransactionRunner $transaction_runner,
		private readonly TokenCookieService $token_cookie_service,
		private readonly CookieWriter $cookie_writer,
		private readonly InvoiceTokenService $invoice_token_service,
		private readonly InvoiceTokenCookieProvider $invoice_token_cookie_provider,
		private readonly InvoiceService $invoice_service,
		private readonly InvoiceTokenRepository $invoice_token_repository,
		private readonly ConfirmationsService $confirmations_service,
		private readonly ChainRepository $chain_repository,
		private readonly AppContractCrawlService $app_contract_crawl_service,
		private readonly Clock $clock,
		private readonly AuditLogService $audit_log_service
	) {}

	public function handle( string $invoice_token_string_value ): void {
		$now                  = $this->clock->now();
		$invoice_token_string = InvoiceTokenString::from( $invoice_token_string_value );

		// 取得は `transactional()` の外で行う。トランザクション内で同じ行を読み直してから更新すると
		// MariaDB が `ERROR 1020` を返すため、取得位置をトランザクション内へ戻さないこと。
		$invoice_token = $this->invoice_token_repository->get( $invoice_token_string );
		if ( $invoice_token === null ) {
			throw new AuthenticationFailedException( '[BCD15F61] Invalid invoice token.' );
		}

		// 請求書トークンから発行した請求書を取得
		$invoice = $this->invoice_service->getByValidInvoiceToken( $invoice_token, $now );

		// 支払いの確認が取れた場合の解除時請求書IDを取得
		$confirmed_invoice_id = $this->confirmations_service->confirmedInvoiceId( $invoice->chainId(), $invoice->postId(), $invoice->buyerAddress() );

		if ( $confirmed_invoice_id === null ) {
			// (まだ)支払いが確認できない場合は請求書トークンのローテーションを行い、例外をスロー
			// ※この後ブロックに取り込まれる可能性もあるのでCookieの無効化は行わない

			// 請求書トークンのローテーション
			$new_invoice_token = $this->transaction_runner->transactional(
				function () use ( $invoice_token, $now ) {
					return $this->invoice_token_service->rotation( $invoice_token, $now );
				}
			);

			// Cookieはレスポンスヘッダとして即時書き込まれ、DBロールバックでは戻せないため、
			// コミット後に書き込む（ロールバック時にDBとCookieが不整合にならないようにする）
			$new_invoice_token_cookie = $this->invoice_token_cookie_provider->get( $new_invoice_token );
			$this->cookie_writer->set( $new_invoice_token_cookie );

			throw new PaymentNotCompletedException( "[694039A0] Payment not found for invoice: {$invoice}" );
		}

		if ( ! $confirmed_invoice_id->equals( $invoice->id() ) ) {
			// オンチェーンの invoiceId は (signer, postId, buyer) ごとに不変のため、この不一致が解消されることはない。
			// 他人の請求書トークンで引き換えようとする無支払いの攻撃を拒否し、状態を一切変更しない。
			throw new AuthenticationFailedException( "[179B2865] Invoice ID mismatch. on-chain: {$confirmed_invoice_id}, issued: {$invoice}" );
		}

		// 支払いが確認できた場合は販売履歴を更新し、リフレッシュトークンとアクセストークンを発行

		// 販売履歴を更新
		try {
			$chain = $this->chain_repository->get( $invoice->chainId() );
			if ( null === $chain ) {
				// chain テーブルに存在しないチェーンは販売履歴を更新できないためクロールのみスキップする
				$this->app_log_service->warn( "[D7A6B355] Chain with ID {$invoice->chainId()} does not exist. Skipping crawl for this chain." );
			} else {
				$this->app_contract_crawl_service->crawl( $chain );
			}
		} catch ( \Throwable $e ) {
			$this->app_log_service->error( $e );
			// 再スローはせずに処理を続行する
		}

		// 購入者ウォレットアドレスを取得
		$buyer_address = $invoice->buyerAddress();

		// リフレッシュトークン/アクセストークンを発行し、クッキーに保存
		$this->token_cookie_service->issueAndSetCookies( $buyer_address );

		// 請求書トークンは無効化してCookieから削除
		$this->invoice_token_service->revoke( $invoice_token_string, $now );
		$expired_invoice_token_cookie = $this->invoice_token_cookie_provider->getExpired();
		$this->cookie_writer->set( $expired_invoice_token_cookie );

		// 非ログイン（ゲスト）のため user_id では区別できないので、実行者の wallet アドレスを message に入れる
		// 請求書トークンの値は記録しない
		$this->audit_log_service->info( 'auth_login_invoice', "Invoice token login succeeded. postId: {$invoice->postId()}, buyerAddress: {$invoice->buyerAddress()}" );
	}
}
