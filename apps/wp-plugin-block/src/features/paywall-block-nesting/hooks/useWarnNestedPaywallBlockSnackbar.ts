import { useTranslation } from 'react-i18next';
import { useWarnSnackbar } from '../../../shared/lib/wp/useWarnSnackbar';
import { useIsPaywallBlockNested } from './useIsPaywallBlockNested';

/** ペイウォールブロックがコンテナブロック内にある場合に警告スナックバーを表示します */
export const useWarnNestedPaywallBlockSnackbar = (): void => {
	const { t } = useTranslation();

	useWarnSnackbar({
		id: '60fcf74d-7f53-4cc4-b3e0-dee9decc2432', // 通知に使用する一意のID（適当な値）
		message: t('nested_paywall_block_message'),
		isVisible: useIsPaywallBlockNested(),
	});
};
