<?php
declare(strict_types=1);

namespace Baywall\Core\Lib\Idn;

class IdnHostNormalizer {
	/**
	 * IDN ホストを punycode（`xn--` 開始の ASCII）へ正規化します。
	 *
	 * ext-intl が無い場合は小文字化のみで返し、変換に失敗した場合は `null` を返します。
	 * 各呼び出し側で失敗時の扱い（拒否 / 素通し比較）を決めます。
	 */
	public static function normalize( string $host ): ?string {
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
