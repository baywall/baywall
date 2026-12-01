<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Cookie;

use Baywall\Core\Application\Port\Environment;
use Baywall\Core\Infrastructure\WordPress\Service\WordPressPropertyProvider;

/**
 * Cookie の `Secure` 属性と `__Secure-` プレフィックスの要否を解決するクラス。
 */
class WpCookieSecureResolver {
	public function __construct(
		private readonly Environment $environment,
		private readonly WordPressPropertyProvider $wordpress_property_provider
	) {}

	/** Cookie に設定する `Secure` 属性の値を解決します */
	public function isSecure(): bool {
		// 開発・テスト環境のみ、HTTPSでなくてもクッキーを送信する
		// ※ HTTPSでない本番環境では本プラグインは動作しないため、初回インストール時に `RuntimeEnvironmentChecker::checkHomeUrlIsHttps()` でチェックする
		return $this->environment->isProduction() ? true : $this->wordpress_property_provider->isSsl();
	}

	/** Cookie 名に `__Secure-` プレフィックスが必要かどうかを解決します */
	public function requiresSecurePrefix(): bool {
		return $this->environment->isProduction();
	}
}
