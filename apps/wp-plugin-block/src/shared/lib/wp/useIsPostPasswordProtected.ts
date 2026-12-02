/**
 * 編集中の投稿にパスワード保護が設定されているかどうかを返します。
 */
export const useIsPostPasswordProtected = (): boolean => {
	return window.wp.data.useSelect((select) => {
		const password = select('core/editor').getEditedPostAttribute('password');
		return typeof password === 'string' && password.length > 0;
	}, []);
};
