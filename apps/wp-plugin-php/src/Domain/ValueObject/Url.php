<?php
declare(strict_types=1);

namespace Baywall\Core\Domain\ValueObject;

use Baywall\Core\Domain\ValueObject\Interfaces\ValueObject;
use Baywall\Core\Lib\Idn\IdnHostNormalizer;

/**
 * URLを表すValueObjectクラス
 */
readonly class Url implements ValueObject {
	protected function __construct( string $url_value ) {
		$this->url_value = static::normalizeUrl( $url_value );
	}

	private readonly string $url_value;

	public static function from( string $url_value ): self {
		return new self( $url_value );
	}

	public function value(): string {
		return $this->url_value;
	}

	public function __toString(): string {
		return $this->url_value;
	}

	public function equals( self $other ): bool {
		return $this->value() === $other->value();
	}

	/**
	 * URL の形式を検証し、正規化済み URL 文字列を返します。
	 *
	 * 非 ASCII ホストの IDN URL は host を punycode 化して保存します（PHP ストリームは UTF-8 ホストへ接続できないため）。
	 * `ext-intl` が無い環境では非 ASCII ホストの IDN URL を拒否します（接続できない値を保存しないため）。
	 * ASCII ホストの URL は従来検証のまま元の文字列を保持します。
	 */
	protected static function normalizeUrl( string $url_value ): string {
		// prefix 判定は `httpx://` 等の実在しないスキームを通してしまうため、スキームの完全一致で判定する
		$parts = parse_url( $url_value );
		if ( ! is_array( $parts ) || ! isset( $parts['scheme'], $parts['host'] ) || '' === $parts['host'] ) {
			throw new \InvalidArgumentException( '[762B3EE8] Invalid URL format. ' . $url_value );
		}
		if ( ! in_array( $parts['scheme'], array( 'http', 'https' ), true ) ) {
			throw new \InvalidArgumentException( '[762B3EE8] Invalid URL format. ' . $url_value );
		}

		$host = $parts['host'];
		// ASCII ホスト（IPv6 リテラル・IP アドレスを含む）は従来検証のまま原文字列を保持する
		if ( 1 === preg_match( '/\A[\x00-\x7F]*\z/', $host ) ) {
			if ( false === filter_var( $url_value, FILTER_VALIDATE_URL ) ) {
				throw new \InvalidArgumentException( '[762B3EE8] Invalid URL format. ' . $url_value );
			}
			return $url_value;
		}

		// 非 ASCII ホストの IDN URL: ext-intl が無い環境では拒否する（方針 (a)）。
		// IdnHostNormalizer は ext-intl 無しでも小文字化して返すため、このガードを先に置くことで
		// ヘルパーのフォールバックには到達させない（失敗時の扱いは呼び出し側ごとに決める契約）。
		if ( ! function_exists( 'idn_to_ascii' ) ) {
			throw new \InvalidArgumentException( '[762B3EE8] Invalid URL format. ' . $url_value );
		}
		// 空ポートは parse_url() が port 無しとして分解するため、再構築で受理されないよう authority 部で検出して拒否する
		if ( self::hasEmptyPort( $url_value ) ) {
			throw new \InvalidArgumentException( '[762B3EE8] Invalid URL format. ' . $url_value );
		}

		$ascii_host = IdnHostNormalizer::normalize( $host );
		if ( null === $ascii_host || '' === $ascii_host ) {
			throw new \InvalidArgumentException( '[762B3EE8] Invalid URL format. ' . $url_value );
		}

		$normalized = self::rebuildUrl( $parts, $ascii_host );
		// 再構築後に検証し、非 ASCII のパス・クエリ・userinfo 等はここで拒否する
		if ( false === filter_var( $normalized, FILTER_VALIDATE_URL ) ) {
			throw new \InvalidArgumentException( '[762B3EE8] Invalid URL format. ' . $url_value );
		}
		return $normalized;
	}

	/**
	 * authority 部（`://` 以降の `/`・`?`・`#` の前の部分）の末尾が `:` で終わる場合に空ポートと判定します。
	 *
	 * userinfo 内の `:` は authority 部の末尾ではないため誤検出しないよう、authority 部の末尾のみで判定します。
	 */
	private static function hasEmptyPort( string $url_value ): bool {
		$pos = strpos( $url_value, '://' );
		if ( false === $pos ) {
			return false;
		}
		$authority = substr( $url_value, $pos + 3 );
		$end       = strcspn( $authority, '/?#' );
		$authority = substr( $authority, 0, $end );
		return '' !== $authority && str_ends_with( $authority, ':' );
	}

	/**
	 * 分解した部品を保持したまま host だけを置換して再構築します。
	 * 空クエリ・空フラグメント・空 userinfo は `array_key_exists` で部品の存在を保持します。
	 *
	 * @param array<string, mixed> $parts `parse_url()` の結果
	 */
	private static function rebuildUrl( array $parts, string $ascii_host ): string {
		$authority = '';
		if ( array_key_exists( 'user', $parts ) ) {
			$authority .= (string) $parts['user'];
			if ( array_key_exists( 'pass', $parts ) ) {
				$authority .= ':' . (string) $parts['pass'];
			}
			$authority .= '@';
		}
		$authority .= $ascii_host;
		if ( isset( $parts['port'] ) ) {
			$authority .= ':' . (string) $parts['port'];
		}

		$rebuilt = (string) $parts['scheme'] . '://' . $authority . (string) ( $parts['path'] ?? '' );
		if ( array_key_exists( 'query', $parts ) ) {
			$rebuilt .= '?' . (string) $parts['query'];
		}
		if ( array_key_exists( 'fragment', $parts ) ) {
			$rebuilt .= '#' . (string) $parts['fragment'];
		}
		return $rebuilt;
	}
}
