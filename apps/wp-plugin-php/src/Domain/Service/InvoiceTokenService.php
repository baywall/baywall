<?php
declare(strict_types=1);

namespace Baywall\Core\Domain\Service;

use Baywall\Core\Constant\Config;
use Baywall\Core\Domain\Entity\InvoiceToken;
use Baywall\Core\Domain\Exception\AuthenticationFailedException;
use Baywall\Core\Domain\Repository\InvoiceTokenRepository;
use Baywall\Core\Domain\ValueObject\InvoiceId;
use Baywall\Core\Domain\ValueObject\InvoiceTokenString;
use Baywall\Core\Domain\ValueObject\UnixTimestamp;

class InvoiceTokenService {
	public function __construct(
		private readonly InvoiceTokenGenerator $invoice_token_generator,
		private readonly InvoiceTokenRepository $invoice_token_repository
	) {}

	/**
	 * 請求書トークンを発行します
	 */
	public function issue( InvoiceId $invoice_id ): InvoiceToken {
		$new_invoice_token = InvoiceToken::create(
			$invoice_id,
			$this->invoice_token_generator->generateInvoiceTokenString(),
			$this->invoice_token_generator->getExpiresAt(),
			null // 請求書トークン生成時、`revoked_at`はnullに設定
		);

		$this->invoice_token_repository->add( $new_invoice_token );

		return $new_invoice_token;
	}

	/**
	 * トークンローテーションを実行します
	 *
	 * トランザクション内で呼び出すこと。
	 * （古い請求書トークンの無効化と新しい請求書トークンの追加をアトミックに行うため）
	 *
	 * 請求書トークンの取得は呼び出し前・トランザクション外で行うこと。トランザクション内で同じ行を
	 * 通常の SELECT で読み直してから更新すると MariaDB が `ERROR 1020`（500）を返す。
	 *
	 * @param InvoiceToken  $invoice_token 取得済みの請求書トークン
	 * @param UnixTimestamp $now           判定の基準とする現在時刻
	 */
	public function rotation( InvoiceToken $invoice_token, UnixTimestamp $now ): InvoiceToken {

		// 以下の場合は例外をスロー
		// - 無効化された請求書トークン
		// - 期限切れの請求書トークン
		if ( $invoice_token->isRevoked() || $invoice_token->isExpired( $now ) ) {
			throw new AuthenticationFailedException( '[1109F03D] Invalid invoice token.' );
		}

		// 古い請求書トークンを無効化。0行なら他のリクエストが先にローテーションしている
		$invoice_token->revoke( $now );
		if ( ! $this->invoice_token_repository->revokeIfActive( $invoice_token ) ) {
			throw new AuthenticationFailedException( '[8885F6C8] Invoice token was rotated by another request.' );
		}

		// 新しい請求書トークンを生成して保存
		$new_invoice_token = InvoiceToken::create(
			$invoice_token->invoiceId(),
			$this->invoice_token_generator->generateInvoiceTokenString(),
			$this->invoice_token_generator->getExpiresAt(),
			null // 請求書トークン生成時、`revoked_at`はnullに設定
		);
		$this->invoice_token_repository->add( $new_invoice_token );

		return $new_invoice_token;
	}

	/**
	 * 請求書トークンを無効化します
	 *
	 * @param UnixTimestamp $now 判定の基準とする現在時刻
	 */
	public function revoke( InvoiceTokenString $invoice_token_string, UnixTimestamp $now ): void {
		$invoice_token = $this->invoice_token_repository->get( $invoice_token_string );

		if ( $invoice_token === null || $invoice_token->isRevoked() ) {
			// トークンが存在しない、または既に無効化されている場合は何もしない
			return;
		}

		$invoice_token->revoke( $now );
		// 0行は他のリクエストが先に無効化したことを表すため、冪等成功として扱う
		$this->invoice_token_repository->revokeIfActive( $invoice_token );
	}

	/** 古い請求書トークンデータを削除します */
	public function purgeOldRepositoryData( UnixTimestamp $now ): void {
		$expiration_threshold = $now->addSeconds( -Config::INVOICE_TOKEN_DATA_EXPIRATION );
		$this->invoice_token_repository->deleteByCreatedAt( $expiration_threshold );
	}
}
