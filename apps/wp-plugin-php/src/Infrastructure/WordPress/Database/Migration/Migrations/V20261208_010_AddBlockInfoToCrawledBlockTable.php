<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Database\Migration\Migrations;

use Baywall\Core\Infrastructure\WordPress\Database\Migration\Migration;
use Baywall\Core\Infrastructure\WordPress\Database\MyWpdb;
use Baywall\Core\Infrastructure\WordPress\Database\TableNameProvider;

class V20261208_010_AddBlockInfoToCrawledBlockTable implements Migration {

	private readonly MyWpdb $wpdb;
	private readonly string $table_name;
	private readonly string $index_name;

	public function __construct( MyWpdb $wpdb, TableNameProvider $table_name_provider ) {
		$this->wpdb       = $wpdb;
		$this->table_name = $table_name_provider->crawledBlock();
		$this->index_name = "idx_{$this->table_name}_DAE84667";
	}

	public function version(): string {
		// 同梱するリリースのプラグインバージョンに合わせる。
		// MigrationLocator は「保存済みバージョン < version() ≦ 現在のプラグインバージョン」となるマイグレーションを選ぶため、これより小さい値にすると既存環境では適用されなくなる
		return '1.0.0-alpha.4';
	}

	public function up(): void {
		// 既存行が新しいNOT NULL列・主キー・CHECK制約を満たさないため、既存行を削除する
		// （アプリはまだ配布前であり、既存データとの互換性は考慮しない）。
		// TRUNCATE は暗黙にCOMMITされるため使わない
		$this->wpdb->query( "DELETE FROM `{$this->table_name}`" );

		// 主キーを (chain_id, block_hash) に変更し、block_number の検索用に複合インデックスを追加する
		// （主キーが block_hash を含むため、block_number は主キーでカバーされない）
		$sql = <<<SQL
			ALTER TABLE `{$this->table_name}`
			ADD COLUMN `block_timestamp` bigint unsigned NOT NULL AFTER `block_number`,
			ADD COLUMN `block_hash` varchar(191) NOT NULL AFTER `block_timestamp`,
			ADD COLUMN `is_canonical` boolean NOT NULL AFTER `block_hash`,
			ADD KEY `{$this->index_name}` (`chain_id`, `block_number`),
			DROP PRIMARY KEY,
			ADD PRIMARY KEY (`chain_id`, `block_hash`)
		SQL;
		$this->wpdb->query( $sql );

		// unlock_paywall_transaction の block_hash と同じ形式のCHECK制約を追加する
		$sql = <<<SQL
			ALTER TABLE `{$this->table_name}` ADD CONSTRAINT `chk_{$this->table_name}_block_hash` CHECK (CONVERT(`block_hash` USING utf8mb4) COLLATE utf8mb4_bin REGEXP '^0x[0-9a-f]{64}$')
		SQL;
		$this->wpdb->query( $sql );
	}

	public function down(): void {
		// down() は、up() の成功後に戻すときと、途中で失敗した状態で手動により再実行するときに呼ばれる。
		// DROP系の操作は information_schema で対象の有無を確認してから実行し、再実行しても安全に実行できるようにする

		$constraint_exists = $this->wpdb->get_var(
			"SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = '{$this->table_name}' AND CONSTRAINT_NAME = 'chk_{$this->table_name}_block_hash'"
		);

		if ( $constraint_exists ) {
			// MariaDB では `DROP CHECK` が構文エラーになるため、`DROP CONSTRAINT` を使う
			$sql = "ALTER TABLE `{$this->table_name}` DROP CONSTRAINT `chk_{$this->table_name}_block_hash`";
			$this->wpdb->query( $sql );
		}

		$index_exists = $this->wpdb->get_var(
			"SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$this->table_name}' AND INDEX_NAME = '{$this->index_name}'"
		);

		if ( $index_exists ) {
			$sql = "ALTER TABLE `{$this->table_name}` DROP KEY `{$this->index_name}`";
			$this->wpdb->query( $sql );
		}

		// block_hash は主キーの構成列のため、列を落とす前に主キーを解除する
		$primary_key_exists = $this->wpdb->get_var(
			"SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$this->table_name}' AND INDEX_NAME = 'PRIMARY'"
		);

		if ( $primary_key_exists ) {
			$this->wpdb->query( "ALTER TABLE `{$this->table_name}` DROP PRIMARY KEY" );
		}

		foreach ( array( 'block_timestamp', 'block_hash', 'is_canonical' ) as $column_name ) {
			$column_exists = $this->wpdb->get_var(
				"SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$this->table_name}' AND COLUMN_NAME = '{$column_name}'"
			);

			if ( $column_exists ) {
				$this->wpdb->query( "ALTER TABLE `{$this->table_name}` DROP COLUMN `{$column_name}`" );
			}
		}

		// up() の冒頭で削除した直後にロールバックされる場合を前提とする（この時点では行が無い）。
		// 同じ chain_id の行が複数ある状態でこのマイグレーションを戻すと、主キーの追加が重複キーエラーで失敗する
		$this->wpdb->query( "ALTER TABLE `{$this->table_name}` ADD PRIMARY KEY (`chain_id`)" );
	}
}
