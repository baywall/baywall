<?php
declare(strict_types=1);
namespace Baywall\Core\Infrastructure\GraphQL\Rule;

use GraphQL\Language\AST\FieldNode;
use GraphQL\Language\AST\FragmentSpreadNode;
use GraphQL\Language\AST\InlineFragmentNode;
use GraphQL\Language\AST\Node;
use GraphQL\Language\AST\OperationDefinitionNode;
use GraphQL\Language\AST\SelectionSetNode;
use GraphQL\Validator\QueryValidationContext;
use GraphQL\Validator\Rules\QueryDepth;

/**
 * GraphQLクエリの深度を制限するルール
 *
 * 上流のQueryDepthは、兄弟位置で同じフラグメントをspreadする文書でフラグメント定義をパスごとに再展開するため、
 * 展開回数が段数に対して指数的に増える。ここでは操作定義の深度計算だけを、フラグメント単位でメモ化した
 * 相対深度の計算に置き換えて展開回数を文書サイズに対して線形にする。操作定義以外のノードは上流に委譲する。
 */
class QueryDepthLimitRule extends QueryDepth {
	/**
	 * @var array<string, array{depth: int|null, cycle: bool}> フラグメント本体の相対深度（nullは子持ちフィールドを含まない）と、その計算中に循環を検出したか
	 */
	private array $fragment_relative_depths = array();

	/** @var array<string, true> 展開中のフラグメント名（循環検出用） */
	private array $expanding_fragments = array();

	public function getVisitor( QueryValidationContext $context ): array {
		// ルールインスタンスはリクエストごとに生成されるが、文書単位で状態を持つため初期化する
		$this->fragment_relative_depths = array();
		$this->expanding_fragments      = array();
		return parent::getVisitor( $context );
	}

	protected function fieldDepth( Node $node, int $depth = 0, int $maxDepth = 0 ): int {
		if ( ! $node instanceof OperationDefinitionNode ) {
			return parent::fieldDepth( $node, $depth, $maxDepth );
		}
		$relative_depth = $this->selectionSetRelativeDepth( $node->selectionSet );
		$reported_depth = $relative_depth['depth'] ?? $maxDepth;

		// 上流は展開中のフラグメントの再訪を上限超過として扱う。報告値は文書の真の最大深度のまま保ち、
		// 再訪を検出した文書だけは必ず上限超過にする
		return $relative_depth['cycle'] ? max( $reported_depth, $this->maxQueryDepth + 1 ) : $reported_depth;
	}

	/** @return array{depth: int|null, cycle: bool} 子持ちフィールドの相対深度の最大（子持ちフィールドを含まない場合はnull）と、循環を検出したか */
	private function selectionSetRelativeDepth( SelectionSetNode $selection_set ): array {
		$depth = null;
		$cycle = false;
		foreach ( $selection_set->selections as $selection ) {
			$selection_relative_depth = $this->selectionRelativeDepth( $selection );
			$cycle                    = $cycle || $selection_relative_depth['cycle'];
			if ( null !== $selection_relative_depth['depth'] && ( null === $depth || $selection_relative_depth['depth'] > $depth ) ) {
				$depth = $selection_relative_depth['depth'];
			}
		}
		return array(
			'depth' => $depth,
			'cycle' => $cycle,
		);
	}

	/** @return array{depth: int|null, cycle: bool} 選択1件の相対深度（子持ちフィールドを含まない場合はnull）と、循環を検出したか */
	private function selectionRelativeDepth( Node $node ): array {
		if ( $node instanceof FieldNode ) {
			if ( null === $node->selectionSet ) {
				return array(
					'depth' => null,
					'cycle' => false,
				);
			}
			$child_relative_depth = $this->selectionSetRelativeDepth( $node->selectionSet );
			return array(
				'depth' => null === $child_relative_depth['depth'] ? 0 : $child_relative_depth['depth'] + 1,
				'cycle' => $child_relative_depth['cycle'],
			);
		}
		if ( $node instanceof InlineFragmentNode ) {
			return $this->selectionSetRelativeDepth( $node->selectionSet );
		}
		if ( $node instanceof FragmentSpreadNode ) {
			return $this->fragmentSpreadRelativeDepth( $node );
		}
		return array(
			'depth' => null,
			'cycle' => false,
		);
	}

	/** @return array{depth: int|null, cycle: bool} */
	private function fragmentSpreadRelativeDepth( FragmentSpreadNode $node ): array {
		$fragment = $this->getFragment( $node );
		if ( null === $fragment ) {
			// 未知のフラグメント名はKnownFragmentNamesが報告する
			return array(
				'depth' => null,
				'cycle' => false,
			);
		}
		$fragment_name = $fragment->name->value;

		if ( isset( $this->expanding_fragments[ $fragment_name ] ) ) {
			return array(
				'depth' => null,
				'cycle' => true,
			);
		}

		// キャッシュした計算で循環を検出していた場合も、別の展開位置で再訪の検出を落とさないよう
		// 循環の判定結果をキャッシュと一緒に返す
		if ( isset( $this->fragment_relative_depths[ $fragment_name ] ) ) {
			return $this->fragment_relative_depths[ $fragment_name ];
		}

		$this->expanding_fragments[ $fragment_name ] = true;
		$relative_depth                              = $this->selectionSetRelativeDepth( $fragment->selectionSet );
		unset( $this->expanding_fragments[ $fragment_name ] );

		$this->fragment_relative_depths[ $fragment_name ] = $relative_depth;

		return $relative_depth;
	}
}
