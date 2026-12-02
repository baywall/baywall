<?php
declare(strict_types=1);

namespace Baywall\Core\Domain\Repository;

use Baywall\Core\Domain\Entity\RefreshToken;
use Baywall\Core\Domain\ValueObject\RefreshTokenString;
use Baywall\Core\Domain\ValueObject\UnixTimestamp;

interface RefreshTokenRepository {
	/** 指定したリフレッシュトークン文字列からリフレッシュトークンの情報を取得します */
	public function get( RefreshTokenString $refresh_token_string ): ?RefreshToken;

	/** リフレッシュトークン情報を追加します。 */
	public function add( RefreshToken $refresh_token ): void;

	/**
	 * まだ無効化されていない場合のみリフレッシュトークン情報を無効化します。
	 *
	 * 呼び出し前に `RefreshToken::revoke()` で無効化日時を設定しておくこと。
	 * `revokedAt()` が null の場合は `InvalidArgumentException` がスローされます。
	 *
	 * @return bool 無効化に成功した場合は true、既に無効化済み・対象が存在しなかった場合は false。
	 */
	public function revokeIfActive( RefreshToken $refresh_token ): bool;

	/** 指定した日時よりも前に作成されたリフレッシュトークンを削除します */
	public function deleteByCreatedAt( UnixTimestamp $target_time ): void;
}
