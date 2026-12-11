<?php
declare(strict_types=1);

namespace Baywall\Core\Application\Port;

use Baywall\Core\Domain\ValueObject\Address;
use Baywall\Core\Domain\ValueObject\BlockNumber;
use Baywall\Core\Domain\ValueObject\GetPaywallStatusResult;
use Baywall\Core\Domain\ValueObject\Hex;
use Baywall\Core\Domain\ValueObject\PostId;
use Baywall\Core\Domain\ValueObject\UnlockPaywallTransferEvent;

interface AppContractClient {
	/**
	 * ペイウォール解除時のトークン転送イベントを取得します。
	 *
	 * @param BlockNumber $from_block 開始ブロック番号
	 * @param BlockNumber $to_block   終了ブロック番号
	 * @param Address     $server_signer_address サーバーの署名用ウォレットアドレス
	 * @return UnlockPaywallTransferEvent[] イベントの配列
	 */
	public function getUnlockPaywallTransferEvents(
		BlockNumber $from_block,
		BlockNumber $to_block,
		Address $server_signer_address
	): array;

	/**
	 * ペイウォール解除状態を取得します。
	 *
	 * @param Address $signer_address サーバーの署名用ウォレットアドレス
	 * @param PostId  $post_id        記事ID
	 * @param Address $buyer_address  購入者のウォレットアドレス
	 */
	public function getPaywallStatus( Address $signer_address, PostId $post_id, Address $buyer_address ): GetPaywallStatusResult;

	/**
	 * プラグインハッシュが有効かどうかを取得します。
	 *
	 * @param string $algorithm ハッシュのアルゴリズム名（例: 'sha256'）
	 * @param Hex    $hash      ハッシュ値（0x + 16進文字列）
	 */
	public function isValidPluginHash( string $algorithm, Hex $hash ): bool;
}
