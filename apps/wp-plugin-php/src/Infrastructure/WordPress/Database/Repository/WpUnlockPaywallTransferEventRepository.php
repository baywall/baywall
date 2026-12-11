<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Database\Repository;

use Baywall\Core\Application\Repository\UnlockPaywallTransferEventRepository;
use Baywall\Core\Domain\ValueObject\ChainId;
use Baywall\Core\Domain\ValueObject\UnlockPaywallTransferEvent;
use Baywall\Core\Infrastructure\WordPress\Database\TableGateway\UnlockPaywallTransactionTable;
use Baywall\Core\Infrastructure\WordPress\Database\TableGateway\UnlockPaywallTransferEventTable;

class WpUnlockPaywallTransferEventRepository implements UnlockPaywallTransferEventRepository {
	public function __construct(
		private readonly UnlockPaywallTransactionTable $unlock_paywall_transaction_table,
		private readonly UnlockPaywallTransferEventTable $unlock_paywall_transfer_event_table
	) {}

	/**
	 * トランザクション単位でイベントを削除してから再登録します。
	 *
	 * reorg で同一トランザクションのイベントが再取得された場合に、主キー衝突や `log_index` 変更時の旧行残置を防ぐため、
	 * 呼び出し側の DB トランザクションを前提とする（現状は `AppContractCrawlService::saveEvents()` の `transactional()` 内から呼ばれる）。
	 *
	 * @param UnlockPaywallTransferEvent[] $events
	 */
	public function saveAll( ChainId $chain_id, array $events ): void {
		// 初出順を維持したまま transaction_hash ごとにグループ化
		$groups = array();
		foreach ( $events as $event ) {
			$groups[ $event->transactionHash()->value() ][] = $event;
		}

		foreach ( $groups as $group ) {
			$first = $group[0];

			// 同一トランザクションのログはブロック情報・removed が同一のため、グループ先頭の値で1回だけ保存
			$this->unlock_paywall_transaction_table->save(
				$first->invoiceId(),
				$chain_id,
				$first->blockNumber(),
				$first->blockTimestamp(),
				$first->transactionHash(),
				$first->blockHash(),
				$first->removed()
			);

			// 再取得時に主キー衝突しないよう、再登録の前に当該トランザクションの行を削除
			$this->unlock_paywall_transfer_event_table->deleteByTransactionHash( $chain_id, $first->transactionHash() );

			foreach ( $group as $event ) {
				$this->unlock_paywall_transfer_event_table->save(
					$event->invoiceId(),
					$event->postId(),
					$chain_id,
					$event->transactionHash(),
					$event->logIndex(),
					$event->fromAddress(),
					$event->toAddress(),
					$event->tokenAddress(),
					$event->amount(),
					$event->transferType()
				);
			}
		}
	}
}
