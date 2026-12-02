<?php
declare(strict_types=1);

namespace Baywall\Core\Infrastructure\WordPress\Content;

use Baywall\Core\Infrastructure\WordPress\Constant\WpConfig;

class HandleNameProvider {
	/** ペイウォールブロックのエディタ用スクリプト（block.jsonの`editorScript`）のハンドル名を取得します。 */
	public function editorScript(): string {
		return WpConfig::HANDLE_NAME_BLOCK_SCRIPT;
	}

	/** @return non-empty-string */
	public function adminScript(): string {
		return WpConfig::HANDLE_NAME_ADMIN_SCRIPT;
	}

	/** @return non-empty-string */
	public function viewScript(): string {
		return WpConfig::HANDLE_NAME_VIEW_SCRIPT;
	}

	/** @return non-empty-string */
	public function viewHostStyle(): string {
		return WpConfig::HANDLE_NAME_VIEW_HOST_STYLE;
	}

	/** @return non-empty-string */
	public function adminResponsiveOverflowStyle(): string {
		return WpConfig::HANDLE_NAME_ADMIN_RESPONSIVE_OVERFLOW_STYLE;
	}
}
