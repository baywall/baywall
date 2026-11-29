import { useMemo } from 'react';
import type { NoticeList as NoticeListType } from '@wordpress/components';
import { useTranslation } from 'react-i18next';
import { createNotSellableCategoryNotice } from '../../utils/createNotSellableCategoryNotice';
import { type Notices } from '../../../../shared/lib/notice';

const NoticeList = window.wp.components.NoticeList as typeof NoticeListType;

export type NotSellableCategoryNotificationProps = Omit<React.ComponentProps<typeof NoticeListType>, 'notices'> & {
	/** 選択中のネットワークカテゴリが販売可能一覧に無い場合はtrue */
	isNotSellableCategory: boolean;
};

/**
 * 販売可能でないネットワークカテゴリが選択されている場合に表示するエラー
 * @param props
 */
export const NotSellableCategoryNotification = (props: NotSellableCategoryNotificationProps) => {
	const { isNotSellableCategory, ...rest } = props;
	const { t } = useTranslation();

	const notice: Notices[number] | null = useMemo(() => {
		return createNotSellableCategoryNotice(isNotSellableCategory, t);
	}, [isNotSellableCategory, t]);

	return notice ? <NoticeList {...rest} notices={[notice]} /> : null;
};
