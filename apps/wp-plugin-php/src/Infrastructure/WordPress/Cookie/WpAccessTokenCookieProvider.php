<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Cookie;

use Baywall\Core\Application\Port\AccessTokenCookieProvider;
use Baywall\Core\Application\Port\Clock;
use Baywall\Core\Application\ValueObject\AccessToken;
use Baywall\Core\Domain\Service\CookieNameProvider;
use Baywall\Core\Infrastructure\WordPress\Constant\WpConfig;
use Baywall\Core\Application\ValueObject\Cookie;

class WpAccessTokenCookieProvider implements AccessTokenCookieProvider {
	public function __construct(
		private readonly CookieNameProvider $cookie_name_provider,
		private readonly Clock $clock,
		private readonly WpCookieSecureResolver $cookie_secure_resolver,
		private readonly WpCookiePathResolver $cookie_path_resolver
	) {}

	public function get( AccessToken $access_token ): Cookie {
		return Cookie::create(
			$this->cookie_name_provider->accessToken(), // name
			$access_token->value(), // value
			$this->clock->now()->value() + WpConfig::ACCESS_TOKEN_EXPIRATION, // expires
			$this->cookie_path_resolver->resolve( WpConfig::REST_ROUTE_PAID_CONTENT ),
			null, // domain: nullで発行元ホスト名が自動設定される
			$this->cookie_secure_resolver->isSecure(),
			true, // httponly: trueに設定してJSからのアクセスを防止
			'Strict' // samesite
		);
	}

	/**
	 * アクセストークンを無効化するための期限切れCookieを返します。
	 *
	 * name, path, domain, secure, httponly, samesite が get() と完全に一致し、expires が過去の Cookie を返します。
	 */
	public function getExpired(): Cookie {
		return Cookie::create(
			$this->cookie_name_provider->accessToken(), // name: get()と同一
			'', // value: 空文字
			$this->clock->now()->value() - 3600, // expires: 過去（1時間前）
			$this->cookie_path_resolver->resolve( WpConfig::REST_ROUTE_PAID_CONTENT ),
			null, // domain: get()と同一
			$this->cookie_secure_resolver->isSecure(),
			true, // httponly: get()と同一
			'Strict' // samesite: get()と同一
		);
	}
}
