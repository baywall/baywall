<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Content;

use Baywall\Core\Infrastructure\WordPress\Plugin\WpPluginInfoProvider;

class SlugProvider {
	public function __construct(
		private readonly WpPluginInfoProvider $plugin_info_provider
	) {}

	/**
	 * 管理画面メニューのルートで使用するスラッグを取得します。
	 *
	 * @return non-falsy-string
	 */
	public function adminMenuRoot(): string {
		$text_domain = $this->plugin_info_provider->textDomain();
		// add_menu_page() の $menu_slug は non-falsy-string。Text Domain はプラグインヘッダーに定義済みのため通常到達しない
		if ( '' === $text_domain || '0' === $text_domain ) {
			throw new \LogicException( '[479C241D] Plugin text domain must not be a falsy string.' );
		}
		return $text_domain;
	}
}
