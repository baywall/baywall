<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Auth;

use Baywall\Core\Application\Port\AccessTokenRequestProvider;
use Baywall\Core\Domain\Service\CookieNameProvider;

class WpAccessTokenRequestProvider implements AccessTokenRequestProvider {
	public function __construct( private readonly CookieNameProvider $cookie_name_provider ) {}

	public function get(): ?string {
		$access_token = $_COOKIE[ $this->cookie_name_provider->accessToken() ] ?? null;
		// Cookie は外部入力。配列など文字列以外の値は未送信として扱う（型付き戻り値での TypeError を防ぐ）
		return is_string( $access_token ) ? $access_token : null;
	}
}
