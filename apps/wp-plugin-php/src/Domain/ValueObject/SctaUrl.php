<?php
declare(strict_types=1);

namespace Baywall\Core\Domain\ValueObject;

/**
 * 「特定商取引法に基づく表記」のURLを表すValueObjectクラス
 */
final readonly class SctaUrl extends Url {
	private function __construct( string $scta_url ) {
		parent::__construct( $scta_url );
	}

	public static function from( string $scta_url ): self {
		return new self( $scta_url );
	}

	public static function fromNullable( ?string $scta_url ): ?self {
		if ( $scta_url === null ) {
			return null;
		}
		return new self( $scta_url );
	}

	/**
	 * userinfo（`user:password@`）を含むURLかどうか
	 *
	 * userinfo を含むURLは、アドレスバー上でホストが userinfo の後ろに隠れるため、
	 * 表示上のホストと実際の接続先がずれる。特商法URLとしては許可しない。
	 */
	public function hasUserInfo(): bool {
		$parts = parse_url( $this->value() );
		if ( ! is_array( $parts ) ) {
			return false;
		}
		return isset( $parts['user'] ) || isset( $parts['pass'] );
	}

	/**
	 * ホームURLと同一 origin（scheme・host・port）かつホームURLのパス配下のURLかどうか
	 *
	 * 文字列の前方一致では `https://example.com.evil.tld/...` のような別ホストを許容するため、
	 * `parse_url()` の scheme・host・port を完全一致で比較する。ホストの大文字小文字と
	 * 既定ポート（http: 80 / https: 443）は正規化し、ホームURLの末尾スラッシュも無視する。
	 * パスは `/` 境界で比較する（ホームURL `/blog` は `/blogger` の URL を許可しない）。
	 */
	public function isUnderHomeUrl( string $home_url ): bool {
		$home_origin = Origin::tryFromUrl( $home_url );
		$own_origin  = Origin::tryFromUrl( $this->value() );
		if ( null === $home_origin || null === $own_origin ) {
			return false;
		}
		if ( ! $own_origin->isSameOriginAs( $home_url ) ) {
			return false;
		}

		$home = parse_url( $home_url );
		if ( ! is_array( $home ) ) {
			return false;
		}
		$home_path = rtrim( $home['path'] ?? '', '/' );
		if ( '' === $home_path ) {
			return true;
		}
		$target      = parse_url( $this->value() );
		$target_path = is_array( $target ) ? ( $target['path'] ?? '' ) : '';

		return $target_path === $home_path || str_starts_with( $target_path, $home_path . '/' );
	}
}
