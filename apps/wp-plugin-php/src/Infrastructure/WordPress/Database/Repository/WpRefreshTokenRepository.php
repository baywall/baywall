<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Database\Repository;

use Baywall\Core\Domain\Entity\RefreshToken;
use Baywall\Core\Domain\Exception\AuthenticationFailedException;
use Baywall\Core\Domain\Repository\RefreshTokenRepository;
use Baywall\Core\Domain\ValueObject\Address;
use Baywall\Core\Domain\ValueObject\RefreshTokenString;
use Baywall\Core\Domain\ValueObject\UnixTimestamp;
use Baywall\Core\Infrastructure\WordPress\Database\TableGateway\RefreshTokenTable;
use Baywall\Core\Infrastructure\WordPress\ValueObject\WpRefreshTokenHashString;

class WpRefreshTokenRepository implements RefreshTokenRepository {
	public function __construct( private readonly RefreshTokenTable $refresh_token_table ) {}

	/**
	 * リフレッシュトークン情報を保存（追加）します。
	 */
	public function add( RefreshToken $refresh_token ): void {
		$this->refresh_token_table->add( $refresh_token );
	}

	/**
	 * リフレッシュトークンの文字列から、リフレッシュトークン情報を取得します。
	 *
	 * @throws AuthenticationFailedException トークン文字列の形式が不正な場合
	 */
	public function get( RefreshTokenString $refresh_token_string ): ?RefreshToken {
		$refresh_token_hash_string = $this->toHashString( $refresh_token_string );

		$record = $this->refresh_token_table->get( $refresh_token_hash_string );
		if ( $record === null ) {
			return null;
		}
		assert( hash_equals( $record->refreshTokenHashValue(), $refresh_token_hash_string->value() ), '[43E7665D]' );

		return RefreshToken::create(
			$refresh_token_string,
			Address::from( $record->walletAddressValue() ),
			UnixTimestamp::from( $record->expiresAtValue() ),
			$record->revokedAtValue() !== null ? UnixTimestamp::from( $record->revokedAtValue() ) : null
		);
	}

	/**
	 * まだ無効化されていない場合のみリフレッシュトークン情報を無効化します。
	 *
	 * @throws AuthenticationFailedException トークン文字列の形式が不正な場合
	 */
	public function revokeIfActive( RefreshToken $refresh_token ): bool {
		// 形式不正は get() と同じく認証失敗へ正規化する（無効化日時未設定のガードより先に評価する）
		$this->toHashString( $refresh_token->token() );

		return $this->refresh_token_table->revokeIfActive( $refresh_token );
	}

	/** @throws AuthenticationFailedException */
	private function toHashString( RefreshTokenString $refresh_token_string ): WpRefreshTokenHashString {
		try {
			return WpRefreshTokenHashString::from( $refresh_token_string );
		} catch ( \InvalidArgumentException $e ) {
			// 不正なトークンの場合は認証失敗として例外をスロー
			throw new AuthenticationFailedException( $e->getMessage(), 0, $e );
		}
	}

	/** @inheritdoc */
	public function deleteByCreatedAt( UnixTimestamp $target_time ): void {
		$this->refresh_token_table->deleteByCreatedAt( $target_time );
	}
}
