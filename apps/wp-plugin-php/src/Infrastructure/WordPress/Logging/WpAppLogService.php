<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Logging;

use Baywall\Core\Application\Logging\AppLogService;
use Baywall\Core\Application\Logging\AppLogLevelRepository;
use Baywall\Core\Application\Logging\ErrorLogWriter;
use Baywall\Core\Application\Logging\ValueObject\LogLevel;
use Baywall\Core\Constant\Config;
use Baywall\Core\Infrastructure\Logging\ErrorLogFormatter;
use Baywall\Core\Infrastructure\WordPress\Database\TableGateway\LogTable;

class WpAppLogService implements AppLogService {
	private const TRUNCATED_MARKER = '[truncated]';

	public function __construct(
		private readonly LogTable $log_table,
		private readonly ErrorLogFormatter $error_log_formatter,
		private readonly AppLogLevelRepository $app_log_level_repository,
		private readonly ErrorLogWriter $error_log_writer
	) {}

	private function log( LogLevel $level, string|\Throwable $message_or_exception ): void {
		try {
			// 現在設定されているログレベルで出力する場合に限り、ログを出力する
			$current_log_level = $this->app_log_level_repository->get();
			if ( ! $current_log_level->allows( $level ) ) {
				return;
			}

			$message = $message_or_exception instanceof \Throwable ? $message_or_exception->getMessage() : $message_or_exception;
			$message = $this->truncateMessage( $message );

			try {
				$this->log_table->insert( $level, $message );
			} catch ( \Throwable $e ) {
				$wrapped = new \RuntimeException( '[863ABB44] Failed to save log to database: ' . $message, 0, $e );
				$this->error_log_writer->write( $this->error_log_formatter->toErrorLogText( $level, $wrapped ) );
			}
		} catch ( \Throwable $e ) {
			// ログの無限ループに陥らないようにerror_logで出力するだけ
			try {
				$this->error_log_writer->write( $this->truncateMessage( (string) $message_or_exception ) );
				$this->error_log_writer->write( (string) $e );
			} catch ( \Throwable $e2 ) {
				// Do nothing
			}
		}
	}

	/**
	 * ログメッセージをバイト数で切り詰める。
	 *
	 * - 上限（Config::LOG_MESSAGE_MAX_BYTES）以内ならそのまま返す。
	 * - 超えた場合は末尾に TRUNCATED_MARKER を付けて、最大バイト数に収まるように切り詰める。
	 */
	private function truncateMessage( string $message ): string {
		if ( strlen( $message ) <= Config::LOG_MESSAGE_MAX_BYTES ) {
			return $message;
		}

		// mb_substr() は文字数単位なので、ここではバイト数計算のために mb_strcut() を使用。
		$keep_bytes = max( 0, Config::LOG_MESSAGE_MAX_BYTES - strlen( self::TRUNCATED_MARKER ) );
		return mb_strcut( $message, 0, $keep_bytes, 'UTF-8' ) . self::TRUNCATED_MARKER;
	}

	public function debug( string|\Throwable $message_or_exception ): void {
		$this->log( LogLevel::debug(), $message_or_exception );
	}

	public function info( string|\Throwable $message_or_exception ): void {
		$this->log( LogLevel::info(), $message_or_exception );
	}

	public function warn( string|\Throwable $message_or_exception ): void {
		$this->log( LogLevel::warn(), $message_or_exception );
	}

	public function error( string|\Throwable $message_or_exception ): void {
		$this->log( LogLevel::error(), $message_or_exception );
	}
}
