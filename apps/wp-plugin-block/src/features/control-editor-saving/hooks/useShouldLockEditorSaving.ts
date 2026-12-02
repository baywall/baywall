import { useMemo } from 'react';
import { useBlockEditProps } from '../../../shared/lib/block-editor/block-edit-props/useBlockEditProps';
import { useIsPostPasswordProtected } from '../../../shared/lib/wp/useIsPostPasswordProtected';
import { useIsPaywallBlockNested } from '../../paywall-block-nesting';
import { useIsDecimalsError } from '../../selling-price-amount';
import { useIsSelectedNetworkCategoryNotSellable } from '../../selling-network-category';

/**
 * 保存処理をロックする必要があるかどうかを返します。
 */
export const useShouldLockEditorSaving = (): boolean => {
	const { attributes } = useBlockEditProps();
	// ブロックの属性にnullが含まれている場合、ロック(保存できないように)する
	const attributesLock = useMemo(() => Object.values(attributes).some((value) => value === null), [attributes]);

	/** 入力された金額の小数点以下桁数でエラーが発生しているかどうかを取得 */
	const isDecimalsError = useIsDecimalsError();

	/** 選択中のネットワークカテゴリが販売可能な一覧に無いかどうかを取得 */
	const isNotSellableCategory = useIsSelectedNetworkCategoryNotSellable();

	/** ペイウォールブロックがコンテナブロック内にある場合は保存をロックする */
	const isNested = useIsPaywallBlockNested();

	/** 編集中の投稿にパスワード保護が設定されているかどうかを取得 */
	const isPasswordProtected = useIsPostPasswordProtected();

	return attributesLock || isDecimalsError || isNotSellableCategory || isNested || isPasswordProtected;
};
