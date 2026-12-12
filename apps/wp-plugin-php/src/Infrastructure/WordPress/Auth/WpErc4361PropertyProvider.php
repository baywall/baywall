<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Auth;

use Baywall\Core\Application\Port\Erc4361PropertyProvider;
use Baywall\Core\Application\ValueObject\Erc4361Domain;
use Baywall\Core\Application\ValueObject\Erc4361Statement;
use Baywall\Core\Application\ValueObject\Erc4361Uri;
use Baywall\Core\Constant\Config;
use Baywall\Core\Domain\ValueObject\Origin;
use Baywall\Core\Infrastructure\WordPress\Service\WordPressPropertyProvider;

class WpErc4361PropertyProvider implements Erc4361PropertyProvider {
	public function __construct( private readonly WordPressPropertyProvider $wordpress_property_provider ) {}

	public function domain(): Erc4361Domain {
		$home_url = $this->wordpress_property_provider->homeUrl();
		$origin   = Origin::tryFromUrl( $home_url );
		$host     = null === $origin ? null : parse_url( (string) $origin, PHP_URL_HOST );
		if ( ! is_string( $host ) || '' === $host ) {
			throw new \RuntimeException( "[31C5E485] Failed to parse host from home URL: {$home_url}" );
		}
		return Erc4361Domain::from( $host );
	}

	public function statement(): ?Erc4361Statement {
		return Erc4361Statement::from( Config::ERC4361_STATEMENT );
	}

	public function uri(): Erc4361Uri {
		$home_url = $this->wordpress_property_provider->homeUrl();
		$origin   = Origin::tryFromUrl( $home_url );
		$parts    = parse_url( $home_url );
		$host     = null === $origin ? null : parse_url( (string) $origin, PHP_URL_HOST );
		if ( ! is_array( $parts ) || ! isset( $parts['scheme'], $parts['host'] ) || ! is_string( $host ) || '' === $host ) {
			throw new \RuntimeException( "[1715ADA5] Failed to parse home URL: {$home_url}" );
		}
		// host 部だけを正規化済みに差し替え、他の部品（明示された既定ポートを含む）は元の値を保持する
		$uri = $parts['scheme'] . '://';
		if ( isset( $parts['user'] ) ) {
			$uri .= $parts['user'] . ( isset( $parts['pass'] ) ? ':' . $parts['pass'] : '' ) . '@';
		}
		$uri .= $host;
		if ( isset( $parts['port'] ) ) {
			$uri .= ':' . $parts['port'];
		}
		$uri .= $parts['path'] ?? '';
		if ( isset( $parts['query'] ) ) {
			$uri .= '?' . $parts['query'];
		}
		if ( isset( $parts['fragment'] ) ) {
			$uri .= '#' . $parts['fragment'];
		}
		return Erc4361Uri::from( $uri );
	}
}
