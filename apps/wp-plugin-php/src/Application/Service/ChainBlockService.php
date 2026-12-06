<?php
declare(strict_types=1);

namespace Baywall\Core\Application\Service;

use Baywall\Core\Domain\Repository\ChainBlockRepository;
use Baywall\Core\Domain\ValueObject\ChainId;
use Baywall\Core\Domain\ValueObject\EthBlock;

class ChainBlockService {
	public function __construct( private readonly ChainBlockRepository $chain_block_repository ) {}

	/**
	 * ブロック情報を保存します
	 *
	 * finalized の保存時は、それに紐づく古い行の削除も行います。
	 */
	public function save( ChainId $chain_id, EthBlock $block, bool $finalized ): void {
		$this->chain_block_repository->set( $chain_id, $block, $finalized );
		if ( $finalized ) {
			$this->chain_block_repository->deleteByBlockNumber( $chain_id, $block->number() );
		}
	}
}
