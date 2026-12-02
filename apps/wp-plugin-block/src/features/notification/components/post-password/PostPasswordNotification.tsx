import { useMemo } from 'react';
import { NoticeList } from '@wordpress/components';
import { useTranslation } from 'react-i18next';
import { createPostPasswordNotice } from '../../utils/createPostPasswordNotice';
import { type Notices } from '../../../../shared/lib/notice';

export type PostPasswordNotificationProps = Omit<React.ComponentProps<typeof NoticeList>, 'notices'> & {
	/** 編集中の投稿にパスワード保護が設定されている場合はtrue */
	isPasswordProtected: boolean;
};

/**
 * パスワード保護中の投稿では公開・更新できないことを通知する
 * @param props
 */
export const PostPasswordNotification = (props: PostPasswordNotificationProps) => {
	const { isPasswordProtected, ...rest } = props;
	const { t } = useTranslation();

	const notice: Notices[number] | null = useMemo(() => {
		return createPostPasswordNotice(isPasswordProtected, t);
	}, [isPasswordProtected, t]);

	return notice ? <NoticeList {...rest} notices={[notice]} /> : null;
};
