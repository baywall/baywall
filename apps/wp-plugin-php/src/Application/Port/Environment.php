<?php
declare(strict_types=1);

namespace Baywall\Core\Application\Port;

/**
 * 実行環境の判定を提供するポート。
 *
 * 判定基準の実態（開発モード・テストモードの判定）は `WpEnvironment` を参照。
 */
interface Environment {
	/** 本番環境（開発モード・テストモードでない）かどうか */
	public function isProduction(): bool;

	/** 開発モードかどうか */
	public function isDevelopment(): bool;
}
