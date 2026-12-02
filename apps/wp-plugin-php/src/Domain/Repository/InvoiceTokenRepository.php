<?php
declare(strict_types=1);

namespace Baywall\Core\Domain\Repository;

use Baywall\Core\Domain\Entity\InvoiceToken;
use Baywall\Core\Domain\ValueObject\InvoiceTokenString;
use Baywall\Core\Domain\ValueObject\UnixTimestamp;

interface InvoiceTokenRepository {
	/** 指定した請求書トークン文字列に合致する請求書トークン情報を取得します。 */
	public function get( InvoiceTokenString $invoice_token_string ): ?InvoiceToken;

	/** 請求書トークン情報を追加します。 */
	public function add( InvoiceToken $invoice_token ): void;

	/**
	 * 有効な請求書トークンのみを無効化し、無効化できた場合にtrueを返します。
	 *
	 * 引数には呼び出し前に `InvoiceToken::revoke()` を実行したエンティティを渡してください。
	 * `false` は「他のリクエストが先に無効化した」ことのみを意味します（既に無効化済み・行が消えた場合を含む）。
	 */
	public function revokeIfActive( InvoiceToken $invoice_token ): bool;

	/** 指定した日時よりも前に作成された請求書トークンを削除します */
	public function deleteByCreatedAt( UnixTimestamp $target_time ): void;
}
