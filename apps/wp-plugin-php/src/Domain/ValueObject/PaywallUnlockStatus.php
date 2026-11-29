<?php
declare(strict_types=1);

namespace Baywall\Core\Domain\ValueObject;

/**
 * ペイウォール解除済みの状態を表すクラス(解除時の請求書IDとブロック番号)
 */
readonly class PaywallUnlockStatus {
	public function __construct(
		private readonly InvoiceId $invoice_id,
		private readonly BlockNumber $unlocked_block_number
	) {}

	public function invoiceId(): InvoiceId {
		return $this->invoice_id;
	}

	public function unlockedBlockNumber(): BlockNumber {
		return $this->unlocked_block_number;
	}
}
