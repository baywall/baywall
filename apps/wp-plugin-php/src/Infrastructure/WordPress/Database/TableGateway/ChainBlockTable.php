<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Database\TableGateway;

use Baywall\Core\Application\Port\Clock;
use Baywall\Core\Domain\ValueObject\BlockHash;
use Baywall\Core\Domain\ValueObject\BlockNumber;
use Baywall\Core\Domain\ValueObject\ChainId;
use Baywall\Core\Domain\ValueObject\EthBlock;
use Baywall\Core\Domain\ValueObject\UnixTimestamp;
use Baywall\Core\Infrastructure\WordPress\Database\MyWpdb;
use Baywall\Core\Infrastructure\WordPress\Database\TableNameProvider;

/**
 * reorg検知用のブロック情報を記録するテーブル
 *
 * 最新のfinalizedブロック1件と、finalizeされていないブロック情報を保持します。
 */
class ChainBlockTable {

	private readonly MyWpdb $wpdb;
	private readonly string $table_name;

	public function __construct( MyWpdb $wpdb, TableNameProvider $table_name_provider, private readonly Clock $clock ) {
		$this->wpdb       = $wpdb;
		$this->table_name = $table_name_provider->chainBlock();
	}

	/**
	 * ブロック情報を追加・更新します
	 *
	 * 同一 (chain_id, block_number, block_hash) の行が既にあれば上書きします。
	 */
	public function set( ChainId $chain_id, EthBlock $block, bool $finalized ): void {
		$now = $this->clock->now()->value();
		$sql = <<<SQL
			INSERT INTO `{$this->table_name}`
				(`created_at`, `updated_at`, `chain_id`, `block_number`, `block_timestamp`, `block_hash`, `block_parent_hash`, `finalized`)
			VALUES
				(:created_at, :updated_at, :chain_id, :block_number, :block_timestamp, :block_hash, :block_parent_hash, :finalized)
			ON DUPLICATE KEY UPDATE
				`finalized` = VALUES(`finalized`),
				`updated_at` = VALUES(`updated_at`)
		SQL;
		$sql = $this->wpdb->named_prepare(
			$sql,
			array(
				':created_at'        => $now,
				':updated_at'        => $now,
				':chain_id'          => $chain_id->value(),
				':block_number'      => $block->number()->int(),
				':block_timestamp'   => $block->timestamp()->value(),
				':block_hash'        => $block->hash()->value(),
				':block_parent_hash' => $block->parentHash()->value(),
				':finalized'         => $finalized ? 1 : 0,
			)
		);

		$this->wpdb->query( $sql );
	}

	/**
	 * 最新のfinalizedブロックを取得します
	 */
	public function findFinalized( ChainId $chain_id ): ?EthBlock {
		$sql = <<<SQL
			SELECT `block_number`, `block_timestamp`, `block_hash`, `block_parent_hash`
			FROM `{$this->table_name}`
			WHERE `chain_id` = :chain_id AND `finalized` = 1
			ORDER BY `block_number` DESC
			LIMIT 1
		SQL;
		$sql = $this->wpdb->named_prepare( $sql, array( ':chain_id' => $chain_id->value() ) );
		$row = $this->wpdb->get_row( $sql );

		if ( null === $row ) {
			return null;
		}

		return EthBlock::from(
			BlockNumber::fromInt( (int) $row->block_number ),
			UnixTimestamp::from( (int) $row->block_timestamp ),
			BlockHash::from( $row->block_parent_hash ),
			BlockHash::from( $row->block_hash )
		);
	}

	/**
	 * 指定ブロック番号より古い行を削除します
	 *
	 * 削除対象は同一チェーンの `block_number < :block_number` のみで、
	 * 指定番号そのものの行（finalized行自身）と他チェーンの行は残します。
	 */
	public function deleteByBlockNumber( ChainId $chain_id, BlockNumber $block_number ): void {
		$this->wpdb->query(
			$this->wpdb->named_prepare(
				<<<SQL
					DELETE FROM `{$this->table_name}`
					WHERE `chain_id` = :chain_id AND `block_number` < :block_number
				SQL,
				array(
					':chain_id'     => $chain_id->value(),
					':block_number' => $block_number->int(),
				)
			)
		);
	}
}
