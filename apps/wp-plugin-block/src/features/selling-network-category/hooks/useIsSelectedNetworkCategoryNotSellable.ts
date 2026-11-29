import { useSellableNetworkCategories } from '../../../shared/api/block-init/useSellableNetworkCategories';
import { useSelectedNetworkCategoryIdState } from './useSelectedNetworkCategoryIdState';

/**
 * 選択中のネットワークカテゴリが販売可能なネットワークカテゴリ一覧に存在しない場合はtrueを返します。
 * ロード中(一覧が未取得)や未選択の場合はfalseです。
 */
export const useIsSelectedNetworkCategoryNotSellable = (): boolean => {
	const sellableNetworkCategories = useSellableNetworkCategories();
	const [selectedNetworkCategoryId] = useSelectedNetworkCategoryIdState();

	if (
		sellableNetworkCategories === undefined ||
		selectedNetworkCategoryId === null ||
		selectedNetworkCategoryId === undefined
	) {
		return false;
	}

	return !sellableNetworkCategories.find((category) => category.id.equals(selectedNetworkCategoryId));
};
