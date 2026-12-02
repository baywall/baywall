<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Database\TableGateway;

use Baywall\Core\Application\Port\Clock;
use Baywall\Core\Application\ValueObject\Erc4361NonceString;
use Baywall\Core\Domain\ValueObject\Address;
use Baywall\Core\Domain\ValueObject\UnixTimestamp;
use Baywall\Core\Infrastructure\WordPress\Database\MyWpdb;
use Baywall\Core\Infrastructure\WordPress\Database\TableNameProvider;
use Baywall\Core\Infrastructure\WordPress\Database\Record\Erc4361NonceTableRecord;

class Erc4361NonceTable {

	private readonly MyWpdb $wpdb;
	private readonly string $table_name;

	public function __construct( MyWpdb $wpdb, TableNameProvider $table_name_provider, private readonly Clock $clock ) {
		$this->wpdb       = $wpdb;
		$this->table_name = $table_name_provider->erc4361Nonce();
	}

	public function get( Address $address ): ?Erc4361NonceTableRecord {
		$sql = $this->wpdb->named_prepare(
			<<<SQL
				SELECT `wallet_address`, `erc4361_nonce`, `issued_at`
				FROM `{$this->table_name}`
				WHERE `wallet_address` = :wallet_address
				LIMIT 1
			SQL,
			array( ':wallet_address' => $address->value() )
		);

		$record = $this->wpdb->get_row( $sql );

		return $record instanceof \stdClass ? new Erc4361NonceTableRecord( $record ) : null;
	}

	public function save( Address $address, Erc4361NonceString $erc4361_nonce_string, UnixTimestamp $issued_at ): void {
		$now = $this->clock->now()->value();
		$sql = $this->wpdb->named_prepare(
			<<<SQL
				INSERT INTO `{$this->table_name}` (
					`wallet_address`,
					`erc4361_nonce`,
					`issued_at`,
					`created_at`,
					`updated_at`
				) VALUES (
					:wallet_address,
					:erc4361_nonce,
					:issued_at,
					:created_at,
					:updated_at
				)
				ON DUPLICATE KEY UPDATE
					`erc4361_nonce` = VALUES(`erc4361_nonce`),
					`issued_at` = VALUES(`issued_at`),
					`updated_at` = VALUES(`updated_at`)
			SQL,
			array(
				':wallet_address' => $address->value(),
				':erc4361_nonce'  => $erc4361_nonce_string->value(),
				':issued_at'      => $issued_at->value(),
				':created_at'     => $now,
				':updated_at'     => $now,
			)
		);

		$result = $this->wpdb->query( $sql );
		assert( $result === 1 || $result === 2, '[E8615BF7]' );
	}

	public function delete( Address $address, Erc4361NonceString $erc4361_nonce_string ): int {
		// 検証に使ったnonceと一致する行だけを削除する。nonceが上書きされていた場合は0行になり、別nonceの行を消さない
		$sql = $this->wpdb->named_prepare(
			<<<SQL
				DELETE FROM `{$this->table_name}`
				WHERE `wallet_address` = :wallet_address
				AND `erc4361_nonce` = :erc4361_nonce
			SQL,
			array(
				':wallet_address' => $address->value(),
				':erc4361_nonce'  => $erc4361_nonce_string->value(),
			)
		);

		$result = $this->wpdb->query( $sql );
		// DELETEはaffected rows（int）を返す。`true`を返すのはCREATE/ALTER/TRUNCATE/DROPのみ
		assert( is_int( $result ), '[7882C993]' );
		return $result;
	}

	public function deleteExpired( UnixTimestamp $target_time ): void {
		$sql = $this->wpdb->named_prepare(
			<<<SQL
				DELETE FROM `{$this->table_name}`
				WHERE `issued_at` < :target_time
			SQL,
			array( ':target_time' => $target_time->value() )
		);

		$this->wpdb->query( $sql );
	}
}
