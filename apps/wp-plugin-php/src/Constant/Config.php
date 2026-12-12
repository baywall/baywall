<?php
declare(strict_types=1);

namespace Baywall\Core\Constant;

/**
 * システム固定の設定値を取得するためのクラス
 */
final class Config {
	/**
	 * ERC-4361の署名用メッセージに含めるユーザー向けの説明文。
	 * トークンの有効期限や別ブラウザなど、認証情報が存在しない状況でリフレッシュトークンを発行する時に使用する。
	 *
	 * https://eips.ethereum.org/EIPS/eip-4361 には、
	 * > A human-readable ASCII assertion that the user will sign which MUST NOT include '\n' (the byte 0x0a).
	 * とあるので多言語対応は不要。
	 */
	public const ERC4361_STATEMENT = 'Sign this message to unlock the paywall.';

	/**
	 * レートの一時データの有効期限(秒)
	 */
	public const RATE_TRANSIENT_EXPIRATION = 60 * 10; // 10分

	/**
	 * app-manifestの一時データの有効期限(秒)
	 */
	public const APP_MANIFEST_TRANSIENT_EXPIRATION = 60 * 10; // 10分

	/**
	 * ブロックチェーンへのリクエストのタイムアウト(秒)
	 */
	public const BLOCKCHAIN_REQUEST_TIMEOUT = 10;

	/**
	 * ブロックチェーンへのリクエストのリトライ間隔(ミリ秒)
	 */
	public const BLOCKCHAIN_REQUEST_RETRY_INTERVALS_MS = array( 1000, 2000, 4000 );

	/**
	 * Appコントラクトのクロール処理を行うCronの間隔(秒)
	 */
	public const CRON_INTERVAL_APP_CONTRACT_CRAWL = 60 * 1; // 1分

	/**
	 * チェーンのクロール連続失敗回数の上限
	 * 連続失敗が上限に達したチェーンはクロール対象から自動的に除外される
	 *
	 * @see CRON_INTERVAL_APP_CONTRACT_CRAWL
	 */
	public const CHAIN_CONSECUTIVE_FAILURE_LIMIT = 10;

	/** ログデータの保持期間(秒) */
	public const LOG_DATA_EXPIRATION = 60 * 60 * 24 * 7; // 7日

	/** crawled_block のチェーンごとの最大保持件数（canonical / non-canonical を含めた行数の上限） */
	public const CRAWLED_BLOCK_RETENTION_LIMIT = 300;

	/** ERC-4361 nonceの認証上の有効期間(秒) */
	public const ERC4361_NONCE_AUTH_EXPIRATION = 60 * 5; // 5分

	/** ログ1件分のメッセージの最大バイト数 */
	public const LOG_MESSAGE_MAX_BYTES = 32 * 1024;

	/** ERC-4361用のnonceデータをリポジトリから削除する基準（秒） */
	public const ERC4361_NONCE_DATA_EXPIRATION = 60 * 60 * 24 * 3; // 3日

	/**
	 * 請求書トークンのデータをリポジトリから削除する基準（秒）
	 * ※ ただし、削除の対象となるのは「期限切れ」または「無効化された」レコードに限定
	 */
	public const INVOICE_TOKEN_DATA_EXPIRATION = 60 * 60 * 24 * 3; // 3日

	/**
	 * 別チェーンでの二重購入とみなす時間（秒）
	 * 請求書発行後購入キャンセルをした場合、別チェーンでの購入に制限をかける
	 * ※ スマートコントラクトでの判定が 30 分なので、倍の 1時間を設定
	 */
	public const RECENT_INVOICE_WINDOW_SECONDS = 60 * 60; // 1時間

	/**
	 * リフレッシュトークンのデータをリポジトリから削除する基準（秒）
	 * ※ ただし、削除の対象となるのは「期限切れ」または「無効化された」レコードに限定
	 */
	public const REFRESH_TOKEN_DATA_EXPIRATION = 60 * 60 * 24 * 3; // 3日

	/**
	 * 最小のブロック待機数
	 * ブロックにトランザクションが取り込まれた時点で1とカウントする
	 */
	public const MIN_CONFIRMATIONS = 1; // 【変更不可】

	/**
	 * 最大のブロック待機数（confirmations の上限）
	 *
	 * confirmations が保持上限（CRAWLED_BLOCK_RETENTION_LIMIT）を超えると、深い reorg 時に巻き戻し先が保持範囲から外れるため、上限を保持上限に連動させる。
	 * TypeScript 側の対応: apps/frontend-admin/src/constant/Config.ts の Config.MAX_CONFIRMATIONS
	 */
	public const MAX_CONFIRMATIONS = self::CRAWLED_BLOCK_RETENTION_LIMIT;

	// 以下のスレッドに以下の制限があるとの記述あり
	// https://github.com/bnb-chain/bsc/issues/113
	// - BSC: 5000
	// - Alchemy: 2000 => https://docs.alchemy.com/reference/eth-getlogs
	//
	// QuickNodeの無料プランはPolygonであっても最大5ブロックしか取得できない点に注意(有料プランであれば最大10,000ブロック)
	// -> 10秒に1回以上の頻度でリクエストする必要があり、本プラグインのクロール要件を満たさないため採用しない。
	// https://www.quicknode.com/docs/polygon/eth_getLogs

	// 一旦、Alchemyの制限に合わせる
	// ブロック生成速度が2s/blockの場合、1時間分程度のログ取得が可能。(Cronのインターバルが1時間であっても1回の取得で完了できる)
	/** `eth_getLogs`呼び出しで取得するブロック数の最大値 */
	public const GET_LOGS_MAX_RANGE = 1999;

	/**
	 * ネイティブトークンのアドレス(便宜的に使用するアドレス)
	 *
	 * @see https://github.com/ethereum/ercs/blob/master/ERCS/erc-7528.md
	 */
	public const NATIVE_TOKEN_ADDRESS = '0xEeeeeEeeeEeEeeEeEeEeeEEEeeeeEeeeeeeeEEeE';

	/**
	 * GraphQLの最大クエリ複雑度
	 *
	 * 動作する最小の値を設定
	 *
	 * @see https://webonyx.github.io/graphql-php/security/#query-complexity-analysis
	 */
	public const GRAPHQL_MAX_COMPLEXITY = 28;

	/**
	 * GraphQLの最大クエリ深度
	 *
	 * 動作する最小の値を設定
	 *
	 * @see https://webonyx.github.io/graphql-php/security/#limiting-query-depth
	 */
	public const GRAPHQL_MAX_QUERY_DEPTH = 3;

	/**
	 * GraphQLのmutationで許可される最大フィールド数
	 *
	 * mutation呼び出し時に許容するフィールド数の上限（独自ルール）
	 */
	public const GRAPHQL_MUTATION_FIELD_MAX_COUNT = 1;

	/**
	 * 販売履歴の最大取得件数
	 */
	public const SALES_HISTORIES_MAX_RESULTS = 1000;

	/**
	 * ログの最大取得件数
	 */
	public const LOGS_MAX_RESULTS = 1000;

	/**
	 * プラグインのUpdate URI（baywall.phpヘッダの`Update URI`と一致させること）
	 */
	public const UPDATE_URI = 'https://baywall.net/';

	/**
	 * app-manifest.jsonの配信URLを解決するENS名
	 */
	public const APP_MANIFEST_ENS = 'baywall.eth';

	/**
	 * app-manifest.jsonの配信URLを格納するENSテキストレコードのフィールド名
	 */
	public const ENS_TEXT_FIELD_NAME_MANIFEST = 'manifest';

	/**
	 * app manifest取得リクエストのタイムアウト(秒)
	 */
	public const APP_MANIFEST_REQUEST_TIMEOUT = 5;

	/**
	 * 更新チェックで使用するリリースチャンネル名
	 */
	public const PLUGIN_UPDATE_CHANNEL_NAME = 'stable';

	/**
	 * 更新用zipのダウンロードタイムアウト(秒)。コアのdownload_url()既定値(300)と同等
	 */
	public const PLUGIN_UPDATE_PACKAGE_DOWNLOAD_TIMEOUT = 300;

	/**
	 * トークンに登録できる小数点以下桁数の最大値
	 *
	 * ERC20の仕様上 decimals は 0〜18 が一般的であり、18を超える桁数のトークンは
	 * 金額計算（10^18ベースの扱い）で問題が生じる恐れがあるため、登録を拒否する。
	 */
	public const MAX_TOKEN_DECIMALS = 18;
}
