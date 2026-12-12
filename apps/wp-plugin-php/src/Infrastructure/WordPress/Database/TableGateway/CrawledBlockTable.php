<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Database\TableGateway;

use Baywall\Core\Application\Port\Clock;
use Baywall\Core\Domain\ValueObject\BlockHash;
use Baywall\Core\Domain\ValueObject\BlockNumber;
use Baywall\Core\Domain\ValueObject\ChainId;
use Baywall\Core\Domain\ValueObject\CrawledBlock;
use Baywall\Core\Domain\ValueObject\UnixTimestamp;
use Baywall\Core\Infrastructure\WordPress\Database\MyWpdb;
use Baywall\Core\Infrastructure\WordPress\Database\TableNameProvider;

/**
 * Appコントラクトのクロール済みブロックを記録するテーブル
 * ※ `block_number`の初期化は invoice の発行時に行われます。
 */
class CrawledBlockTable {

	private readonly MyWpdb $wpdb;
	private readonly string $table_name;

	public function __construct( MyWpdb $wpdb, TableNameProvider $table_name_provider, private readonly Clock $clock ) {
		$this->wpdb       = $wpdb;
		$this->table_name = $table_name_provider->crawledBlock();
	}

	/**
	 * 最新のcanonicalなクロール済みブロックを取得します
	 *
	 * canonicalな行が無い場合は null を返します
	 */
	public function getLatest( ChainId $chain_id ): ?CrawledBlock {
		$sql = <<<SQL
			SELECT `block_number`, `block_timestamp`, `block_hash`
			FROM `{$this->table_name}`
			WHERE `chain_id` = :chain_id AND `is_canonical` = 1
			ORDER BY `block_number` DESC
			LIMIT 1
		SQL;
		$sql = $this->wpdb->named_prepare( $sql, array( ':chain_id' => $chain_id->value() ) );
		$row = $this->wpdb->get_row( $sql );

		// (int) へのキャストを null 判定より先に行うと、行が取得できなかった場合の null を BlockNumber::fromInt( 0 ) に変換してしまう
		if ( null === $row ) {
			return null;
		}

		return CrawledBlock::from(
			BlockNumber::fromInt( (int) $row->block_number ),
			UnixTimestamp::from( (int) $row->block_timestamp ),
			BlockHash::from( (string) $row->block_hash )
		);
	}

	/** 同じハッシュの行を再保存すると is_canonical が 1 に戻ります */
	public function saveCanonical( ChainId $chain_id, CrawledBlock $crawled_block ): void {
		$now = $this->clock->now()->value();
		$sql = <<<SQL
			INSERT INTO `{$this->table_name}`
				(`chain_id`, `block_number`, `block_timestamp`, `block_hash`, `is_canonical`, `created_at`, `updated_at`)
			VALUES
				(:chain_id, :block_number, :block_timestamp, :block_hash, 1, :created_at, :updated_at)
			ON DUPLICATE KEY UPDATE
				`is_canonical` = VALUES(`is_canonical`),
				`updated_at` = VALUES(`updated_at`)
		SQL;
		$sql = $this->wpdb->named_prepare(
			$sql,
			array(
				':chain_id'        => $chain_id->value(),
				':block_number'    => $crawled_block->blockNumber()->int(),
				':block_timestamp' => $crawled_block->blockTimestamp()->value(),
				':block_hash'      => $crawled_block->blockHash()->value(),
				':created_at'      => $now,
				':updated_at'      => $now,
			)
		);

		$this->wpdb->query( $sql );
	}

	/**
	 * チェーンごとに保持上限を超えた古い行を削除します（直前保存行は必ず保持集合に含めます）
	 *
	 * @param BlockHash $just_saved_block_hash 冒頭で保存処理が直前に保存したばかりのブロックのハッシュ。保持上限削除の対象から除外し、必ず保持集合に残します
	 * @param int       $retention_limit       チェーンごとの最大保持件数。直前保存行を除く保持件数はこの値から 1 を引いた件数となります
	 */
	public function deleteExcessRecords( ChainId $chain_id, BlockHash $just_saved_block_hash, int $retention_limit ): void {
		$keep_limit = $retention_limit - 1;
		$delete_sql = <<<SQL
			DELETE FROM `{$this->table_name}`
			WHERE `chain_id` = :chain_id
				AND `block_hash` != :just_saved_block_hash
				AND `block_hash` NOT IN (
					SELECT `block_hash` FROM (
						SELECT `block_hash`
						FROM `{$this->table_name}`
						WHERE `chain_id` = :chain_id
							AND `block_hash` != :just_saved_block_hash
						ORDER BY `block_number` DESC, `is_canonical` DESC, `created_at` DESC, `block_hash` DESC
						LIMIT :keep_limit
					) AS `keep_rows`
				)
		SQL;
		$delete_sql = $this->wpdb->named_prepare(
			$delete_sql,
			array(
				':chain_id'              => $chain_id->value(),
				':just_saved_block_hash' => $just_saved_block_hash->value(),
				':keep_limit'            => $keep_limit,
			)
		);
		$this->wpdb->query( $delete_sql );
	}

	/** 指定したブロックハッシュの行をcanonicalでないものとして記録します（reorgにより旧チェーンから外れたブロックです） */
	public function markAsNonCanonical( ChainId $chain_id, BlockHash $block_hash ): void {
		$now = $this->clock->now()->value();
		$sql = <<<SQL
			UPDATE `{$this->table_name}`
			SET `is_canonical` = 0, `updated_at` = :updated_at
			WHERE `chain_id` = :chain_id AND `block_hash` = :block_hash
		SQL;
		$sql = $this->wpdb->named_prepare(
			$sql,
			array(
				':updated_at' => $now,
				':chain_id'   => $chain_id->value(),
				':block_hash' => $block_hash->value(),
			)
		);

		$this->wpdb->query( $sql );
	}
}
