<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Cookie;

use Baywall\Core\Infrastructure\WordPress\Constant\WpConfig;
use Baywall\Core\Infrastructure\WordPress\Service\WordPressPropertyProvider;

/**
 * Cookie の `path` 属性に設定する REST API ルートのパスを解決するクラス。
 */
class WpCookiePathResolver {
	public function __construct( private readonly WordPressPropertyProvider $wordpress_property_provider ) {}

	/**
	 * 指定した REST ルートのパスを解決します。
	 *
	 * Pretty パーマリンク時は `/wp-json/<namespace>/<route>`（サブディレクトリ設置時はサイトのサブパスが前置される）を返し、
	 * Plain パーマリンク時は WordPress 仕様により /index.php になる。
	 */
	public function resolve( string $route ): string {
		$api_root_url = $this->wordpress_property_provider->apiRootUrl();
		$path         = parse_url( trailingslashit( $api_root_url ) . WpConfig::REST_NAMESPACE . '/' . $route, PHP_URL_PATH );
		if ( ! is_string( $path ) || '' === $path ) {
			throw new \RuntimeException( '[6DE3B63A] Failed to parse path from API root URL: ' . $api_root_url . ' (route: ' . $route . ')' );
		}
		return $path;
	}
}
