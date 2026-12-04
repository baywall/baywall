<?php
declare(strict_types=1);
namespace Baywall\Core\Infrastructure\GraphQL\Rule;

use GraphQL\Error\Error;
use GraphQL\Language\AST\FieldNode;
use GraphQL\Language\AST\FragmentSpreadNode;
use GraphQL\Language\AST\InlineFragmentNode;
use GraphQL\Language\AST\Node;
use GraphQL\Language\AST\OperationDefinitionNode;
use GraphQL\Language\AST\SelectionSetNode;
use GraphQL\Validator\QueryValidationContext;
use GraphQL\Validator\Rules\ValidationRule;

/**
 * GraphQLのmutation呼び出し時のフィールド数を制限するルール
 */
class MutationFieldLimitRule extends ValidationRule {
	public function __construct( private readonly int $max_fields ) {}

	public function getVisitor( QueryValidationContext $context ): array {
		return array(
			'OperationDefinition' => function ( Node $node ) use ( $context ) {
				if ( ! $node instanceof OperationDefinitionNode ) {
					return;
				}
				if ( $node->operation !== 'mutation' ) {
					return;
				}

				$executed_fields = $this->countExecutedFields( $context, $node->selectionSet );

				if ( $executed_fields > $this->max_fields ) {
					$context->reportError(
						new Error( "[BBF09EBD] Only one top-level mutation field is allowed per request. max: {$this->max_fields}, actual: {$executed_fields}" )
					);
				}
			},
		);
	}

	/**
	 * 選択セット直下で実行されるフィールド数を、フラグメントを展開して数えます。
	 *
	 * @param array<string, true> $expanding_fragments 展開中のフラグメント名（循環参照による無限再帰の防止）
	 */
	private function countExecutedFields( QueryValidationContext $context, SelectionSetNode $selection_set, array $expanding_fragments = array() ): int {
		$count = 0;
		foreach ( $selection_set->selections as $selection ) {
			// 上限超過が確定したら残りの展開は判定に影響しない。兄弟位置で同じフラグメントを spread する
			// 文書では展開回数が段数に対して指数的に増えるため、ここで打ち切って検証コストを抑える
			if ( $count > $this->max_fields ) {
				return $count;
			}
			if ( $selection instanceof FieldNode ) {
				++$count;
				continue;
			}
			if ( $selection instanceof InlineFragmentNode ) {
				$count += $this->countExecutedFields( $context, $selection->selectionSet, $expanding_fragments );
				continue;
			}
			if ( $selection instanceof FragmentSpreadNode ) {
				$fragment_name = $selection->name->value;
				if ( isset( $expanding_fragments[ $fragment_name ] ) ) {
					continue;
				}
				$fragment = $context->getFragment( $fragment_name );
				if ( null === $fragment ) {
					continue;
				}
				$count += $this->countExecutedFields( $context, $fragment->selectionSet, $expanding_fragments + array( $fragment_name => true ) );
			}
		}
		return $count;
	}
}
