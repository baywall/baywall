<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Plugin;

use Baywall\Core\Application\Port\AppContractClientFactory;
use Baywall\Core\Application\Service\EnsRpcUrlResolver;
use Baywall\Core\Constant\Config;
use Baywall\Core\Domain\ValueObject\ChainId;
use Baywall\Core\Domain\ValueObject\Hex;
use Baywall\Core\Infrastructure\WordPress\Service\WpAppManifestFetcher;

/**
 * プラグイン更新用zipパッケージのハッシュを検証するクラス。
 *
 * `upgrader_pre_download`フィルターにおいてコアのダウンロードを肩代わりし、
 * 展開前にzip の sha256 が App コントラクトに登録された値と一致するか検証した上で
 * ローカルパスを返し、コアの展開処理に引き継ぐ。
 *
 * Fail-closed: 検証を継続できない状況（manifest取得失敗・URL不一致・ハッシュ未登録・
 * コントラクト呼び出し失敗など）では `WP_Error` を返して更新自体を中止させる。
 */
class WpPluginPackageChecksumVerifier {

	/** ハッシュアルゴリズム名（コントラクト登録キーと同一の表記を使う） */
	private const HASH_ALGORITHM = 'sha256';

	public function __construct(
		private readonly WpAppManifestFetcher $manifest_fetcher,
		private readonly WpPluginInfoProvider $plugin_info_provider,
		private readonly EnsRpcUrlResolver $ens_rpc_url_resolver,
		private readonly AppContractClientFactory $app_contract_client_factory
	) {}

	/**
	 * `upgrader_pre_download`フィルターでの事前検証を行います。
	 *
	 * @param string               $package    パッケージのURL
	 * @param \WP_Upgrader         $upgrader   アップグレーダーのインスタンス（本検証では未使用）
	 * @param array<string, mixed> $hook_extra フィルタに渡された追加引数（type/plugin等）
	 */
	public function verifyPreDownload( string $package, \WP_Upgrader $upgrader, array $hook_extra ): string|false|\WP_Error {
		// 対象外は素通し（他プラグイン・コア・テーマの更新に影響しない）
		if ( ! isset( $hook_extra['type'] ) || 'plugin' !== $hook_extra['type'] ) {
			return false;
		}
		if ( ! isset( $hook_extra['plugin'] ) || $hook_extra['plugin'] !== $this->pluginBaseName() ) {
			return false;
		}

		// manifestをこの時点で再取得（fail-closed: 取得失敗時は更新自体を中止する）
		try {
			// ENS解決に使うEthereum MainnetのRPC URLを解決する（未登録時はfail-closedで更新を中止する）
			$rpc_url = $this->ens_rpc_url_resolver->resolve();
			if ( null === $rpc_url ) {
				return new \WP_Error( 'baywall_checksum_verification_failed', '[CFCCA265] RPC URL for Ethereum Mainnet is not registered.' );
			}

			$channel = $this->manifest_fetcher->fetch( $rpc_url );
		} catch ( \Throwable $e ) {
			return new \WP_Error( 'baywall_checksum_verification_failed', '[A8FA65AE] Failed to fetch app-manifest.json: ' . $e->getMessage() );
		}

		// URL整合確認
		if ( $package !== $channel->url() ) {
			return new \WP_Error( 'baywall_checksum_verification_failed', "[4EFC8592] Package URL ({$package}) does not match app-manifest.json URL ({$channel->url()})." );
		}

		// 更新用zipを一時ファイルへダウンロード（コアのダウンロードを肩代わり）
		// `download_url`はwp-admin/includes/file.phpに定義されるが、cron(自動更新)経路では未読込の可能性があるため防御的にrequireする
		if ( ! function_exists( 'download_url' ) ) {
			// @phpstan-ignore requireOnce.fileNotFound, requireOnce.fileNotFound
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$tmp_path = download_url( $package, Config::PLUGIN_UPDATE_PACKAGE_DOWNLOAD_TIMEOUT );
		if ( is_wp_error( $tmp_path ) ) {
			return new \WP_Error( 'baywall_package_download_failed', '[14CFFD45] Failed to download the update package. ' . $tmp_path->get_error_message(), $tmp_path->get_error_data() );
		}

		// ダウンロードしたzipのsha256ハッシュを算出してコントラクトと照合する。
		// 以降の全失敗経路では一時ファイルを削除する（蓄積を防ぐ）。
		$actual_sha256 = hash_file( 'sha256', $tmp_path );
		if ( false === $actual_sha256 ) {
			unlink( $tmp_path );
			return new \WP_Error( 'baywall_checksum_mismatch', "[9C9CA25F] Failed to calculate sha256 hash of the downloaded package. ({$tmp_path})" );
		}

		try {
			$client   = $this->app_contract_client_factory->create( ChainId::from( 1 ) );
			$is_valid = $client->isValidPluginHash( self::HASH_ALGORITHM, Hex::from( '0x' . strtolower( $actual_sha256 ) ) );
		} catch ( \Throwable $e ) {
			unlink( $tmp_path );
			return new \WP_Error( 'baywall_checksum_verification_failed', '[C69EFB09] Failed to verify the package hash with the app contract: ' . $e->getMessage() );
		}

		if ( ! $is_valid ) {
			unlink( $tmp_path );
			return new \WP_Error( 'baywall_checksum_mismatch', "[644577E9] Package hash is not registered in the app contract. actual: {$actual_sha256}" );
		}

		// 検証済みの一時ファイルパスを返す。コアはこれをローカルパッケージとして展開し、展開後に自動削除する
		return $tmp_path;
	}

	/**
	 * プラグインのベース名を取得します。
	 */
	private function pluginBaseName(): string {
		return plugin_basename( $this->plugin_info_provider->mainFilePath() );
	}
}
