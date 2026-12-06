<?php
declare(strict_types=1);

namespace Baywall\Core\Domain\ValueObject;

/**
 * ブロック情報を表すクラス。
 */
readonly class EthBlock {
	private function __construct(
		private readonly BlockNumber $block_number,
		private readonly UnixTimestamp $timestamp,
		private readonly BlockHash $parent_hash,
		private readonly BlockHash $hash
	) {}

	public static function from( BlockNumber $block_number, UnixTimestamp $timestamp, BlockHash $parent_hash, BlockHash $hash ): self {
		return new self( $block_number, $timestamp, $parent_hash, $hash );
	}

	public function number(): BlockNumber {
		return $this->block_number;
	}

	public function timestamp(): UnixTimestamp {
		return $this->timestamp;
	}

	public function parentHash(): BlockHash {
		return $this->parent_hash;
	}

	public function hash(): BlockHash {
		return $this->hash;
	}
}
