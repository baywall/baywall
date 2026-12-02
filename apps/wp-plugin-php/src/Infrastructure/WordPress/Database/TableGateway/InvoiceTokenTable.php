<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Database\TableGateway;

use Baywall\Core\Application\Port\Clock;
use Baywall\Core\Domain\Entity\InvoiceToken;
use Baywall\Core\Domain\ValueObject\UnixTimestamp;
use Baywall\Core\Infrastructure\WordPress\Database\MyWpdb;
use Baywall\Core\Infrastructure\WordPress\Database\TableNameProvider;
use Baywall\Core\Infrastructure\WordPress\Database\Record\InvoiceTokenTableRecord;
use Baywall\Core\Infrastructure\WordPress\ValueObject\WpInvoiceTokenHashString;

/**
 * 請求書トークンの情報を記録するテーブル
 */
class InvoiceTokenTable {

	private readonly MyWpdb $wpdb;
	private readonly string $table_name;

	public function __construct( MyWpdb $wpdb, TableNameProvider $table_name_provider, private readonly Clock $clock ) {
		$this->wpdb       = $wpdb;
		$this->table_name = $table_name_provider->invoiceToken();
	}

	public function get( WpInvoiceTokenHashString $wp_invoice_token_hash ): ?InvoiceTokenTableRecord {
		$sql = $this->wpdb->named_prepare(
			<<<SQL
				SELECT `invoice_id`, `invoice_token_hash`, `expires_at`, `revoked_at`
				FROM `{$this->table_name}`
				WHERE `invoice_token_hash` = :invoice_token_hash
				LIMIT 1
			SQL,
			array(
				':invoice_token_hash' => $wp_invoice_token_hash->value(),
			)
		);

		$record = $this->wpdb->get_row( $sql );

		return $record instanceof \stdClass ? new InvoiceTokenTableRecord( $record ) : null;
	}

	public function add( InvoiceToken $invoice_token ): void {
		if ( $invoice_token->revokedAt() !== null ) {
			// 新規追加時、無効化日時はnull
			throw new \InvalidArgumentException( '[41E831F5] When adding a new invoice token, revoked_at must be null.' );
		}

		$now = $this->clock->now()->value();

		$result = $this->wpdb->insert(
			$this->table_name,
			array(
				'invoice_id'         => $invoice_token->invoiceId()->ulid(),
				'invoice_token_hash' => WpInvoiceTokenHashString::from( $invoice_token->token() )->value(),
				'expires_at'         => $invoice_token->expiresAt()->value(),
				'revoked_at'         => null, // 追加時はrevoked_atはNULLで登録
				'created_at'         => $now,
				'updated_at'         => $now,
			),
			array( '%s', '%s', '%d', '%d', '%d', '%d' )
		);

		if ( $result !== 1 ) {
			throw new \RuntimeException( '[B3EE1AE3] Failed to insert invoice token record.' );
		}
	}

	/**
	 * 有効な請求書トークン（`revoked_at IS NULL`）のみを無効化し、無効化できた場合にtrueを返します
	 *
	 * `revoked_at` が NULL → 値 に遷移するため、同一秒内の実行でも affected rows は必ず1になります。
	 * 0行は「他のリクエストが先に無効化した」ことを表します。
	 */
	public function revokeIfActive( InvoiceToken $invoice_token ): bool {
		if ( $invoice_token->revokedAt() === null ) {
			throw new \InvalidArgumentException( '[E363C405] revoked_at must not be null when revoking an active invoice token.' );
		}

		$result = $this->wpdb->query(
			$this->wpdb->named_prepare(
				<<<SQL
					UPDATE `{$this->table_name}`
					SET `revoked_at` = :revoked_at, `updated_at` = :updated_at
					WHERE `invoice_token_hash` = :invoice_token_hash
					AND `invoice_id` = :invoice_id
					AND `revoked_at` IS NULL
				SQL,
				array(
					// ※ `expires_at`は更新しないこと
					':revoked_at'         => $invoice_token->revokedAt()->value(),
					':updated_at'         => $this->clock->now()->value(),
					':invoice_token_hash' => WpInvoiceTokenHashString::from( $invoice_token->token() )->value(),
					':invoice_id'         => $invoice_token->invoiceId()->ulid(),
				)
			)
		);

		return $result === 1;
	}

	/**
	 * 指定した日時よりも前に作成されたレコードを削除します
	 * ※ ただし、削除の対象となるのは「期限切れ」または「無効化された」レコードに限定
	 */
	public function deleteByCreatedAt( UnixTimestamp $target_time ): void {
		$current_time = $this->clock->now();

		$this->wpdb->query(
			$this->wpdb->named_prepare(
				<<<SQL
					DELETE FROM `{$this->table_name}`
					WHERE `created_at` < :target_time
					AND ( `expires_at` < :current_time OR `revoked_at` IS NOT NULL )
				SQL,
				array(
					':target_time'  => $target_time->value(),
					':current_time' => $current_time->value(),
				)
			)
		);
	}
}
