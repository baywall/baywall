<?php
declare(strict_types=1);

namespace Baywall\Core\Presentation\Hooks;

use Baywall\Core\Application\UseCase\SavePostContent;
use Baywall\Core\Domain\Entity\Post;
use Baywall\Core\Domain\Entity\WidgetAttributes;
use Baywall\Core\Domain\Repository\PostRepository;
use Baywall\Core\Domain\ValueObject\Content;
use Baywall\Core\Domain\ValueObject\PostId;
use Baywall\Core\Infrastructure\WordPress\Content\BlockNameProvider;
use Baywall\Core\Infrastructure\WordPress\Content\GutenbergService;

/**
 * 投稿保存時のフック
 *
 * @internal
 */
class ContentSaveHook {

	/**
	 * 保存指示。保存直前のフィルタで導出し、保存対象が一致する`save_post`で消費されたら初期化される
	 */
	private ?PendingSave $pending_save = null;
	/**
	 * 消費済みの保存指示。ネストされるリジョン行へ有料部分をコピーする際に投稿IDで参照する
	 *
	 * @var array<int, PendingSave>
	 */
	private array $consumed_saves = array();

	public function __construct(
		private readonly GutenbergService $gutenberg_service,
		private readonly BlockNameProvider $block_name_provider,
		private readonly PostRepository $post_repository,
		private readonly SavePostContent $save_post_content
	) {}

	public function register(): void {
		// `wp_insert_post_data`は保存直前のhook。投稿IDが付与されていない可能性あり。
		// `save_post`は`wp_insert_post_data`で保持した投稿内容から有料記事の情報をテーブルに保存する。
		add_filter( 'wp_insert_post_data', array( $this, 'wpInsertPostDataFilter' ), 10, 2 );
		add_action( 'save_post', array( $this, 'savePostAction' ), 10, 2 );
	}

	/**
	 * 投稿の保存前のフック
	 *
	 * `wp_insert_post_data`はスラッシュ済みデータの入出力を前提とする契約。
	 *
	 * @param array<string, mixed> $data スラッシュ済みの投稿データ
	 * @param array<string, mixed> $postarr サニタイズ済み(スラッシュ済み)の投稿データ
	 * @return array<string, mixed> スラッシュ済みの投稿データ
	 */
	public function wpInsertPostDataFilter( array $data, array $postarr ): array {
		$post_type = (string) ( $postarr['post_type'] ?? '' );

		// リジョンでない投稿の導出入口では ID 未確定の残存指示を破棄する。
		// ダミーブロック分岐の no-op は導出を伴わないため、残存指示の寿命はこの入口で決まる。
		if ( 'revision' !== $post_type && null !== $this->pending_save && null === $this->pending_save->postId() ) {
			$this->pending_save = null;
		}

		$action       = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : '';
		$revision_arg = isset( $_GET['revision'] ) ? sanitize_text_field( wp_unslash( $_GET['revision'] ) ) : '';

		$is_revision_restoring = 'post' === $post_type
			&& 'restore' === $action
			&& is_numeric( $revision_arg )
			&& $this->isValidRestoreSource( absint( $revision_arg ), $postarr );

		$post_content = Content::from( wp_unslash( $data['post_content'] ?? '' ) );   // 加工前の投稿内容
		$blocks       = $this->gutenberg_service->parseBlocks( $post_content );

		$paywall_block_index       = $this->gutenberg_service->findBlockIndex( $blocks, $this->block_name_provider->get() );
		$dummy_paywall_block_index = $this->gutenberg_service->findBlockIndex( $blocks, $this->block_name_provider->getDummyPaywallBlockName() );

		// 通常のブロックとダミーブロックが共存することは運用上発生しないため、検出時は例外をスローする。
		if ( $dummy_paywall_block_index !== -1 && $paywall_block_index !== -1 ) {
			$post_id = absint( $postarr['ID'] ?? 0 );
			throw new \LogicException( "[5441FA18] Dummy paywall block and paywall block must not coexist in the same post. post ID: {$post_id}" );
		}

		// すでにダミーに置き換えられている時
		if ( $dummy_paywall_block_index !== -1 ) {
			// この投稿は導出を伴わない no-op。保存指示は置換せず、ネストされるリジョンの save_post が
			// 親の保存指示を参照できるよう維持する。
			if ( $is_revision_restoring ) {
				// リビジョンからの復元の時は復元元リビジョンから保存指示を導出する。
				// 指示を組み立ててから代入し、導出に失敗した時に半端な状態を残さない。
				$this->pending_save = $this->deriveRestoreSave( $postarr, absint( $revision_arg ) );
			}
			return $data;
		}

		if ( $paywall_block_index !== -1 ) {
			// ペイウォールブロックが存在する場合は有料部分・販売設定を分離して保存指示を設定
			$split              = $this->gutenberg_service->splitPaywallBlocks( $blocks, $paywall_block_index );
			$this->pending_save = PendingSave::fromPostArr( $postarr, $split->paidContent(), $split->widgetAttributes() );

			// コアはこのフィルタの直後に`wp_unslash()`してから保存するため、再シリアライズした
			// 本文(`\d+`等のバックスラッシュを含み得る)は`wp_slash()`で包んで返す。
			$replacement_content  = $this->gutenberg_service->serializeBlocks( $split->replacementBlocks() )->value();
			$data['post_content'] = wp_slash( $replacement_content );
			return $data;
		}

		// ペイウォールブロックが存在しない場合は有料部分のデータを削除する保存指示を設定
		$this->pending_save = PendingSave::fromPostArr( $postarr, null, null );
		return $data;
	}

	/**
	 * 復元元リビジョンから保存指示を導出する。
	 *
	 * @param array<string, mixed> $postarr
	 */
	private function deriveRestoreSave( array $postarr, int $revision_id ): PendingSave {
		$revision_post         = $this->post_repository->get( PostId::from( $revision_id ) );
		$revision_paid_content = $revision_post->paidContent();
		if ( null === $revision_paid_content ) {
			// 復元元リビジョンに有料部分が無いのは想定外のデータ状態
			throw new \LogicException( "[CB4E2910] Paid content is null for revision ID: {$revision_post->id()}" );
		}

		// 有料部分は復元元の保存文字列をそのまま保持し、販売設定は復元元のselling系フィールドから直接導出する
		return PendingSave::fromPostArr( $postarr, $revision_paid_content, $this->widgetAttributesOf( $revision_post ) );
	}

	/**
	 * 復元元リビジョンが保存対象投稿のリビジョンであり、実行ユーザーが保存対象を編集できることを確認します。
	 * `$_GET`の`action`/`revision`はリクエストで偽装できるため、復元元と保存対象の対応をここで検証します。
	 *
	 * @param array<string, mixed> $postarr
	 */
	private function isValidRestoreSource( int $revision_id, array $postarr ): bool {
		$target_post_id = absint( $postarr['ID'] ?? 0 );
		if ( 0 === $target_post_id ) {
			return false;
		}
		$revision_post = get_post( $revision_id );
		if ( null === $revision_post || 'revision' !== $revision_post->post_type ) {
			return false;
		}
		if ( (int) $revision_post->post_parent !== $target_post_id ) {
			return false;
		}
		return current_user_can( 'edit_post', $revision_post->post_parent );
	}

	/**
	 * 投稿の保存後のフック。
	 *
	 * 保存指示は保存対象が一致する`save_post`でのみ消費し、消費後は例外時も含めて初期化する。
	 */
	public function savePostAction( int $post_id_value, \WP_Post $post ): void {
		$pending_save = $this->pending_save;

		if ( null !== $pending_save && $pending_save->matchesSavePost( $post_id_value, $post->post_type, $post->post_parent ) ) {
			try {
				$this->save_post_content->handle( $post_id_value, $pending_save->paidContent(), $pending_save->widgetAttributes() );
			} finally {
				// 例外時も保存指示を初期化し、後続の save_post へ再消費されないようにする
				$this->pending_save = null;
			}
			// ネストされるリジョン行へ同一の有料部分をコピーするため、消費済みの指示を投稿IDで保持する
			$this->consumed_saves[ $post_id_value ] = $pending_save;
			return;
		}

		if ( 'revision' === $post->post_type ) {
			$this->copyPaidContentToRevisionRow( $post_id_value, $post->post_parent );
			return;
		}

		// 導出の無い save_post（`wp_publish_post` 相当）で保存指示が一致しない場合は何もしない
	}

	/**
	 * ネストされるリジョン行へ親の有料部分・販売設定をコピーする。
	 * コピー元は、消費済みの保存指示、未消費の保存指示（親ID一致・消費しない）、親の現行有料部分の順に決定する。
	 */
	private function copyPaidContentToRevisionRow( int $revision_id, int $parent_id ): void {
		if ( $parent_id <= 0 ) {
			return;
		}

		$consumed_save = $this->consumed_saves[ $parent_id ] ?? null;
		if ( null !== $consumed_save ) {
			$paid_content      = $consumed_save->paidContent();
			$widget_attributes = $consumed_save->widgetAttributes();
		} elseif ( null !== $this->pending_save && $this->pending_save->postId() === $parent_id ) {
			// フック構成によりリジョンの save_post が親より先に来る場合の互換。保存指示は消費しない。
			// ID 未確定の指示は照合条件を満たさないため対象にしない。
			$paid_content      = $this->pending_save->paidContent();
			$widget_attributes = $this->pending_save->widgetAttributes();
		} else {
			$parent            = $this->post_repository->get( PostId::from( $parent_id ) );
			$paid_content      = $parent->paidContent();
			$widget_attributes = null === $paid_content ? null : $this->widgetAttributesOf( $parent );
		}

		// 親に有料部分が無い場合は行を作らず削除もしない
		if ( null === $paid_content || null === $widget_attributes ) {
			return;
		}
		$this->save_post_content->handle( $revision_id, $paid_content, $widget_attributes );
	}

	/** 投稿の selling 系フィールドから販売設定を導出する */
	private function widgetAttributesOf( Post $post ): WidgetAttributes {
		return WidgetAttributes::from(
			$post->sellingNetworkCategoryId(),
			$post->sellingAmount(),
			$post->sellingSymbol(),
		);
	}
}
