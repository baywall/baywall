<?php
declare(strict_types=1);

namespace Baywall\Core\Application\Service;

use Baywall\Core\Domain\Repository\ChainRepository;
use Baywall\Core\Domain\Service\AppContractDataProvider;
use Baywall\Core\Domain\Service\BlockchainService;
use Baywall\Core\Domain\Specification\ConfirmationsSpecification;
use Baywall\Core\Domain\ValueObject\Address;
use Baywall\Core\Domain\ValueObject\ChainId;
use Baywall\Core\Domain\ValueObject\InvoiceId;
use Baywall\Core\Domain\ValueObject\PaywallUnlockStatus;
use Baywall\Core\Domain\ValueObject\PostId;

class ConfirmationsService {
	public function __construct(
		private readonly ChainRepository $chain_repository,
		private readonly AppContractDataProvider $app_contract_data_provider,
		private readonly BlockchainService $blockchain_service,
		private readonly ConfirmationsSpecification $confirmations_specification
	) {}

	/**
	 * ブロックチェーンに問い合わせて該当の投稿が購入され、指定待機ブロック経過しているかどうかを返します
	 *
	 * ※ 販売履歴のチェックは行いません
	 */
	public function isConfirmed( ChainId $chain_id, PostId $post_id, Address $buyer_address ): bool {
		return $this->findConfirmedUnlock( $chain_id, $post_id, $buyer_address ) !== null;
	}

	/**
	 * 確認済みの場合に解除時の請求書IDを返します。未確認の場合は null を返します
	 *
	 * ※ 販売履歴のチェックは行いません
	 */
	public function confirmedInvoiceId( ChainId $chain_id, PostId $post_id, Address $buyer_address ): ?InvoiceId {
		return $this->findConfirmedUnlock( $chain_id, $post_id, $buyer_address )?->invoiceId();
	}

	/**
	 * 確認済みの解除記録を取得します。未解除・未確認の場合は null を返します
	 */
	private function findConfirmedUnlock( ChainId $chain_id, PostId $post_id, Address $buyer_address ): ?PaywallUnlockStatus {
		$chain = $this->chain_repository->get( $chain_id );
		if ( null === $chain ) {
			throw new \LogicException( "[D20245FE] Chain with ID {$chain_id} does not exist." );
		}

		// 購入時の請求書IDとブロック番号をコントラクトから取得
		$unlock_status = $this->app_contract_data_provider->paywallUnlockStatus( $chain_id, $post_id, $buyer_address );
		if ( $unlock_status === null ) {
			return null; // コントラクトのストレージに解除済みの記録がない場合は支払いが確認できないとみなす
		}

		// 現在のブロック番号をブロックチェーンから取得
		$rpc_url = $chain->rpcUrl();
		if ( null === $rpc_url ) {
			throw new \InvalidArgumentException( "[6DD872FD] Chain {$chain_id} does not have a valid RPC URL." );
		}
		$current_block_number = $this->blockchain_service->getBlockNumber( $rpc_url );

		// ブロックが待機済みかどうかを判定して返す
		$confirmations = $chain->confirmations();
		if ( ! $this->confirmations_specification->isConfirmed( $unlock_status->unlockedBlockNumber(), $current_block_number, $confirmations ) ) {
			return null;
		}
		return $unlock_status;
	}
}
