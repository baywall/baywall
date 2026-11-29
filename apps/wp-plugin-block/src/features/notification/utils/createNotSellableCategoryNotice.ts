import { createErrorNotice, type Notices } from '../../../shared/lib/notice';

const NOT_SELLABLE_CATEGORY_NOTICE_ID = '2d5b7a91-6c3f-4f27-9d84-1b0e5a3c7d26'; // 適当なID

/**
 * \@wordpress/componentsのNoticeListに渡す販売不可カテゴリ通知を生成します
 *
 * @param isNotSellableCategory 選択中のネットワークカテゴリが販売可能一覧に無い場合はtrue
 * @param t                     useTranslation().t
 */
export const createNotSellableCategoryNotice = (
	isNotSellableCategory: boolean,
	t: (key: string) => string
): Notices[number] | null => {
	if (!isNotSellableCategory) {
		return null;
	}

	return createErrorNotice(NOT_SELLABLE_CATEGORY_NOTICE_ID, t('not_sellable_category_message'));
};
