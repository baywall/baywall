<?php
declare(strict_types=1);

namespace Baywall\Core\Application\Service;

use Baywall\Core\Application\Logging\AppLogService;
use Baywall\Core\Constant\Config;
use Baywall\Core\Domain\Repository\ChainRepository;
use Baywall\Core\Domain\Repository\CrawledBlockRepository;
use Baywall\Core\Domain\Service\BlockchainService;
use Baywall\Core\Domain\ValueObject\BlockHash;
use Baywall\Core\Domain\ValueObject\BlockTag;
use Baywall\Core\Domain\ValueObject\ChainId;
use Baywall\Core\Domain\ValueObject\CrawledBlock;

/** クロール済みブロックの初期化、巻き戻し、保存を扱うサービス */
class CrawledBlockService {
	public function __construct(
		private readonly CrawledBlockRepository $crawled_block_repository,
		private readonly ChainRepository $chain_repository,
		private readonly BlockchainService $blockchain_service,
		private readonly AppLogService $app_log_service
	) {}

	/**
	 * クロール済みブロックを初期化します
	 *
	 * canonicalな行があれば何もしません。無ければ finalized ブロックを保存します。
	 * チェーンが未登録の場合、RPC URL が未設定の場合、または finalized ブロックを取得できない場合は例外を投げます。
	 *
	 * @throws \InvalidArgumentException チェーンが未登録の場合、または RPC URL が未設定の場合
	 * @throws \RuntimeException finalized ブロックを取得できなかった場合
	 */
	public function initialize( ChainId $chain_id ): void {
		if ( null !== $this->crawled_block_repository->getLatest( $chain_id ) ) {
			// 初期化済みかどうかは毎回確認するため、info ではなく debug ログに記録する
			$this->app_log_service->debug( "[DC43864A] Crawled block number is already initialized. chainId: {$chain_id}" );
			return;
		}

		$chain = $this->chain_repository->get( $chain_id );
		if ( null === $chain ) {
			throw new \InvalidArgumentException( "[9A5C802D] Chain with ID {$chain_id} does not exist." );
		}

		$rpc_url = $chain->rpcUrl();
		if ( null === $rpc_url ) {
			throw new \InvalidArgumentException( "[A67E0A9C] Chain {$chain->id()} does not have a valid RPC URL." );
		}

		// finalized ブロックを取得できない場合は例外を投げる。これにより、請求書の発行処理も失敗する。
		$finalized_block = $this->blockchain_service->getBlockByNumber( $rpc_url, BlockTag::finalized() );
		if ( null === $finalized_block ) {
			throw new \RuntimeException( "[7ADBB5A9] Failed to get finalized block. chainId: {$chain_id}" );
		}

		$crawled_block = CrawledBlock::from(
			$finalized_block->number(),
			$finalized_block->timestamp(),
			$finalized_block->hash()
		);
		$this->saveCanonical( $chain_id, $crawled_block );

		// IssueInvoice のトランザクション内で呼ばれるため、ロールバックされるとこのログも残らない
		$this->app_log_service->info( "[93C348BA] Crawled block number initialized. chainId: {$chain_id}, blockNumber: {$crawled_block->blockNumber()}" );
	}

	/** 最新のcanonicalなクロール済みブロックを取得します */
	public function getLatestCrawledBlock( ChainId $chain_id ): ?CrawledBlock {
		return $this->crawled_block_repository->getLatest( $chain_id );
	}

	/** reorg により旧チェーンから外れたブロックをcanonicalでないものとして記録します */
	public function markAsNonCanonical( ChainId $chain_id, BlockHash $block_hash ): void {
		$this->crawled_block_repository->markAsNonCanonical( $chain_id, $block_hash );
	}

	public function saveCanonical( ChainId $chain_id, CrawledBlock $crawled_block ): void {
		$this->crawled_block_repository->saveCanonical( $chain_id, $crawled_block, Config::CRAWLED_BLOCK_RETENTION_LIMIT );
	}
}
