<?php
declare(strict_types=1);

namespace Baywall\Core\Domain\ValueObject;

use Baywall\Core\Domain\ValueObject\Interfaces\ValueObject;

/**
 * `latest` / `finalized` など、eth_getBlockByNumber等で指定できるタグを表すクラス
 */
final readonly class BlockTag implements ValueObject {
	private const LATEST    = 'latest';
	private const FINALIZED = 'finalized';

	private readonly string $tag;

	private function __construct( string $tag ) {
		if ( ! in_array( $tag, array( self::LATEST, self::FINALIZED ), true ) ) {
			throw new \InvalidArgumentException( '[62BF0CAE] Invalid block tag: ' . $tag );
		}

		$this->tag = $tag;
	}

	public function value(): string {
		return $this->tag;
	}

	public function equals( self $other ): bool {
		return $this->tag === $other->tag;
	}

	public function __toString(): string {
		return $this->tag;
	}

	public static function latest(): self {
		return new self( self::LATEST );
	}

	public static function finalized(): self {
		return new self( self::FINALIZED );
	}
}
