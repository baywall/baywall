import { useBlockEditProps } from '../../../shared/lib/block-editor/block-edit-props/useBlockEditProps';

/** ブロックエディタの`core/block-editor`ストアから親ブロック一覧だけを取り出すための最小の型 */
type BlockEditorSelect = { getBlockParents: (clientId: string) => string[] };

/** ペイウォールブロックがコンテナブロック内に配置されている場合にtrueを返します */
export const useIsPaywallBlockNested = (): boolean => {
	const { clientId } = useBlockEditProps();
	return window.wp.data.useSelect(
		(select) => (select('core/block-editor') as BlockEditorSelect).getBlockParents(clientId).length > 0,
		[clientId]
	);
};
