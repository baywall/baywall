<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\System;

use Baywall\Core\Application\Port\Environment;

class RuntimeEnvironmentChecker {
	/** @param Environment $environment 実行環境 */
	public function __construct( private readonly Environment $environment ) {}

	/**
	 * 64ビットのPHP環境であることを確認します。
	 *
	 * @param int $php_int_size PHPの整数サイズ(バイト数)。通常は `PHP_INT_SIZE` を渡します。
	 */
	public function checkIs64bit( int $php_int_size ): void {
		if ( $php_int_size !== 8 ) {
			throw new \RuntimeException( '[D55151B4] This application requires a 64-bit PHP environment.' );
		}
	}

	/**
	 * 本番環境で、サイトアドレスが HTTPS でない場合に例外を投げます。
	 *
	 * Secure 属性付き Cookie が使用可能かどうかのチェック を実施します。
	 *
	 * @param string $home_url サイトアドレス（購入者がアクセスする URL ）。
	 * @throws \RuntimeException 本番環境でサイトアドレスが HTTPS でない場合
	 */
	public function checkHomeUrlIsHttps( string $home_url ): void {
		if ( ! $this->environment->isProduction() ) {
			return; // 開発・テスト環境では判定しない（issue 目的の「開発環境以外」）
		}
		$scheme = parse_url( $home_url, PHP_URL_SCHEME );
		// 空文字・スキームなし・パース不能も https 不可として例外にする
		if ( ! is_string( $scheme ) || 'https' !== strtolower( $scheme ) ) {
			throw new \RuntimeException( '[2C3C4A67] This plugin requires an HTTPS site URL. - "' . $home_url . '"' );
		}
	}
}
