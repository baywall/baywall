import { useIsSelectedNetworkCategoryNotSellable } from '../../../selling-network-category';
import { NotSellableCategoryNotificationProps } from './NotSellableCategoryNotification';

export const useNotSellableCategoryNotificationProps = (): NotSellableCategoryNotificationProps => {
	return {
		isNotSellableCategory: useIsSelectedNetworkCategoryNotSellable(),
	};
};
