<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Database\Repository;

use Baywall\Core\Domain\Repository\CrawledBlockRepository;
use Baywall\Core\Domain\ValueObject\BlockHash;
use Baywall\Core\Domain\ValueObject\ChainId;
use Baywall\Core\Domain\ValueObject\CrawledBlock;
use Baywall\Core\Infrastructure\WordPress\Database\TableGateway\CrawledBlockTable;

class WpCrawledBlockRepository implements CrawledBlockRepository {
	public function __construct(
		private readonly CrawledBlockTable $crawled_block_table
	) {}

	/** @inheritdoc */
	public function getLatest( ChainId $chain_id ): ?CrawledBlock {
		return $this->crawled_block_table->getLatest( $chain_id );
	}

	/** @inheritdoc */
	public function saveCanonical( ChainId $chain_id, CrawledBlock $crawled_block, int $retention_limit ): void {
		$this->crawled_block_table->saveCanonical( $chain_id, $crawled_block );
		$this->crawled_block_table->deleteExcessRecords( $chain_id, $crawled_block->blockHash(), $retention_limit );
	}

	/** @inheritdoc */
	public function markAsNonCanonical( ChainId $chain_id, BlockHash $block_hash ): void {
		$this->crawled_block_table->markAsNonCanonical( $chain_id, $block_hash );
	}
}
