<?php
declare(strict_types=1);

namespace Baywall\Core\Application\UseCase;

use Baywall\Core\Application\Exception\ChainIdMismatchException;
use Baywall\Core\Application\Exception\FinalizedBlockUnavailableException;
use Baywall\Core\Application\Logging\AuditLogService;
use Baywall\Core\Application\Service\TransactionRunner;
use Baywall\Core\Application\Service\UserAccessChecker;
use Baywall\Core\Domain\Repository\ChainRepository;
use Baywall\Core\Domain\Service\BlockchainService;
use Baywall\Core\Domain\ValueObject\BlockTag;
use Baywall\Core\Domain\ValueObject\ChainId;
use Baywall\Core\Domain\ValueObject\Confirmations;
use Baywall\Core\Domain\ValueObject\MaxLogsRange;
use Baywall\Core\Domain\ValueObject\RpcUrl;
use Baywall\Core\Constant\Config;

class SaveChain {
	public function __construct(
		private readonly UserAccessChecker $user_access_checker,
		private readonly ChainRepository $chain_repository,
		private readonly TransactionRunner $transaction_runner,
		private readonly BlockchainService $blockchain_service,
		private readonly AuditLogService $audit_log_service
	) {}

	/** チェーン情報を保存します */
	public function handle( ChainId $chain_id, ?RpcUrl $rpc_url, Confirmations $confirmations, MaxLogsRange $max_logs_range ): bool {
		$this->user_access_checker->checkHasAdminRole(); // 管理者権限が必要

		if ( $confirmations->value() > Config::MAX_CONFIRMATIONS ) {
			throw new \InvalidArgumentException( "[3AB80342] Confirmations exceeds the maximum. confirmations: {$confirmations}, max: " . Config::MAX_CONFIRMATIONS );
		}

		$result = $this->transaction_runner->transactional(
			function () use ( $chain_id, $rpc_url, $confirmations, $max_logs_range ) {

				// 更新前のチェーン情報を取得
				$chain = $this->chain_repository->get( $chain_id );
				if ( null === $chain ) {
					throw new \InvalidArgumentException( "[7D681C9D] Chain with ID {$chain_id} does not exist." );
				}

				// RPC URLが別の値になった場合はそのURLが登録しようとしているチェーンIDと一致するかどうかを確認
				if ( $rpc_url !== null && ( $chain->rpcUrl() === null || ! $rpc_url->equals( $chain->rpcUrl() ) ) ) {
					$this->checkChainId( $rpc_url, $chain_id );
					$this->checkFinalizedBlock( $rpc_url, $chain_id );
				}

				// チェーン情報を更新
				$chain->setRpcUrl( $rpc_url );
				$chain->setConfirmations( $confirmations );
				$chain->setMaxLogsRange( $max_logs_range );
				$chain->resetConsecutiveFailures(); // データ保存時はデータ取得失敗回数をリセット

				// 値を更新したチェーン情報を保存
				$this->chain_repository->save( $chain );
				// save() は連続失敗回数を書き込まないため、リセット値を専用の書き込み経路で保存する
				$this->chain_repository->saveConsecutiveFailures( $chain );

				return true;
			}
		);

		// RPC URL は API キー等を含む可能性があるため値をそのまま記録しない
		$this->audit_log_service->info( 'save_chain', "Chain saved. chainId: {$chain_id}, rpcUrl: " . ( $rpc_url === null ? 'null' : '[string]' ) );

		return $result;
	}

	/**
	 * RPC URLに接続してチェーンIDを取得し、期待されるチェーンIDと一致するか確認します。
	 * チェーンIDが一致しない場合は例外をスローします。
	 *
	 * @param RpcUrl  $rpc_url
	 * @param ChainId $expected_chain_id
	 * @throws ChainIdMismatchException
	 */
	private function checkChainId( RpcUrl $rpc_url, ChainId $expected_chain_id ): void {
		// RPC URLを使ってブロックチェーンに接続し、チェーンIDを取得
		$actual_chain_id = $this->blockchain_service->getChainId( $rpc_url );

		if ( ! $expected_chain_id->equals( $actual_chain_id ) ) {
			throw new ChainIdMismatchException( "[45BC2FC0] Expected: {$expected_chain_id}, Actual: {$actual_chain_id}" );
		}
	}

	/**
	 * RPC URLから finalized ブロックを取得できるか確認します。
	 * 取得できない（null の）場合は例外をスローします。
	 *
	 * @param RpcUrl  $rpc_url
	 * @param ChainId $chain_id
	 * @throws FinalizedBlockUnavailableException
	 */
	private function checkFinalizedBlock( RpcUrl $rpc_url, ChainId $chain_id ): void {
		$finalized_block = $this->blockchain_service->getBlockByNumber( $rpc_url, BlockTag::finalized() );
		if ( null === $finalized_block ) {
			throw new FinalizedBlockUnavailableException( "[D13FA26B] Failed to get finalized block. chainId: {$chain_id}" );
		}
	}
}
