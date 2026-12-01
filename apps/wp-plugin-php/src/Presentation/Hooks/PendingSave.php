<?php
declare(strict_types=1);

namespace Baywall\Core\Presentation\Hooks;

use Baywall\Core\Domain\Entity\WidgetAttributes;
use Baywall\Core\Domain\ValueObject\PaidContent;

/**
 * 保存指示。
 *
 * `wp_insert_post_data` で導出され `save_post` で消費される、保存対象の識別情報と有料部分・販売設定の不変オブジェクト。
 * 有料部分と販売設定が揃って null のものは削除指示（`SavePostContent::handle` の契約に対応）。
 *
 * @internal
 */
final readonly class PendingSave {
	private function __construct(
		private ?int $post_id,
		private string $post_type,
		private int $post_parent,
		private ?PaidContent $paid_content,
		private ?WidgetAttributes $widget_attributes
	) {
		assert( ( null === $paid_content ) === ( null === $widget_attributes ), '[2882DFF8] paid_content and widget_attributes must be both null or both non-null.' );
	}

	/**
	 * 導出元の `$postarr` から保存指示を組み立てる。
	 * 新規作成など ID 未確定の場合は `post_type` / `post_parent` を保存対象の識別に使う。
	 *
	 * @param array<string, mixed> $postarr
	 */
	public static function fromPostArr( array $postarr, ?PaidContent $paid_content, ?WidgetAttributes $widget_attributes ): self {
		$post_id = absint( $postarr['ID'] ?? 0 );
		return new self(
			$post_id > 0 ? $post_id : null,
			(string) ( $postarr['post_type'] ?? '' ),
			absint( $postarr['post_parent'] ?? 0 ),
			$paid_content,
			$widget_attributes
		);
	}

	/** 保存対象の投稿ID。新規作成など ID 未確定の場合は null */
	public function postId(): ?int {
		return $this->post_id;
	}

	public function paidContent(): ?PaidContent {
		return $this->paid_content;
	}

	public function widgetAttributes(): ?WidgetAttributes {
		return $this->widget_attributes;
	}

	/**
	 * `save_post` の対象がこの指示の保存対象と一致するとき真を返す。
	 * ID 確定済みは投稿IDで、ID 未確定は導出時の `post_type` / `post_parent` で照合する。
	 */
	public function matchesSavePost( int $post_id, string $post_type, int $post_parent ): bool {
		if ( null !== $this->post_id ) {
			return $this->post_id === $post_id;
		}
		return $this->post_type === $post_type && $this->post_parent === $post_parent;
	}
}
