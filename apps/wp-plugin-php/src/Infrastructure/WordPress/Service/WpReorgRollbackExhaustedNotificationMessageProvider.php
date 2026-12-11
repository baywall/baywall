<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Service;

use Baywall\Core\Application\Port\ReorgRollbackExhaustedNotificationMessageProvider;
use Baywall\Core\Domain\ValueObject\ChainId;

class WpReorgRollbackExhaustedNotificationMessageProvider implements ReorgRollbackExhaustedNotificationMessageProvider {
	/** @inheritdoc */
	public function title(): string {
		return __( 'baywall: Failed to recover from a reorg', 'baywall' );
	}

	/** @inheritdoc */
	public function message( string $chain_name, ChainId $chain_id ): string {
		return sprintf(
			/* translators: 1: chain name, 2: chain ID, 3: site URL */
			__(
				"Site: %3\$s\nA reorg was detected on \"%1\$s\" (Chain ID: %2\$d), but no earlier block was found to roll back to. Some purchases on this chain may have been missed.\nPlease check the impact and ask your maintainer to restore the service.",
				'baywall'
			),
			$chain_name,
			$chain_id->value(),
			site_url()
		);
	}
}
