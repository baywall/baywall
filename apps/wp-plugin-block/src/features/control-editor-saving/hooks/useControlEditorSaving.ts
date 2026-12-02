import { useEffect } from 'react';
import { PostSavingController } from '../../../shared/lib/wp/PostSavingController';
import { useShouldLockEditorSaving } from './useShouldLockEditorSaving';

/**
 * 投稿編集画面の保存処理の有効/無効を制御します
 *
 * ※ 明示的な下書き保存も無効になります（WP 6.6.9 では下書き保存ボタンは無効化されません。自動保存は継続します）。@see PostSavingController
 * ※ 公開済み投稿の自動保存は制御していません。（履歴が増えるだけで特に影響はないと判断）
 */
export const useControlEditorSaving = () => {
	const shouldLock = useShouldLockEditorSaving();

	useEffect(() => {
		const lockName = '38f6569d-91bb-424d-8e94-4f7e35c64edd'; // 適当なロック名
		const postSavingController = new PostSavingController();
		if (shouldLock) {
			postSavingController.lock(lockName);
		} else {
			postSavingController.unlock(lockName);
		}
		return () => {
			// クリーンアップ時にロックを解除
			postSavingController.unlock(lockName);
		};
	}, [shouldLock]);
};
