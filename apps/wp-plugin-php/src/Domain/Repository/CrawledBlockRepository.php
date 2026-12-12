<?php
declare(strict_types=1);

namespace Baywall\Core\Domain\Repository;

use Baywall\Core\Domain\ValueObject\BlockHash;
use Baywall\Core\Domain\ValueObject\ChainId;
use Baywall\Core\Domain\ValueObject\CrawledBlock;

interface CrawledBlockRepository {
	/**
	 * 指定チェーンで最新のcanonicalなクロール済みブロックを取得します
	 *
	 * canonicalな行が無い（未初期化か、巻き戻しの結果すべての行がcanonicalでなくなった）場合は null を返します。
	 *
	 * @return CrawledBlock|null
	 */
	public function getLatest( ChainId $chain_id ): ?CrawledBlock;

	/**
	 * 同じハッシュの行を再保存すると is_canonical が 1 に戻ります。created_at は更新されません
	 *
	 * @param int $retention_limit チェーンごとに保持する行数の上限（canonical / non-canonical を含めた件数）
	 */
	public function saveCanonical( ChainId $chain_id, CrawledBlock $crawled_block, int $retention_limit ): void;

	/** 指定したブロックハッシュの行をcanonicalでないものとして記録します（reorgにより旧チェーンから外れたブロックです） */
	public function markAsNonCanonical( ChainId $chain_id, BlockHash $block_hash ): void;
}
