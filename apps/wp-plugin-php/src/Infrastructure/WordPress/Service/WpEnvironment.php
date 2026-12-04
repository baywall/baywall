<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Service;

use Baywall\Core\Application\Port\Environment;

/**
 * WordPress の実行環境（`wp_get_environment_type()`）から環境情報を取得するクラス。
 */
class WpEnvironment implements Environment {

	/**
	 * 開発環境とみなす `wp_get_environment_type()` の値。
	 * `staging` は本番として扱う。未設定時に WordPress が返す既定値 `production` も本番として扱われる。
	 */
	private const DEVELOPMENT_ENVIRONMENT_TYPES = array( 'local', 'development' );

	/**
	 * 本番環境かどうかを取得します。
	 *
	 * 開発モードおよびテストモードでない場合にtrueを返します。
	 */
	public function isProduction(): bool {
		return ! $this->isDevelopment() && ! $this->isTesting();
	}

	/**
	 * 開発モードかどうかを取得します。
	 *
	 * `wp_get_environment_type()` が `local` / `development` を返す場合（wp-env の開発用WordPressへアクセスしている時）にtrueを返します。
	 * 本番環境（zipファイルからインストールした場合、`WP_ENVIRONMENT_TYPE` が未設定のため WordPress の既定値 `production` になる場合）ではfalseを返します。
	 * テスト(phpunit)実行時は `isTesting()` を優先しfalseを返します。
	 */
	public function isDevelopment(): bool {
		return ! $this->isTesting() && self::isDevelopmentEnvironmentType( $this->environmentType() );
	}

	/**
	 * PHPUnitのテスト中かどうかを取得します。
	 */
	public function isTesting(): bool {
		return 'testing' === getenv( 'APP_ENV' );
	}

	/**
	 * `wp_get_environment_type()` の値が開発環境を指すかどうかを判定します。
	 *
	 * 判定表（とりわけ未設定時の既定値 `production` が本番側であること）をテストで固定するために公開している。
	 *
	 * @internal
	 */
	public static function isDevelopmentEnvironmentType( string $environment_type ): bool {
		return in_array( $environment_type, self::DEVELOPMENT_ENVIRONMENT_TYPES, true );
	}

	/**
	 * `wp_get_environment_type()` の値を取得します。
	 *
	 * この関数は wp-config.php の定数と static キャッシュに依存し、単体テストから値を差し替えられない。
	 * 環境種別ごとの分岐をテストで固定できるよう、値の取得だけを差し替え可能にしている。
	 */
	protected function environmentType(): string {
		return wp_get_environment_type();
	}
}
