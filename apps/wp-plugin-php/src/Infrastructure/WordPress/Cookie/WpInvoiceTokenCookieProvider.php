<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Cookie;

use Baywall\Core\Application\Port\InvoiceTokenCookieProvider;
use Baywall\Core\Application\Port\Clock;
use Baywall\Core\Infrastructure\WordPress\Constant\WpConfig;
use Baywall\Core\Domain\Entity\InvoiceToken;
use Baywall\Core\Domain\Service\CookieNameProvider;
use Baywall\Core\Application\ValueObject\Cookie;

class WpInvoiceTokenCookieProvider implements InvoiceTokenCookieProvider {
	public function __construct(
		private readonly CookieNameProvider $cookie_name_provider,
		private readonly Clock $clock,
		private readonly WpCookieSecureResolver $cookie_secure_resolver,
		private readonly WpCookiePathResolver $cookie_path_resolver
	) {}

	public function get( InvoiceToken $invoice_token ): Cookie {
		return Cookie::create(
			$this->cookie_name_provider->invoiceToken(), // name
			$invoice_token->token()->value(), // value
			$invoice_token->expiresAt()->value(), // expires
			$this->cookie_path_resolver->resolve( WpConfig::REST_ROUTE_AUTH_TOKEN_INVOICE ),
			null, // domain: nullで発行元ホスト名が自動設定される
			$this->cookie_secure_resolver->isSecure(),
			true, // httponly: trueに設定してJSからのアクセスを防止
			'Strict' // samesite
		);
	}

	/** @inheritDoc */
	public function getExpired(): Cookie {
		return Cookie::create(
			$this->cookie_name_provider->invoiceToken(), // name
			'', // value: 設定不要
			$this->clock->now()->value() - 3600, // expires: 過去日時をセットしてクッキーが削除されるようにする
			$this->cookie_path_resolver->resolve( WpConfig::REST_ROUTE_AUTH_TOKEN_INVOICE ),
			null, // domain: nullで発行元ホスト名が自動設定される
			$this->cookie_secure_resolver->isSecure(),
			true, // httponly: trueに設定してJSからのアクセスを防止
			'Strict' // samesite
		);
	}
}
