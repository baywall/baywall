<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Database\TableGateway;

use Baywall\Core\Application\Port\Clock;
use Baywall\Core\Domain\Entity\RefreshToken;
use Baywall\Core\Domain\ValueObject\UnixTimestamp;
use Baywall\Core\Infrastructure\WordPress\Database\MyWpdb;
use Baywall\Core\Infrastructure\WordPress\Database\TableNameProvider;
use Baywall\Core\Infrastructure\WordPress\Database\Record\RefreshTokenTableRecord;
use Baywall\Core\Infrastructure\WordPress\ValueObject\WpRefreshTokenHashString;

/**
 * 認証用のリフレッシュトークンの情報を記録するテーブル
 */
class RefreshTokenTable {

	private readonly MyWpdb $wpdb;
	private readonly string $table_name;

	public function __construct( MyWpdb $wpdb, TableNameProvider $table_name_provider, private readonly Clock $clock ) {
		$this->wpdb       = $wpdb;
		$this->table_name = $table_name_provider->refreshToken();
	}

	public function get( WpRefreshTokenHashString $wp_refresh_token_hash ): ?RefreshTokenTableRecord {
		$sql = $this->wpdb->named_prepare(
			<<<SQL
				SELECT `refresh_token_hash`, `wallet_address`, `expires_at`, `revoked_at`
				FROM `{$this->table_name}`
				WHERE `refresh_token_hash` = :refresh_token_hash
				LIMIT 1
			SQL,
			array( ':refresh_token_hash' => $wp_refresh_token_hash->value() )
		);

		$record = $this->wpdb->get_row( $sql );

		return $record instanceof \stdClass ? new RefreshTokenTableRecord( $record ) : null;
	}

	public function add( RefreshToken $refresh_token ): void {
		if ( $refresh_token->revokedAt() !== null ) {
			// 新規追加時、無効化日時はnull
			throw new \InvalidArgumentException( '[991AECA4] When adding a new refresh token, revoked_at must be null.' );
		}

		$now = $this->clock->now()->value();

		$result = $this->wpdb->insert(
			$this->table_name,
			array(
				'refresh_token_hash' => WpRefreshTokenHashString::from( $refresh_token->token() )->value(),
				'wallet_address'     => $refresh_token->walletAddress()->value(),
				'expires_at'         => $refresh_token->expiresAt()->value(),
				'revoked_at'         => null, // 追加時はrevoked_atはNULLで登録
				'created_at'         => $now,
				'updated_at'         => $now,
			),
			array( '%s', '%s', '%d', '%d', '%d', '%d' )
		);

		if ( $result !== 1 ) {
			throw new \RuntimeException( '[2005DFF8] Failed to insert refresh token record.' );
		}
	}

	/**
	 * まだ無効化されていない場合のみリフレッシュトークンを無効化します
	 *
	 * 呼び出し前に `RefreshToken::revoke()` で無効化日時を設定しておくこと。
	 *
	 * @return bool 無効化した場合は true。既に無効化済み・対象が存在しない場合は false
	 */
	public function revokeIfActive( RefreshToken $refresh_token ): bool {
		if ( $refresh_token->revokedAt() === null ) {
			throw new \InvalidArgumentException( '[AB54EACD] When revoking a refresh token, revoked_at must not be null.' );
		}

		$result = $this->wpdb->update(
			$this->table_name,
			array(
				// ※ `expires_at`は更新しないこと
				'revoked_at' => $refresh_token->revokedAt()->value(),
				'updated_at' => $this->clock->now()->value(),
			),
			array(
				'refresh_token_hash' => WpRefreshTokenHashString::from( $refresh_token->token() )->value(),
				// `$wpdb->update()` は null を `IS NULL` に変換するため、この条件が compare-and-set になる
				'revoked_at'         => null,
			),
			array( '%d', '%d' ),
			array( '%s' )
		);

		return $result === 1;
	}

	/**
	 * 指定した日時よりも前に作成されたリフレッシュトークンのレコードを削除します
	 * ※ ただし、削除の対象となるのは「期限切れ」または「無効化された」レコードに限定
	 */
	public function deleteByCreatedAt( UnixTimestamp $target_time ): void {
		$current_time = $this->clock->now();

		$this->wpdb->query(
			$this->wpdb->named_prepare(
				<<<SQL
					DELETE FROM `{$this->table_name}`
					WHERE `created_at` < :target_time
					AND ( `expires_at` < :current_time OR `revoked_at` IS NOT NULL )
				SQL,
				array(
					':target_time'  => $target_time->value(),
					':current_time' => $current_time->value(),
				)
			)
		);
	}
}
