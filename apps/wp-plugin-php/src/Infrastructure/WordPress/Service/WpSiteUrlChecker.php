<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Service;

use Baywall\Core\Domain\Service\SiteUrlChecker;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpInitialSiteUrlRepository;
use Baywall\Core\Lib\Idn\IdnHostNormalizer;

class WpSiteUrlChecker implements SiteUrlChecker {
	public function __construct(
		private readonly WpInitialSiteUrlRepository $initial_site_url_repository,
		private readonly WordPressPropertyProvider $wordpress_property_provider
	) {}

	/** @inheritdoc */
	public function hasSiteUrlChangedSinceInstall(): bool {
		$initial_site_url = $this->initial_site_url_repository->get();
		$current_home_url = $this->wordpress_property_provider->homeUrl();

		return $this->normalize( $initial_site_url->value() ) !== $this->normalize( $current_home_url );
	}

	private function normalize( string $url ): string {
		$normalized = str_replace( '\\/', '/', $url );
		$normalized = strtolower( $normalized );

		$normalized = $this->normalizeHost( $normalized );

		$trimmed = rtrim( $normalized, '/' );

		return preg_replace( '/^https?:[\/\\\\]+/i', '', $trimmed ) ?? $trimmed;
	}

	/**
	 * authority 内のホスト範囲のみを位置で特定して置換し、userinfo・パス・query 内の同名文字列を誤置換しない。
	 */
	private function normalizeHost( string $url ): string {
		$parts = parse_url( $url );
		if ( ! is_array( $parts ) || ! isset( $parts['host'] ) || '' === $parts['host'] ) {
			return $url;
		}

		$scheme_end = strpos( $url, '://' );
		if ( false === $scheme_end ) {
			return $url;
		}

		$authority_start = $scheme_end + 3;
		$authority_end   = strlen( $url );
		foreach ( array( '/', '?', '#' ) as $delimiter ) {
			$pos = strpos( $url, $delimiter, $authority_start );
			if ( false !== $pos && $pos < $authority_end ) {
				$authority_end = $pos;
			}
		}

		$authority = substr( $url, $authority_start, $authority_end - $authority_start );
		$at_pos    = strrpos( $authority, '@' );
		$host_part = false === $at_pos ? $authority : substr( $authority, $at_pos + 1 );

		$host_start_offset = false === $at_pos ? 0 : $at_pos + 1;
		if ( str_starts_with( $host_part, '[' ) ) {
			$bracket_end = strpos( $host_part, ']' );
			if ( false === $bracket_end ) {
				return $url;
			}
			$host_length = $bracket_end + 1;
		} else {
			$colon_pos   = strpos( $host_part, ':' );
			$host_length = false === $colon_pos ? strlen( $host_part ) : $colon_pos;
		}

		$host       = substr( $host_part, 0, $host_length );
		$normalized = IdnHostNormalizer::normalize( $host );
		if ( null === $normalized ) {
			return $url;
		}

		$host_start = $authority_start + $host_start_offset;
		return substr_replace( $url, $normalized, $host_start, $host_length );
	}
}
