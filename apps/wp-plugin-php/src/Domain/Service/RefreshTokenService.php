<?php
declare(strict_types=1);

namespace Baywall\Core\Domain\Service;

use Baywall\Core\Constant\Config;
use Baywall\Core\Domain\Entity\RefreshToken;
use Baywall\Core\Domain\Exception\AuthenticationFailedException;
use Baywall\Core\Domain\Repository\RefreshTokenRepository;
use Baywall\Core\Domain\ValueObject\Address;
use Baywall\Core\Domain\ValueObject\RefreshTokenString;
use Baywall\Core\Domain\ValueObject\UnixTimestamp;

abstract class RefreshTokenService {
	/** リフレッシュトークン文字列を生成します */
	abstract protected function generateRefreshTokenString(): RefreshTokenString;

	/** リフレッシュトークンの有効期限を取得します */
	abstract protected function getExpiresAt(): UnixTimestamp;

	protected function __construct( private readonly RefreshTokenRepository $refresh_token_repository ) {}

	/**
	 * リフレッシュトークンを発行します
	 */
	public function issue( Address $wallet_address ): RefreshToken {
		$new_refresh_token = RefreshToken::create(
			$this->generateRefreshTokenString(),
			$wallet_address,
			$this->getExpiresAt(),
			null // リフレッシュトークン生成時、`revoked_at`はnullに設定
		);

		$this->refresh_token_repository->add( $new_refresh_token );

		return $new_refresh_token;
	}

	/**
	 * トークンローテーションを実行します
	 *
	 * トランザクション内で呼び出すこと。
	 * （古いリフレッシュトークンの無効化と新リフレッシュトークンの追加をアトミックに行うため）
	 *
	 * @param RefreshToken  $refresh_token 取得済みのリフレッシュトークン
	 * @param UnixTimestamp $now           判定の基準とする現在時刻
	 */
	public function rotation( RefreshToken $refresh_token, UnixTimestamp $now ): RefreshToken {

		// 以下の場合は例外をスロー
		// - 無効化されたリフレッシュトークン
		// - 期限切れのリフレッシュトークン
		if ( $refresh_token->isRevoked() || $refresh_token->isExpired( $now ) ) {
			throw new AuthenticationFailedException( '[6E4E2DAB] Invalid refresh token.' );
		}

		// 古いリフレッシュトークンを無効化
		$refresh_token->revoke( $now );
		if ( ! $this->refresh_token_repository->revokeIfActive( $refresh_token ) ) {
			// 無効化に失敗（すでに無効化済み／対象が存在しない）した場合
			throw new AuthenticationFailedException( '[DF68A2BE] Failed to revoke the refresh token because it was already revoked.' );
		}

		// 新しいリフレッシュトークンを生成して保存
		$new_refresh_token = RefreshToken::create(
			$this->generateRefreshTokenString(),
			$refresh_token->walletAddress(), // ウォレットアドレスは元のリフレッシュトークンと同じ
			$this->getExpiresAt(),
			null // リフレッシュトークン生成時、`revoked_at`はnullに設定
		);
		$this->refresh_token_repository->add( $new_refresh_token );

		return $new_refresh_token;
	}

	/**
	 * リフレッシュトークンを無効化します。
	 *
	 * refresh token が存在しない、または既に revoke 済みの場合でも例外を投げません。
	 *
	 * @param RefreshTokenString $refresh_token_string 無効化するリフレッシュトークン文字列
	 * @param UnixTimestamp      $now                  判定の基準とする現在時刻
	 */
	public function revoke( RefreshTokenString $refresh_token_string, UnixTimestamp $now ): void {
		$refresh_token = $this->refresh_token_repository->get( $refresh_token_string );

		// 存在しない、または既に revoke 済みの場合は何もしない（冪等）
		if ( $refresh_token === null || $refresh_token->isRevoked() ) {
			return;
		}

		$refresh_token->revoke( $now );
		$this->refresh_token_repository->revokeIfActive( $refresh_token );
	}

	/** 古いリフレッシュトークンデータを削除します */
	public function purgeOldRepositoryData( UnixTimestamp $now ): void {
		$expiration_threshold = $now->addSeconds( -Config::REFRESH_TOKEN_DATA_EXPIRATION );
		$this->refresh_token_repository->deleteByCreatedAt( $expiration_threshold );
	}
}
