<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\Web3;

use Baywall\Core\Infrastructure\Retry\Retryer;
use Baywall\Core\Constant\Config;

class BlockchainRetryer {
	/**
	 * @param int[] $intervals_ms
	 */
	public function __construct( array $intervals_ms = Config::BLOCKCHAIN_REQUEST_RETRY_INTERVALS_MS ) {
		$this->intervals_ms = $intervals_ms;
	}

	/** @var int[] */
	private readonly array $intervals_ms;

	/** @return mixed */
	public function execute( callable $callback ) {
		return ( new Retryer() )->execute( $callback, $this->intervals_ms );
	}
}
