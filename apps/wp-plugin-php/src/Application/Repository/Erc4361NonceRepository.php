<?php
declare(strict_types=1);

namespace Baywall\Core\Application\Repository;

use Baywall\Core\Application\ValueObject\Erc4361Nonce;
use Baywall\Core\Application\ValueObject\Erc4361NonceString;
use Baywall\Core\Domain\ValueObject\Address;
use Baywall\Core\Domain\ValueObject\UnixTimestamp;

/**
 * ERC-4361で使用するNonceを永続化するリポジトリ
 */
interface Erc4361NonceRepository {
	/** 指定したアドレスのNonceを取得します */
	public function get( Address $address ): ?Erc4361Nonce;

	/** 指定したアドレスに対してNonceを保存します */
	public function save( Address $address, Erc4361Nonce $nonce ): void;

	/** 指定したアドレスとNonceが一致する行を削除します。削除できた場合のみtrueを返します */
	public function delete( Address $address, Erc4361NonceString $nonce ): bool;

	/** 指定した日時よりも前に発行されたNonceを削除します */
	public function deleteExpired( UnixTimestamp $target_time ): void;
}
