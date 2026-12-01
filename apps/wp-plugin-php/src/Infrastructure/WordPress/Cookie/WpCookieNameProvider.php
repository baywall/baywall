<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Cookie;

use Baywall\Core\Infrastructure\WordPress\Constant\WpConfig;
use Baywall\Core\Domain\Service\CookieNameProvider;

class WpCookieNameProvider implements CookieNameProvider {

	private const SECURE_PREFIX = '__Secure-';

	public function __construct( private readonly WpCookieSecureResolver $cookie_secure_resolver ) {}

	/** @inheritdoc */
	public function accessToken(): string {
		return $this->resolve( WpConfig::COOKIE_NAME_ACCESS_TOKEN );
	}

	/** @inheritdoc */
	public function refreshToken(): string {
		return $this->resolve( WpConfig::COOKIE_NAME_REFRESH_TOKEN );
	}

	/** @inheritdoc */
	public function invoiceToken(): string {
		return $this->resolve( WpConfig::COOKIE_NAME_INVOICE_TOKEN );
	}

	private function resolve( string $base_cookie_name ): string {
		if ( ! $this->cookie_secure_resolver->requiresSecurePrefix() ) {
			// 非本番環境（開発モード・テストモード）では、セキュアプレフィックスなしのクッキー名を返す
			return $base_cookie_name;
		}
		assert( strpos( $base_cookie_name, self::SECURE_PREFIX ) !== 0, '[2472BAE7] Base cookie name should not start with secure prefix.' );
		return self::SECURE_PREFIX . $base_cookie_name;
	}
}
