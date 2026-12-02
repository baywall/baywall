<?php
declare(strict_types=1);
namespace Baywall\Core\Presentation\Hooks;

use Baywall\Core\Infrastructure\WordPress\Constant\WpConfig;

/**
 * ペイウォールブロックのサーバー側登録
 *
 * block.jsonの`editorScript`/`editorStyle`/`style`の読み込み条件の判定はコアに任せる。
 * （`wp_enqueue_registered_block_scripts_and_styles()`がエディタ画面でのみエディタ用スクリプトをenqueueし、
 *   キャンバスiframe用アセット収集(`_wp_get_iframed_editor_assets()`)時はエディタ用スタイルのみをenqueueする）
 */
class BlockRegisterHook implements Hook {
	public function register(): void {
		add_action( 'init', array( $this, 'addActionInit' ) );
	}

	public function addActionInit(): void {
		$block_type = register_block_type_from_metadata( WpConfig::BLOCK_JSON_PATH );

		assert( $block_type instanceof \WP_Block_Type, '[5C9AFB62] Failed to register the paywall block from block.json: ' . WpConfig::BLOCK_JSON_PATH );
	}
}
