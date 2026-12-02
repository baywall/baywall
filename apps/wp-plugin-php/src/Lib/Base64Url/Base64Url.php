<?php
declare(strict_types=1);

namespace Baywall\Core\Lib\Base64Url;

/**
 * Base64URLエンコード/デコードクラス
 *
 * - JWTで使用
 * - デコードできない入力は `InvalidArgumentException` をスローする
 *
 * @see https://ja.wikipedia.org/wiki/Base64#%E5%A4%89%E5%BD%A2%E7%89%88
 */
class Base64Url {
	public function encode( string $data ): string {
		// `+ => -`, `/ => _`, パディング削除
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
	}

	public function decode( string $data ): string {
		// パディング追加
		$remainder = strlen( $data ) % 4;
		if ( $remainder > 0 ) {
			$data .= str_repeat( '=', 4 - $remainder );
		}
		// `- => +`, `_ => /`
		// non-strict なデコードは不正文字を捨てて文字列を返すため、失敗を発生源で検知できるよう strict にする
		$decoded = base64_decode( strtr( $data, '-_', '+/' ), true );
		if ( $decoded === false ) {
			throw new \InvalidArgumentException( '[7D2E4C1A] Invalid Base64Url string.' );
		}
		return $decoded;
	}
}
