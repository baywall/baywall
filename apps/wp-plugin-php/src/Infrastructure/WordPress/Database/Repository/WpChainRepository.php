<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Database\Repository;

use Baywall\Core\Application\Logging\AppLogService;
use Baywall\Core\Domain\Entity\Chain;
use Baywall\Core\Domain\Repository\ChainRepository;
use Baywall\Core\Infrastructure\WordPress\Database\TableGateway\ChainTable;
use Baywall\Core\Domain\Specification\ChainsSpecification;
use Baywall\Core\Domain\ValueObject\ChainId;
use Baywall\Core\Domain\ValueObject\Confirmations;
use Baywall\Core\Domain\ValueObject\MaxLogsRange;
use Baywall\Core\Domain\ValueObject\NetworkCategoryId;
use Baywall\Core\Domain\ValueObject\RpcUrl;
use Baywall\Core\Infrastructure\WordPress\Database\Record\ChainTableRecord;

class WpChainRepository implements ChainRepository {
	public function __construct(
		private readonly ChainTable $chain_table,
		private readonly AppLogService $app_log_service
	) {}

	/** @inheritdoc */
	public function get( ChainId $chain_id ): ?Chain {
		$filtered_chains = array_values(
			array_filter( $this->all(), ( new ChainsSpecification( chain_id: $chain_id ) )->isSatisfiedBy( ... ) )
		);
		assert( count( $filtered_chains ) <= 1, '[BB8A90CF] should return at most one record.' );
		return empty( $filtered_chains ) ? null : $filtered_chains[0];
	}

	/** @inheritdoc */
	public function all(): array {
		return array_map(
			fn( ChainTableRecord $record ) => new Chain(
				ChainId::from( $record->chainIdValue() ),
				$record->nameValue(),
				NetworkCategoryId::from( $record->networkCategoryIdValue() ),
				$this->resolveRpcUrl( $record ),
				Confirmations::from( $record->confirmationsValue() ),
				MaxLogsRange::from( $record->maxLogsRangeValue() ),
				$record->consecutiveFailuresValue(),
				$record->blockExplorerUrlValue()
			),
			$this->chain_table->all()
		);
	}

	/**
	 * 行のRPC URLを読み込みます。
	 *
	 * 変更前の正当なhttp保存値などが読み込み例外になるとチェーン一覧・支払確認の全体が壊れ、
	 * UIから復旧できなくなるため「RPC URL 未設定」へ縮退します（他のフィールドの検証例外は従来どおり送出する）。
	 * RPC URLはAPIキー等を含みうるため、ログにはURL値を残さずchain IDのみを記録します。
	 */
	private function resolveRpcUrl( ChainTableRecord $record ): ?RpcUrl {
		try {
			return RpcUrl::fromNullable( $record->rpcUrlValue() );
		} catch ( \InvalidArgumentException ) {
			$this->logDegradedRpcUrl( $record );
			return null;
		}
	}

	private function logDegradedRpcUrl( ChainTableRecord $record ): void {
		$this->app_log_service->warn( '[B7CA96B2] RPC URL is unavailable (invalid format or scheme not allowed). chain ID: ' . $record->chainIdValue() );
	}

	/** @inheritdoc */
	public function save( Chain $chain ): void {
		$this->chain_table->save( $chain );
	}

	/** @inheritdoc */
	public function saveConsecutiveFailures( Chain $chain ): void {
		$this->chain_table->saveConsecutiveFailures( $chain->id()->value(), $chain->consecutiveFailures() );
	}
}
