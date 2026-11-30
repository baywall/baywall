<?php
declare(strict_types=1);

namespace Baywall\Core\Application\ValueObject;

/**
 * app-manifest.json の `wordPressPlugin.channels.{channel}` エントリを表す値オブジェクト。
 *
 * バージョン情報とダウンロード用URL、および中間者改ざん対策用のsha256ファイルURLを保持する。
 * 文字列フィールドはいずれも非空文字列が前提であり、空文字・型違いの場合は`\InvalidArgumentException`を送出する。
 * `requiresPhpExtensions`は非空文字列のリスト（空配列は追加要件なし）が前提で、連想配列・要素不正でも
 * `\InvalidArgumentException`を送出する。
 */
readonly class PluginUpdateChannel {
	/**
	 * @param string[] $requires_php_extensions 更新先プラグインが要求するPHP拡張のリスト
	 */
	public function __construct(
		string $version,
		string $requires_wordpress,
		string $requires_php,
		array $requires_php_extensions,
		string $url,
		string $sha256_url
	) {
		$this->assertNonEmptyString( $version, 'version', '[7C8A91DE]' );
		$this->assertNonEmptyString( $requires_wordpress, 'requiresWordPress', '[0181D7C5]' );
		$this->assertNonEmptyString( $requires_php, 'requiresPhp', '[B2B0E196]' );
		$this->assertNonEmptyStringList( $requires_php_extensions, 'requiresPhpExtensions', '[05483F9C]' );
		$this->assertNonEmptyString( $url, 'url', '[6273710F]' );
		$this->assertNonEmptyString( $sha256_url, 'sha256Url', '[D8E64E7C]' );

		$this->version                 = $version;
		$this->requires_wordpress      = $requires_wordpress;
		$this->requires_php            = $requires_php;
		$this->requires_php_extensions = $requires_php_extensions;
		$this->url                     = $url;
		$this->sha256_url              = $sha256_url;
	}

	private readonly string $version;
	private readonly string $requires_wordpress;
	private readonly string $requires_php;
	/** @var string[] */
	private readonly array $requires_php_extensions;
	private readonly string $url;
	private readonly string $sha256_url;

	/** 更新先のプラグインバージョンを取得します。 */
	public function version(): string {
		return $this->version;
	}

	/** 更新先プラグインが要求するWordPressの最低バージョンを取得します。 */
	public function requiresWordPress(): string {
		return $this->requires_wordpress;
	}

	/** 更新先プラグインが要求するPHPの最低バージョンを取得します。 */
	public function requiresPhp(): string {
		return $this->requires_php;
	}

	/**
	 * 更新先プラグインが要求するPHP拡張のリストを取得します。
	 *
	 * @return string[]
	 */
	public function requiresPhpExtensions(): array {
		return $this->requires_php_extensions;
	}

	/** 更新用zipファイルのダウンロードURLを取得します。 */
	public function url(): string {
		return $this->url;
	}

	/** 更新用zipファイルのsha256チェックサムファイルのURLを取得します。 */
	public function sha256Url(): string {
		return $this->sha256_url;
	}

	/**
	 * フィールドが非空文字列であることを検証します。
	 *
	 * @throws \InvalidArgumentException 空文字の場合
	 */
	private function assertNonEmptyString( string $value, string $field_name, string $id ): void {
		if ( '' === $value ) {
			throw new \InvalidArgumentException( "[{$id}] Plugin update channel field '{$field_name}' must be a non-empty string." );
		}
	}

	/**
	 * 非空文字列のリスト（連想配列不可・空配列は許可）であることを検証します。
	 *
	 * @param array<mixed> $value 検証対象（要素は非空文字列であること）
	 * @throws \InvalidArgumentException 連想配列、または要素が非空文字列でない場合
	 */
	private function assertNonEmptyStringList( array $value, string $field_name, string $id ): void {
		$message = "[{$id}] Plugin update channel field '{$field_name}' must be a list of non-empty strings.";
		if ( ! array_is_list( $value ) ) {
			throw new \InvalidArgumentException( $message );
		}
		foreach ( $value as $element ) {
			if ( ! is_string( $element ) || '' === $element ) {
				throw new \InvalidArgumentException( $message );
			}
		}
	}
}
