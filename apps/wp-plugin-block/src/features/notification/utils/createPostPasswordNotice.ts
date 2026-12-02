import { createErrorNotice, type Notices } from '../../../shared/lib/notice';

const POST_PASSWORD_NOTICE_ID = '1f29e782-...';

/**
 * \@wordpress/componentsのNoticeListに渡すパスワード保護エラー通知を生成します
 *
 * @param isPasswordProtected 編集中の投稿にパスワード保護が設定されている場合はtrue
 * @param t                   useTranslation().t
 */
export const createPostPasswordNotice = (
	isPasswordProtected: boolean,
	t: (key: string) => string
): Notices[number] | null => {
	if (!isPasswordProtected) {
		return null;
	}

	return createErrorNotice(POST_PASSWORD_NOTICE_ID, t('post_password_protected_message'));
};
