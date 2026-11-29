import i18next from 'i18next';
import type { InitOptions } from 'i18next';
import { initReactI18next } from 'react-i18next';
import LanguageDetector from 'i18next-browser-languagedetector';
import type { DetectorOptions } from 'i18next-browser-languagedetector';

/*
 * WordPressの `__` を使う方法は、翻訳ファイル出力時にエラーが発生していたりしたため断念。i18nextを使う方針としている。
 *
 * - ブロックのファイルは小さいので翻訳ファイルをすべてバンドルする
 */

import en from '../../../i18n/translation.en.json';
import ja from '../../../i18n/translation.ja.json';

const resources = {
	en: { translation: en },
	ja: { translation: ja },
};

// 単体テストから検証するため、シングルトンの初期化と切り出して export する
export const languageDetectorOptions: DetectorOptions = {
	order: ['querystring', 'htmlTag', 'navigator'],
	// 言語切替 UI がなく、同一オリジンの残存キャッシュの影響を受けるべきでないため、
	// cookie / Web Storage は検出順（order）から外して読み取りもせず、caches でも保存しない
	caches: [],
};

export const languageResolutionOptions: Pick<InitOptions, 'fallbackLng' | 'supportedLngs' | 'load'> = {
	fallbackLng: 'en',
	supportedLngs: ['en', 'ja'],
	load: 'languageOnly',
};

const languageDetector = new LanguageDetector(null, languageDetectorOptions);

i18next
	.use(languageDetector)
	.use(initReactI18next)
	.init({
		...languageResolutionOptions,
		// lng: ⇒ `LanguageDetector`を使用しているため`lng`は指定しない
		resources,
		// React が行うエスケープ前提のため、二重エスケープはしない
		interpolation: {
			escapeValue: false,
		},
		// 空文字列を有効な翻訳として許可するかどうか(true: 許可する, false: 許可しない)
		returnEmptyString: false,
	});

export default i18next;
