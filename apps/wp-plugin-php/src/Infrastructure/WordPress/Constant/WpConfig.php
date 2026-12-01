<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Constant;

// Windowsでも混合セパレータにならないよう、読み込み時に正規化済みパスを求めておく。
// クラス定数式は関数呼び出しを含められないため、`define`で定義した定数をクラス定数から参照する。
if ( ! defined( 'BAYWALL_ROOT_DIR' ) ) {
	define( 'BAYWALL_ROOT_DIR', wp_normalize_path( dirname( __DIR__, 4 ) ) );
}

/**
 * WordPressにのみ関連する設定値を取得するためのクラス
 */
final class WpConfig {

	/**
	 * このプラグインのルートディレクトリ
	 * (エントリファイルが存在するディレクトリのパス。セパレータは`/`に正規化済み)
	 */
	public const ROOT_DIR = \BAYWALL_ROOT_DIR;

	/**
	 * ペイウォールブロックのブロック名
	 * ※ block.jsonの"name"フィールドと整合性を取ること
	 */
	public const PAYWALL_BLOCK_NAME = 'baywall/paywall';

	/**
	 * ペイウォールブロックのダミーブロック名
	 * ※ 確実に他のプラグインと競合しないブロック名を指定。
	 * この文字列は`wp_posts`テーブルの`post_content`列に書き込まれるため原則変更不可。
	 * ⚠️ プラグイン名等が変更されたとしても（DBの更新をしないまま）この値を変更してはいけない。
	 */
	public const PAYWALL_BLOCK_DUMMY_NAME = 'ed8f6bb06b7a/b0fe5c007751';

	/**
	 * ペイウォールブロックに付与するHTMLのCSSクラス名
	 * ※ TypeScript側と整合性を取ること
	 */
	public const PAYWALL_BLOCK_CSS_CLASS_NAME = 'ae6cefc4-82d4-4220-840b-d74538ea7284';

	/**
	 * ペイウォールウィジェットのホスト要素に出力するテーマ属性名
	 * ※ TypeScript側と整合性を取ること
	 */
	public const THEME_ATTRIBUTE_NAME = 'data-baywall-theme';

	/**
	 * PHPから渡される変数名
	 * ※ TypeScript側と整合性を取ること
	 */
	public const PHP_VAR_NAME = 'php_var_20792bdd';

	/** REST APIの名前空間 */
	// プラグイン名を小文字にしたものを識別子として使用
	public const REST_NAMESPACE = 'baywall';

	/** GraphQLのルート名 */
	public const GRAPHQL_ROUTE = 'graphql';
	/** GraphQLスキーマファイルへのパス */
	public const GRAPHQL_SCHEMA_PATH = self::ROOT_DIR . '/resources/graphql/schema/schema.graphql';
	/** GraphQLスキーマのキャッシュファイル(PHPファイル)へのパス */
	public const GRAPHQL_CACHE_PATH = self::ROOT_DIR . '/var/cache/graphql-schema.php';

	/** プラグインがサポートするWordPressバージョンの定義JSONへのパス */
	public const WP_VERSIONS_JSON_PATH = self::ROOT_DIR . '/resources/wp-versions.json';
	/** プラグインがサポートするPHPバージョンの定義JSONへのパス */
	public const PHP_VERSIONS_JSON_PATH = self::ROOT_DIR . '/resources/php-versions.json';

	/** アクセストークンの有効期限(秒) */
	public const ACCESS_TOKEN_EXPIRATION = 60 * 15; // 15分
	/** リフレッシュトークンの有効期限(秒) */
	public const REFRESH_TOKEN_EXPIRATION_DURATION = 60 * 60 * 24 * 14; // 2週間
	/** 請求書トークンの有効期限(秒) */
	public const INVOICE_TOKEN_EXPIRATION_DURATION = 60 * 15; // 15分

	/** JWTの署名アルゴリズム */
	public const JWT_ALGORITHM = 'HS256'; // HMAC-SHA256
	/** JWTの秘密鍵の長さ(文字数) */
	public const JWT_SECRET_KEY_LENGTH = 64;

	/** 認証系REST APIのルートプレフィックス */
	public const REST_ROUTE_AUTH_PREFIX = 'auth';
	/** アクセストークン(+リフレッシュトークン)更新のルート名 */
	public const REST_ROUTE_AUTH_REFRESH = 'auth/refresh';
	/** ログアウトのルート名 */
	public const REST_ROUTE_AUTH_LOGOUT = 'auth/logout';
	/** 請求書トークンをアクセストークン(+リフレッシュトークン)と引き換えるルート名 */
	public const REST_ROUTE_AUTH_TOKEN_INVOICE = 'auth/invoice';
	/** 有料コンテンツを取得するルート名 */
	public const REST_ROUTE_PAID_CONTENT = 'paid-content';

	/** リフレッシュトークンを保存するクッキー名 */
	public const COOKIE_NAME_REFRESH_TOKEN = 'baywall_refresh_token';
	/** アクセストークンを保存するクッキー名 */
	public const COOKIE_NAME_ACCESS_TOKEN = 'baywall_access_token';
	/** 請求書トークンを保存するクッキー名 */
	public const COOKIE_NAME_INVOICE_TOKEN = 'baywall_invoice_token';

	/** Gutenbergブロックで設定された販売ネットワークカテゴリIDの属性名 */
	public const BLOCK_ATTR_NAME_SELLING_NETWORK_CATEGORY_ID = 'sellingNetworkCategoryId';
	/** Gutenbergブロックで設定された販売価格の金額の属性名 */
	public const BLOCK_ATTR_NAME_SELLING_AMOUNT = 'sellingAmount';
	/** Gutenbergブロックで設定された販売価格の通貨の属性名 */
	public const BLOCK_ATTR_NAME_SELLING_SYMBOL = 'sellingSymbol';

	private const BLOCK_BUILD_RELATIVE_DIR = 'public/block';
	/** `block.json`へのパス */
	public const BLOCK_JSON_PATH = self::ROOT_DIR . '/' . self::BLOCK_BUILD_RELATIVE_DIR . '/block.json';
	/** ブロックエディタ用の『index.asset.php』ファイルへのパス */
	public const BLOCK_ASSET_PATH = self::ROOT_DIR . '/' . self::BLOCK_BUILD_RELATIVE_DIR . '/index.asset.php';
	/** ブロックエディタ用の『index.js』ファイルへの相対パス(URL生成に使用) */
	public const BLOCK_JS_RELATIVE_PATH = self::BLOCK_BUILD_RELATIVE_DIR . '/index.js';
	/** ブロックエディタ用の『index.css』ファイルへの相対パス(URL生成に使用) */
	public const BLOCK_CSS_RELATIVE_PATH = self::BLOCK_BUILD_RELATIVE_DIR . '/index.css';
	/** ペイウォールブロックスクリプトのハンドル名 */
	public const HANDLE_NAME_BLOCK_SCRIPT = '6e7ba80738b3f81da8c4f83d13e6a344'; // 『src/block/index.js』(文字列)のMD5ハッシュ値

	private const ADMIN_BUILD_RELATIVE_DIR = 'public/admin';
	/** 管理画面用『index.asset.php』ファイルへのパス */
	public const ADMIN_ASSET_PATH = self::ROOT_DIR . '/' . self::ADMIN_BUILD_RELATIVE_DIR . '/index.asset.php';
	/** 管理画面用『index.js』ファイルへの相対パス(URL生成に使用) */
	public const ADMIN_JS_RELATIVE_PATH = self::ADMIN_BUILD_RELATIVE_DIR . '/index.js';
	/** 管理画面アプリをマウントするルート要素のID */
	public const ADMIN_ROOT_DIV_ID = 'b1196eb9-a07c-4c41-9d75-ee6830ce7321';
	/** 管理画面スクリプトのハンドル名 */
	public const HANDLE_NAME_ADMIN_SCRIPT = '4c452b4ecb0e32a9563a7a76a9d5ee2c'; // 『public/admin/index.js』(文字列)のMD5ハッシュ値

	private const VIEW_BUILD_RELATIVE_DIR = 'public/view';
	/** ゲストユーザー(一般の訪問者)表示用『index.asset.php』ファイルへのパス */
	public const VIEW_ASSET_PATH = self::ROOT_DIR . '/' . self::VIEW_BUILD_RELATIVE_DIR . '/index.asset.php';
	/** ゲストユーザー(一般の訪問者)表示用『index.js』ファイルへの相対パス(URL生成に使用) */
	public const VIEW_JS_RELATIVE_PATH = self::VIEW_BUILD_RELATIVE_DIR . '/index.js';
	/** ゲストユーザー(一般の訪問者)表示用『index.css』ファイルへの相対パス(URL生成に使用) */
	public const VIEW_CSS_RELATIVE_PATH = self::VIEW_BUILD_RELATIVE_DIR . '/index.css';
	/** 投稿表示用スクリプトのハンドル名 */
	public const HANDLE_NAME_VIEW_SCRIPT = '7f21752c82485b2bc9afb940ba2a6794'; // 『public/view/index.js』(文字列)のMD5ハッシュ値
	/** 投稿表示用ホスト要素スタイルのハンドル名 */
	public const HANDLE_NAME_VIEW_HOST_STYLE = '8b57f78d400e2a3d3d83373cd57e671a';
	/** 管理画面用横overflow抑止スタイルのハンドル名 */
	public const HANDLE_NAME_ADMIN_RESPONSIVE_OVERFLOW_STYLE = '77b0b24d9da48df057c790d2d06e7cec'; // 『admin-responsive-overflow-style』(文字列)のMD5ハッシュ値
}
