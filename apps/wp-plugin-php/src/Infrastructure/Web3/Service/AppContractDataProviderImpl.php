<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\Web3\Service;

use Baywall\Core\Domain\Repository\ServerSignerRepository;
use Baywall\Core\Domain\Service\AppContractDataProvider;
use Baywall\Core\Domain\ValueObject\Address;
use Baywall\Core\Domain\ValueObject\ChainId;
use Baywall\Core\Domain\ValueObject\PaywallUnlockStatus;
use Baywall\Core\Domain\ValueObject\PostId;
use Baywall\Core\Infrastructure\Web3\Factory\AppContractClientFactoryImpl;

class AppContractDataProviderImpl implements AppContractDataProvider {
	public function __construct(
		private readonly AppContractClientFactoryImpl $app_contract_client_factory,
		private readonly ServerSignerRepository $server_signer_repository
	) {}

	/** 解除済みの場合に解除時の請求書IDとブロック番号を取得します */
	public function paywallUnlockStatus( ChainId $chain_id, PostId $post_id, Address $buyer_address ): ?PaywallUnlockStatus {
		$client         = $this->app_contract_client_factory->create( $chain_id );
		$signer_address = $this->server_signer_repository->getAddress();

		$res = $client->getPaywallStatus( $signer_address, $post_id, $buyer_address );

		if ( ! $res->isUnlocked() ) {
			return null;
		}

		$invoice_id            = $res->invoiceId();
		$unlocked_block_number = $res->unlockedBlockNumber();
		// isUnlocked=true なら両値が非 null という GetPaywallStatusResult の契約が崩れた場合に失敗させる
		assert( $invoice_id !== null && $unlocked_block_number !== null, '[97D03BDF] Unlocked paywall status must have invoice ID and block number.' );
		return new PaywallUnlockStatus( $invoice_id, $unlocked_block_number );
	}
}
