<?php
declare(strict_types=1);

namespace Baywall\Core\Presentation\Hooks\Service;

use Baywall\Core\Application\Logging\AppLogService;
use Baywall\Core\Infrastructure\WordPress\Auth\WpNonceService;
use Baywall\Core\Infrastructure\WordPress\Service\WpExceptionConverter;

/**
 * REST エンドポイントの権限判定ガード
 *
 * nonce / Origin 検査（WpNonceService）を実行し、成功時は true、例外時は debug ログ後に WP_Error を返す。
 */
class RestPermissionGuard {
	public function __construct(
		private readonly AppLogService $app_log_service,
		private readonly WpNonceService $nonce_service,
		private readonly WpExceptionConverter $exception_converter,
	) {}

	/**
	 * REST エンドポイントの実行可否を判定します。
	 *
	 * @return true|\WP_Error
	 */
	public function permissionCallback( \WP_REST_Request $request ): true|\WP_Error {
		try {
			$this->nonce_service->checkRequestHeader( $request );
			return true;
		} catch ( \Throwable $e ) {
			$this->app_log_service->debug( $e );
			return $this->exception_converter->toWpError( $e );
		}
	}
}
