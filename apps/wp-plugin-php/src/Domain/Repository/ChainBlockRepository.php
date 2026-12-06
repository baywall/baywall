<?php
declare(strict_types=1);

namespace Baywall\Core\Domain\Repository;

use Baywall\Core\Domain\ValueObject\BlockNumber;
use Baywall\Core\Domain\ValueObject\ChainId;
use Baywall\Core\Domain\ValueObject\EthBlock;

interface ChainBlockRepository {
	/**
	 * ブロック情報を追加・更新します
	 *
	 * 同一 (chain_id, block_number, block_hash) の行が既にあれば上書きします。
	 */
	public function set( ChainId $chain_id, EthBlock $block, bool $finalized ): void;

	/** 最新のfinalizedブロックを取得します */
	public function findFinalized( ChainId $chain_id ): ?EthBlock;

	/** 指定ブロック番号より古い行を削除します */
	public function deleteByBlockNumber( ChainId $chain_id, BlockNumber $block_number ): void;
}
