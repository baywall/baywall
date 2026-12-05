<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\Logging;

use Baywall\Core\Constant\Config;

/** ログメッセージをログ列の上限バイト数に収める */
class LogMessageTruncator {
	public const TRUNCATED_MARKER = '[truncated]';

	/**
	 * ログメッセージを Config::LOG_MESSAGE_MAX_BYTES バイト以内に収める。
	 *
	 * 保存先の列はバイト数で上限が決まるため、文字数単位の mb_substr() ではなく
	 * mb_strcut() を使う。上限は Config::LOG_MESSAGE_MAX_BYTES とし、上限内なら入力をそのまま返す。
	 */
	public function truncate( string $message ): string {
		if ( strlen( $message ) <= Config::LOG_MESSAGE_MAX_BYTES ) {
			return $message;
		}

		$keep_bytes = max( 0, Config::LOG_MESSAGE_MAX_BYTES - strlen( self::TRUNCATED_MARKER ) );
		return mb_strcut( $message, 0, $keep_bytes, 'UTF-8' ) . self::TRUNCATED_MARKER;
	}
}
