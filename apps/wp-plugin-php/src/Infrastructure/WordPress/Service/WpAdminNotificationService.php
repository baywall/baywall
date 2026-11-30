<?php
declare(strict_types=1);
namespace Baywall\Core\Infrastructure\WordPress\Service;

use Baywall\Core\Application\Logging\AppLogService;
use Baywall\Core\Application\Port\AdminNotificationService;
use Baywall\Core\Application\ValueObject\EmailAddress;

class WpAdminNotificationService implements AdminNotificationService {
	public function __construct( private readonly AppLogService $app_log_service ) {}

	/** @inheritdoc */
	public function notify( string $subject, string $message ): void {
		$admin_email = get_option( 'admin_email', '' );
		try {
			// 空・未設定・非文字列は''に寄せて変換し、不正フォーマットと同じ除外経路に載せる
			$email = EmailAddress::from( is_string( $admin_email ) ? $admin_email : '' );
		} catch ( \InvalidArgumentException $e ) {
			// 除外の発生を目視で発見できるよう、不正アドレスの値（例外メッセージに含む）をログに残してから除外する
			$this->app_log_service->error( '[7721D69B] Excluded an administrator email address: ' . $e->getMessage() );
			return;
		}
		if ( ! wp_mail( $email->value(), $subject, $message ) ) {
			// notify()は例外を送出せずbest-effortで動作する（契約はvoidのまま）
			$this->app_log_service->error( '[1F2C72FC] Failed to send admin notification mail to administrators.' );
		}
	}
}
