<?php
declare(strict_types=1);

namespace Baywall\Core\Domain\ValueObject;

use Baywall\Core\Domain\ValueObject\Interfaces\ValueObject;

/**
 * 小数点以下桁数を表す値オブジェクト
 */
readonly class Decimals implements ValueObject {
	/**
	 * 小数点以下桁数の上限
	 *
	 * ERC-20 / AggregatorV3 の decimals() は uint8 を返すため 255 が技術的上限。
	 * 上限を設けないと decimals 桁の 10 の累乗（bcpow）が巨大な文字列を確保してメモリを枯渇させる。
	 */
	private const MAX_VALUE = 255;

	private function __construct( int $decimals_value ) {
		if ( $decimals_value < 0 ) {
			throw new \InvalidArgumentException( '[7CE0FCDE] Decimals must be a non-negative integer.' );
		}
		if ( $decimals_value > self::MAX_VALUE ) {
			throw new \InvalidArgumentException( '[39B4A8FF] Decimals must be no greater than ' . self::MAX_VALUE . ". decimals: {$decimals_value}" );
		}
		$this->decimals_value = $decimals_value;
	}

	private readonly int $decimals_value;

	public function value(): int {
		return $this->decimals_value;
	}

	public static function from( int $decimals_value ): self {
		return new self( $decimals_value );
	}

	public function equals( self $other ): bool {
		return $this->decimals_value === $other->decimals_value;
	}

	public function __toString(): string {
		return (string) $this->decimals_value;
	}
}
