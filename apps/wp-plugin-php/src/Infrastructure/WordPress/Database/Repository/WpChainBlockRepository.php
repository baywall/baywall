<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Database\Repository;

use Baywall\Core\Domain\Repository\ChainBlockRepository;
use Baywall\Core\Domain\ValueObject\BlockNumber;
use Baywall\Core\Domain\ValueObject\ChainId;
use Baywall\Core\Domain\ValueObject\EthBlock;
use Baywall\Core\Infrastructure\WordPress\Database\TableGateway\ChainBlockTable;

class WpChainBlockRepository implements ChainBlockRepository {
	public function __construct(
		private readonly ChainBlockTable $chain_block_table
	) {}

	/** @inheritdoc */
	public function set( ChainId $chain_id, EthBlock $block, bool $finalized ): void {
		$this->chain_block_table->set( $chain_id, $block, $finalized );
	}

	/** @inheritdoc */
	public function findFinalized( ChainId $chain_id ): ?EthBlock {
		return $this->chain_block_table->findFinalized( $chain_id );
	}

	/** @inheritdoc */
	public function deleteByBlockNumber( ChainId $chain_id, BlockNumber $block_number ): void {
		$this->chain_block_table->deleteByBlockNumber( $chain_id, $block_number );
	}
}
