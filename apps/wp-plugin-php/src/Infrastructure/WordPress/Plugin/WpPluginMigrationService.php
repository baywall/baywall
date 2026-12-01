<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Plugin;

use Baywall\Core\Application\Logging\AppLogService;
use Baywall\Core\Application\Repository\InstalledPluginVersionRepository;
use Baywall\Core\Application\Port\Environment;
use Baywall\Core\Application\Port\PluginMigrationService;
use Baywall\Core\Application\ValueObject\PluginVersion;
use Baywall\Core\Infrastructure\WordPress\Database\Migration\MigrationLocator;

class WpPluginMigrationService implements PluginMigrationService {
	public function __construct(
		private readonly InstalledPluginVersionRepository $installed_plugin_version_repository,
		private readonly WpPluginInfoProvider $plugin_info_provider,
		private readonly MigrationLocator $migration_locator,
		private readonly AppLogService $app_log_service,
		private readonly Environment $environment
	) {}

	/** @inheritdoc */
	public function migrate(): void {
		// マイグレーションを実行
		$this->migrateWithVersion( $this->previousVersion(), $this->currentVersion() );
	}

	/** @inheritdoc */
	public function required(): bool {
		return version_compare( $this->previousVersion()->value(), $this->currentVersion()->value(), '<' );
	}

	/** 前回のインストール済みバージョンを取得します */
	private function previousVersion(): PluginVersion {
		$prev_version = $this->installed_plugin_version_repository->get();
		return $prev_version !== null ? $prev_version : PluginVersion::from( '0.0.0' );
	}

	/** 現在のプラグインバージョンを取得します */
	private function currentVersion(): PluginVersion {
		$current_version_str = $this->plugin_info_provider->version();
		return PluginVersion::from( $current_version_str );
	}

	/** バージョンを指定してマイグレーションを実行します */
	public function migrateWithVersion( PluginVersion $prev_version, PluginVersion $target_version ): void {
		$migrations = $this->migration_locator->get( $prev_version, $target_version );

		$executed = array();
		foreach ( $migrations as $migration ) {
			try {
				// マイグレーションを実行
				$migration->up();
				$executed[] = $migration; // 実行済み一覧に追加

				// v0.0.1 でログテーブルが作成されるので、ログ出力はそれ以降。
				//
				// 背景:
				// `wpdb::_insert_replace_helper()` 経由で `SHOW FULL COLUMNS FROM <table>` が呼び出され、
				// それが例外を投げずに以下のエラーを管理画面に表示するので、それを抑制する。
				//
				// エラー内容:
				// WordPress database error: [Table 'wordpress.wp_baywall_log_app' doesn't exist]
				// SHOW FULL COLUMNS FROM `wp_baywall_log_app`
				if ( version_compare( '0.0.1', $migration->version(), '<' ) ) {
					// 一番最初のマイグレーション処理でログレベルが設定されるので、ログ出力はそれ以降に行う
					$this->app_log_service->info( '[E923FBC1] Applied migration: ' . get_class( $migration ) );
				}
			} catch ( \Throwable $e ) {
				$this->app_log_service->error( $e );
				$this->app_log_service->info( '[B9A8BB31] Rolling back applied migrations...' );
				foreach ( array_reverse( $executed ) as $rollback ) {
					try {
						$this->app_log_service->info( '[60697478] Rolling back migration: ' . get_class( $rollback ) );
						$rollback->down();
					} catch ( \Throwable $ex ) {
						// ロールバック中に発生したエラーは再スローせずにログ出力だけ行う
						$this->app_log_service->error( $ex );
					}
				}
				throw $e;
			}
		}

		// マイグレーションに成功した場合は、インストール済みバージョンを更新
		$this->installed_plugin_version_repository->update( $target_version );

		// 開発環境、テスト環境でのみ実行するスクリプトを実行
		// ※ テスト環境のデータベース初期化は Hook 経由でないため、PluginMigrationHook では呼び出さず、ここで呼び出す
		if ( ! $this->environment->isProduction() ) {
			// setup-devtest-db.php は require の変数スコープ経由でこの Environment を受け取る
			$environment = $this->environment;
			// テスト環境で毎回呼び出す必要があるため require_once ではなく require を使用する
			require __DIR__ . '/../../../../scripts/dev-data/setup-devtest-db.php';
		} else {
			// 開発・テストでない分岐が本番であることの防衛的な保証（isProduction() の定義からは自明）
			// @phpstan-ignore function.alreadyNarrowedType
			assert( $this->environment->isProduction(), '[8DE77AE4]' );
		}
	}
}
