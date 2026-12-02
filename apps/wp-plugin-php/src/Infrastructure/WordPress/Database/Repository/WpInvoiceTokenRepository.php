<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Database\Repository;

use Baywall\Core\Domain\Entity\InvoiceToken;
use Baywall\Core\Domain\Exception\AuthenticationFailedException;
use Baywall\Core\Domain\Repository\InvoiceTokenRepository;
use Baywall\Core\Domain\ValueObject\InvoiceId;
use Baywall\Core\Domain\ValueObject\InvoiceTokenString;
use Baywall\Core\Domain\ValueObject\UnixTimestamp;
use Baywall\Core\Infrastructure\WordPress\Database\Record\InvoiceTokenTableRecord;
use Baywall\Core\Infrastructure\WordPress\Database\TableGateway\InvoiceTokenTable;
use Baywall\Core\Infrastructure\WordPress\ValueObject\WpInvoiceTokenHashString;

class WpInvoiceTokenRepository implements InvoiceTokenRepository {
	public function __construct( private readonly InvoiceTokenTable $invoice_token_table ) {}

	/**
	 * 指定した請求書トークン文字列に合致する請求書トークン情報を取得します。
	 *
	 * @throws AuthenticationFailedException トークン文字列の形式が不正な場合
	 */
	public function get( InvoiceTokenString $invoice_token_string ): ?InvoiceToken {
		return $this->toEntity( $invoice_token_string, $this->invoice_token_table->get( $this->toHash( $invoice_token_string ) ) );
	}

	/** @inheritdoc */
	public function add( InvoiceToken $invoice_token ): void {
		$this->invoice_token_table->add( $invoice_token );
	}

	/** @inheritdoc */
	public function revokeIfActive( InvoiceToken $invoice_token ): bool {
		return $this->invoice_token_table->revokeIfActive( $invoice_token );
	}

	/** @inheritdoc */
	public function deleteByCreatedAt( UnixTimestamp $target_time ): void {
		$this->invoice_token_table->deleteByCreatedAt( $target_time );
	}

	/**
	 * 請求書トークン文字列をDB検索用のハッシュに変換します
	 *
	 * @throws AuthenticationFailedException トークン文字列の形式が不正な場合
	 */
	private function toHash( InvoiceTokenString $invoice_token_string ): WpInvoiceTokenHashString {
		try {
			return WpInvoiceTokenHashString::from( $invoice_token_string );
		} catch ( \InvalidArgumentException $e ) {
			// 不正なトークンの場合は認証失敗として例外をスロー
			throw new AuthenticationFailedException( $e->getMessage(), 0, $e );
		}
	}

	private function toEntity( InvoiceTokenString $invoice_token_string, ?InvoiceTokenTableRecord $record ): ?InvoiceToken {
		return $record !== null ? InvoiceToken::create(
			InvoiceId::fromUlidValue( $record->invoiceIdValue() ),
			$invoice_token_string,
			UnixTimestamp::from( $record->expiresAtValue() ),
			$record->revokedAtValue() !== null ? UnixTimestamp::from( $record->revokedAtValue() ) : null
		) : null;
	}
}
