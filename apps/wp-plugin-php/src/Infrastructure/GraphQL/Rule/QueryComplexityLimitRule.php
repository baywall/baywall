<?php
declare(strict_types=1);
namespace Baywall\Core\Infrastructure\GraphQL\Rule;

use GraphQL\Language\AST\FragmentSpreadNode;
use GraphQL\Language\AST\SelectionNode;
use GraphQL\Validator\QueryValidationContext;
use GraphQL\Validator\Rules\QueryComplexity;

/**
 * GraphQLクエリの複雑度を制限するルール
 *
 * 上流のQueryComplexityは、兄弟位置で同じフラグメントをspreadする文書でフラグメント定義をパスごとに再展開するため、
 * 展開回数が段数に対して指数的に増える。ここではフラグメントspreadの複雑度をフラグメント単位でメモ化して
 * 展開回数を文書サイズに対して線形にする。他のノードは上流に委譲する。
 */
class QueryComplexityLimitRule extends QueryComplexity {
	/** @var array<string, int> フラグメント本体の複雑度 */
	private array $fragment_complexities = array();

	/** @var array<string, true> 展開中のフラグメント名（循環参照による無限再帰の防止） */
	private array $expanding_fragments = array();

	public function getVisitor( QueryValidationContext $context ): array {
		// ルールインスタンスはリクエストごとに生成されるが、文書単位で状態を持つため初期化する
		$this->fragment_complexities = array();
		$this->expanding_fragments   = array();
		return parent::getVisitor( $context );
	}

	protected function nodeComplexity( SelectionNode $node ): int {
		if ( ! $node instanceof FragmentSpreadNode ) {
			return parent::nodeComplexity( $node );
		}
		$fragment = $this->getFragment( $node );
		if ( null === $fragment ) {
			return 0;
		}
		$fragment_name = $fragment->name->value;
		if ( isset( $this->expanding_fragments[ $fragment_name ] ) ) {
			// NoFragmentCyclesが先にエラーを報告し、Documentのleaveで複雑度の計算は打ち切られる。
			// ここはルール単独で評価された場合の無限再帰を防ぐための保険
			return 0;
		}
		if ( isset( $this->fragment_complexities[ $fragment_name ] ) ) {
			return $this->fragment_complexities[ $fragment_name ];
		}
		$this->expanding_fragments[ $fragment_name ] = true;
		$complexity                                  = $this->fieldComplexity( $fragment->selectionSet );
		unset( $this->expanding_fragments[ $fragment_name ] );
		$this->fragment_complexities[ $fragment_name ] = $complexity;
		return $complexity;
	}
}
