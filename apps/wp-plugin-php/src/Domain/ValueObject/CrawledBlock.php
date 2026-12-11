<?php
declare(strict_types=1);

namespace Baywall\Core\Domain\ValueObject;

/**
 * クロール済みブロックの記録を表すクラス。
 *
 * ブロックの巻き戻し（reorg）を検知するため、ブロックハッシュとブロック時刻を保持します。
 * is_canonical は保持しません。canonicalなブロックだけを読み取り、フラグの更新は markAsNonCanonical() が行います。
 */
readonly class CrawledBlock {
	private function __construct(
		private BlockNumber $block_number,
		private UnixTimestamp $block_timestamp,
		private BlockHash $block_hash
	) {}

	public static function from( BlockNumber $block_number, UnixTimestamp $block_timestamp, BlockHash $block_hash ): self {
		return new self( $block_number, $block_timestamp, $block_hash );
	}

	public function blockNumber(): BlockNumber {
		return $this->block_number;
	}

	public function blockTimestamp(): UnixTimestamp {
		return $this->block_timestamp;
	}

	public function blockHash(): BlockHash {
		return $this->block_hash;
	}
}
