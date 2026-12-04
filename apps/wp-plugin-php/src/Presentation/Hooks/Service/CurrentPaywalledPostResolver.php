<?php
declare(strict_types=1);
namespace Baywall\Core\Presentation\Hooks\Service;

use Baywall\Core\Domain\Entity\Post;
use Baywall\Core\Domain\Repository\PostRepository;
use Baywall\Core\Domain\ValueObject\PostId;

/**
 * 現在のリクエストでペイウォールウィジェットが描画される対象の投稿を解決するクラス。
 *
 * viewスクリプトの出力条件と、ウィジェット対象投稿の解決に使用する。
 * `the_content`側では描画中の投稿との一致を`ContentLoadHook`で確認する。
 */
class CurrentPaywalledPostResolver {
	public function __construct( private readonly PostRepository $post_repository ) {}

	/**
	 * ウィジェット対象の投稿を返します。
	 * リクエストのメイン投稿を返し、副次ループの`$GLOBALS['post']`には依存しない。
	 * 投稿・固定ページ以外、または有料記事でない場合は`null`を返します。
	 * フィードや副次ループでもメイン投稿が有料なら非`null`を返すため、
	 * 実際にウィジェットを追加するかは呼び出し側で判定します。
	 */
	public function resolve(): ?Post {
		if ( ! is_single() && ! is_page() ) {
			return null;    // 投稿、固定ページ以外は対象外
		}

		// 対象投稿はメインクエリから決める。$GLOBALS['post']は副次ループで切り替わるため参照しない。
		$main_post_id = get_queried_object_id();
		if ( 0 === $main_post_id ) {
			return null;    // メイン投稿が取得できない場合は対象外
		}

		// 有料記事の情報がある場合のみ対象
		$post = $this->post_repository->get( PostId::from( $main_post_id ) );
		if ( $post->paidContent() !== null ) {
			return $post;
		}
		return null;
	}
}
