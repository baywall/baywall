<?php
declare(strict_types=1);

namespace Baywall\Core\Domain\ValueObject;

use Baywall\Core\Domain\ValueObject\Interfaces\ValueObject;

/**
 * URL の origin（scheme・host・port）を表すクラス
 *
 * ブラウザから送信された origin の完全一致検証用。
 */
final readonly class Origin implements ValueObject {
	private function __construct(
		private string $scheme,
		private string $host,
		private ?int $port,
	) {}

	/**
	 * Origin ヘッダの値から生成します。
	 *
	 * 受理形式は `scheme://host[:port]` のみ。userinfo・パス・query・fragment・空白を
	 * 含む値は `null` を返し、呼び出し側で拒否する（誤受理により別 origin が通過する経路を残さない）。
	 */
	public static function tryFromOriginHeader( string $origin ): ?self {
		// parse_url では空白が入った時に検知できないため正規表現でチェック（IPv6対応）
		if ( 1 !== preg_match( '~^[a-zA-Z][a-zA-Z0-9+\.\-]*://(\[[0-9A-Fa-f:.]+\]|[^/?#@\s\[\]:]+)(:[0-9]+)?$~', $origin ) ) {
			return null;
		}
		$parts = parse_url( $origin );
		if ( ! is_array( $parts )
			|| array_key_exists( 'user', $parts )
			|| array_key_exists( 'pass', $parts )
			|| array_key_exists( 'path', $parts )
			|| array_key_exists( 'query', $parts )
			|| array_key_exists( 'fragment', $parts ) ) {
			return null;
		}
		return self::fromParts( $parts );
	}

	/**
	 * URL 文字列の origin 部（scheme・host・port）から生成します。
	 *
	 * userinfo やパス以下は無視する（サブディレクトリ構成の URL も origin 部のみで比較するため）。
	 * scheme・host が欠落する URL や parse_url() が失敗する URL は `null` を返します。
	 */
	public static function tryFromUrl( string $url ): ?self {
		$parts = parse_url( $url );
		if ( ! is_array( $parts ) ) {
			return null;
		}
		return self::fromParts( $parts );
	}

	/**
	 * 与えた URL の origin と厳密一致するかどうかを返します。
	 *
	 * scheme・host は小文字化（host は punycode へ正規化）、既定ポートは省略扱いに正規化して比較します。
	 */
	public function isSameOriginAs( string $url ): bool {
		$other = self::tryFromUrl( $url );
		if ( null === $other ) {
			return false;
		}
		return $this->scheme === $other->scheme && $this->host === $other->host && $this->port === $other->port;
	}

	public function __toString(): string {
		return $this->scheme . '://' . $this->host . ( null !== $this->port ? ':' . $this->port : '' );
	}

	/**
	 * @param array{scheme?: string, host?: string, port?: int} $parts `parse_url()` の結果
	 */
	private static function fromParts( array $parts ): ?self {
		if ( ! isset( $parts['scheme'], $parts['host'] ) || '' === $parts['scheme'] || '' === $parts['host'] ) {
			return null;
		}
		$scheme = strtolower( $parts['scheme'] );
		$port   = isset( $parts['port'] ) ? (int) $parts['port'] : null;
		// 既定ポートは省略形と明示形を同一 origin として正規化する
		$default_port = match ( $scheme ) {
			'http' => 80,
			'https' => 443,
			default => null,
		};
		if ( $port === $default_port ) {
			$port = null;
		}

		$host = self::normalizeHost( $parts['host'] );
		if ( null === $host ) {
			return null;
		}

		return new self( $scheme, $host, $port );
	}

	/**
	 * host の正規化を行います。
	 *
	 * - host の小文字化
	 * - IDN（国際化ドメイン名）の punycode（`xn--` 開始の ASCII）正規化
	 *   - `ext-intl` が導入済みの場合
	 *   - ブラウザのヘッダとサーバー内データを一致させるため
	 */
	private static function normalizeHost( string $host ): ?string {
		$host = strtolower( $host );
		// IPv6 リテラルは parse_url() が括弧付きで返すため変換しない
		if ( str_starts_with( $host, '[' ) ) {
			return $host;
		}
		if ( false !== filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return $host;
		}
		if ( ! function_exists( 'idn_to_ascii' ) ) {
			// ext-intl が無い環境では従来どおり小文字化のみで比較する
			return $host;
		}
		$ascii = idn_to_ascii( $host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46 );
		if ( false === $ascii ) {
			return null;
		}
		return strtolower( $ascii );
	}
}
