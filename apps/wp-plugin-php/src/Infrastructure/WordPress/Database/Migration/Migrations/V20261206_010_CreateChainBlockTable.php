<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Database\Migration\Migrations;

use Baywall\Core\Infrastructure\WordPress\Database\Migration\Migration;
use Baywall\Core\Infrastructure\WordPress\Database\MyWpdb;
use Baywall\Core\Infrastructure\WordPress\Database\TableNameProvider;

class V20261206_010_CreateChainBlockTable implements Migration {

	private readonly MyWpdb $wpdb;
	private readonly string $table_name;

	public function __construct( MyWpdb $wpdb, TableNameProvider $table_name_provider ) {
		$this->wpdb       = $wpdb;
		$this->table_name = $table_name_provider->chainBlock();
	}

	public function version(): string {
		return '1.0.0-alpha.4';
	}

	public function up(): void {
		// 複数回呼び出された時に検知できるように`IF NOT EXISTS`は使用しない
		$sql = <<<SQL
			CREATE TABLE `{$this->table_name}` (
				`created_at`        bigint        unsigned  NOT NULL,
				`updated_at`        bigint        unsigned  NOT NULL,
				`chain_id`          bigint        unsigned  NOT NULL,
				`block_number`      bigint        unsigned  NOT NULL,
				`block_timestamp`   bigint        unsigned  NOT NULL,
				`block_hash`        varchar(191)            NOT NULL,
				`block_parent_hash` varchar(191)            NOT NULL,
				`finalized`         boolean                 NOT NULL,
				CONSTRAINT `chk_{$this->table_name}_block_hash` CHECK (CONVERT(`block_hash` USING utf8mb4) COLLATE utf8mb4_bin REGEXP '^0x[0-9a-f]{64}$'),
				CONSTRAINT `chk_{$this->table_name}_block_parent_hash` CHECK (CONVERT(`block_parent_hash` USING utf8mb4) COLLATE utf8mb4_bin REGEXP '^0x[0-9a-f]{64}$'),
				PRIMARY KEY (`chain_id`, `block_number`, `block_hash`)
			) {$this->wpdb->get_charset_collate()};
		SQL;
		$this->wpdb->query( $sql );
	}

	public function down(): void {
		$this->wpdb->query( "DROP TABLE IF EXISTS `{$this->table_name}`;" );
	}
}
