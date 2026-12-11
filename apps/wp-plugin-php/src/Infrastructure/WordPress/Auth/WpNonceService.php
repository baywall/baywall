<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Auth;

use Baywall\Core\Domain\Exception\ValidationFailedException;
use Baywall\Core\Domain\Exception\AuthenticationFailedException;
use Baywall\Core\Domain\Exception\PermissionDeniedException;
use Baywall\Core\Domain\ValueObject\Origin;
use Baywall\Core\Infrastructure\WordPress\Service\WordPressPropertyProvider;
use WP_REST_Request;

/**
 * REST APIリクエストのヘッダを検査するサービス
 *
 * nonce（X-WP-Nonce）と Origin ヘッダの検証を担う。Origin は home_url / admin_url の
 * origin と厳密一致しなければ拒否する（Origin ヘッダがない場合は判定しない）。
 */
class WpNonceService {
	public function __construct( private readonly WordPressPropertyProvider $wordpress_property_provider ) {}

	/**
	 * REST APIリクエストのヘッダに含まれるnonceとOriginを検査します。
	 *
	 * Originヘッダがない場合は判定しません（ブラウザ経由のPOSTには必ず付与されるためCSRFの回避にならない）。
	 * Originがある場合は home_url / admin_url の origin と厳密一致しなければ拒否します。
	 *
	 * @throws ValidationFailedException nonceがリクエストに含まれていない場合
	 * @throws AuthenticationFailedException nonceが正しくない場合
	 * @throws PermissionDeniedException Originが許可されない場合
	 */
	public function checkRequestHeader( WP_REST_Request $request ): void {
		$this->checkOrigin();
		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( ! is_string( $nonce ) || '' === $nonce ) {
			throw new ValidationFailedException( '[23273B84] Nonce is required.' );
		}

		if ( false === wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			// X-WP-Nonceヘッダが付与されている場合は
			// ここを通る前にWordPressコアでnonceの検査が行われるため、通常はここを通らない。
			// 念のためチェックを行い、失敗した場合はAuthenticationFailedExceptionをスローする。
			throw new AuthenticationFailedException( '[6EBF149B] wp_verify_nonce failed' );
		}
	}

	private function checkOrigin(): void {
		$origin_header = get_http_origin();
		if ( '' === $origin_header ) {
			return;
		}
		$origin = Origin::tryFromOriginHeader( $origin_header );
		if ( null === $origin ) {
			throw new PermissionDeniedException( '[6061E7A9] Invalid Origin header.' );
		}
		if ( ! $origin->isSameOriginAs( $this->wordpress_property_provider->homeUrl() )
			&& ! $origin->isSameOriginAs( $this->wordpress_property_provider->adminUrl() ) ) {
			throw new PermissionDeniedException( '[6061E7A9] Invalid Origin header.' );
		}
	}
}
