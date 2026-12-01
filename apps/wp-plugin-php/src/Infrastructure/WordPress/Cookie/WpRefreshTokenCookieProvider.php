<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Cookie;

use Baywall\Core\Application\Port\RefreshTokenCookieProvider;
use Baywall\Core\Application\Port\Clock;
use Baywall\Core\Infrastructure\WordPress\Constant\WpConfig;
use Baywall\Core\Domain\Entity\RefreshToken;
use Baywall\Core\Domain\Service\CookieNameProvider;
use Baywall\Core\Application\ValueObject\Cookie;

class WpRefreshTokenCookieProvider implements RefreshTokenCookieProvider {
	public function __construct(
		private readonly CookieNameProvider $cookie_name_provider,
		private readonly Clock $clock,
		private readonly WpCookieSecureResolver $cookie_secure_resolver,
		private readonly WpCookiePathResolver $cookie_path_resolver
	) {}

	public function get( RefreshToken $refresh_token ): Cookie {
		return Cookie::create(
			$this->cookie_name_provider->refreshToken(), // name
			$refresh_token->token()->value(), // value
			$refresh_token->expiresAt()->value(), // expires
			$this->cookie_path_resolver->resolve( WpConfig::REST_ROUTE_AUTH_PREFIX ),
			null, // domain: nullで発行元ホスト名が自動設定される
			$this->cookie_secure_resolver->isSecure(),
			true, // httponly: trueに設定してJSからのアクセスを防止
			'Strict' // samesite
		);
	}

	/**
	 * リフレッシュトークンを無効化するための期限切れCookieを返します。
	 *
	 * name, path, domain, secure, httponly, samesite が get() と完全に一致し、expires が過去の Cookie を返します。
	 */
	public function getExpired(): Cookie {
		return Cookie::create(
			$this->cookie_name_provider->refreshToken(), // name: get()と同一
			'', // value: 空文字
			$this->clock->now()->value() - 3600, // expires: 過去（1時間前）
			$this->cookie_path_resolver->resolve( WpConfig::REST_ROUTE_AUTH_PREFIX ),
			null, // domain: get()と同一
			$this->cookie_secure_resolver->isSecure(),
			true, // httponly: get()と同一
			'Strict' // samesite: get()と同一
		);
	}
}
