<?php
declare(strict_types=1);

namespace Baywall\Core\Application\Repository;

use Baywall\Core\Domain\ValueObject\ChainId;
use Baywall\Core\Domain\ValueObject\UnlockPaywallTransferEvent;

interface UnlockPaywallTransferEventRepository {
	/**
	 * イベント情報をトランザクション単位で削除してから再登録します。
	 *
	 * @param UnlockPaywallTransferEvent[] $events
	 */
	public function saveAll( ChainId $chain_id, array $events ): void;
}
