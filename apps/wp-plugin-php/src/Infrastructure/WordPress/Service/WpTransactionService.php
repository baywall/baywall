<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Service;

use Baywall\Core\Application\Port\TransactionService;
use RuntimeException;
use wpdb;

class WpTransactionService implements TransactionService {
	public function __construct( private readonly wpdb $wpdb ) {}

	public function beginTransaction(): void {
		$this->query( 'START TRANSACTION', '[484231AC] Failed to start transaction:' );
	}

	public function commit(): void {
		$this->query( 'COMMIT', '[B09EA0E3] Failed to commit transaction:' );
	}

	public function rollback(): void {
		$this->query( 'ROLLBACK', '[F0ED4632] Failed to roll back transaction:' );
	}

	/** wpdb::query() は失敗時に false、成功時に 0 を返すため false のみを失敗として扱う */
	private function query( string $sql, string $error_message ): void {
		if ( false === $this->wpdb->query( $sql ) ) {
			$last_error = $this->wpdb->last_error;
			throw new RuntimeException( '' === $last_error ? $error_message : "{$error_message} {$last_error}" );
		}
	}
}
