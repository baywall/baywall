/**
 * 投稿の保存機能を制御するクラス
 *
 * lockを行うことによって得られる効果(WordPress 7.1.5で実測):
 *   - 公開済みの投稿の更新ができなくなる
 *   - 未公開の投稿の公開ができなくなる
 *   - ヘッダーの「下書き保存」ボタンも無効になる
 *
 * lockを行っても得られない効果:
 *   - 自動保存は別のロック(postAutosavingLock)で管理されているため継続する
 *
 * ※ WordPress 6.6.9 ではcoreがlockを参照しないため、下書き保存ボタンは無効にならない
 *   （公開ボタンは公開パネル内の確定ボタンで無効になり、公開はできない）
 */
export class PostSavingController {
	/**
	 * 投稿の保存をロックします
	 * @param lockName
	 */
	public lock(lockName: string) {
		window.wp.data.dispatch('core/editor').lockPostSaving(lockName);
	}

	/**
	 * 投稿の保存のロックを解除します
	 * @param lockName
	 */
	public unlock(lockName: string) {
		window.wp.data.dispatch('core/editor').unlockPostSaving(lockName);
	}
}
