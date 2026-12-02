<?php
declare(strict_types=1);
namespace Baywall\Core\Presentation\Hooks;

use Baywall\Core\Infrastructure\WordPress\Content\HandleNameProvider;
use Baywall\Core\Presentation\Hooks\Service\PhpVarExporter;

/**
 * 投稿編集画面のフック(投稿新規作成画面を含む)
 *
 * スクリプト・スタイル自体はblock.jsonの`editorScript`/`editorStyle`に基づきコアが読み込むため（`BlockRegisterHook`参照）、
 * ここではエディタ用スクリプトへのインラインスクリプトのアタッチのみ行う。
 */
class PostEditHook implements Hook {
	/**
	 * @param \Closure(): HandleNameProvider $handle_name_provider
	 * @param \Closure(): PhpVarExporter     $php_var_exporter
	 */
	public function __construct(
		private readonly \Closure $handle_name_provider,
		private readonly \Closure $php_var_exporter,
	) {}

	public function register(): void {
		add_action( 'enqueue_block_editor_assets', array( $this, 'addActionEnqueueBlockEditorAssets' ) );
	}

	public function addActionEnqueueBlockEditorAssets(): void {
		$handle_name_provider = ( $this->handle_name_provider )();
		$php_var_exporter     = ( $this->php_var_exporter )();

		// インラインスクリプトを追加
		$php_var_exporter->addInlineScript( $handle_name_provider->editorScript() );
	}
}
