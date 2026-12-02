/**
 * Registers a new block provided a unique name and an object defining its behavior.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-registration/
 */

/**
 * Lets webpack process CSS, SASS or SCSS files referenced in JavaScript files.
 * All files containing `style` keyword are bundled together. The code used
 * gets applied both to the front of your site and to the editor.
 *
 * @see https://www.npmjs.com/package/@wordpress/scripts#using-css
 */
import './style.scss';

import { registerBlockType } from '@wordpress/blocks';

/**
 * Internal dependencies
 */
import Edit from './app/edit';
import save from './app/save';
import metadata from './block.json';
import { getBlockIcon } from './shared/lib/icon';

import './app/i18n/i18n'; // i18n初期化処理を実行

/**
 * Every block starts by registering a new block type definition.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-registration/
 */
registerBlockType(metadata.name, {
	...(metadata as any),
	icon: getBlockIcon(),
	attributes: {
		// ※ デフォルト値を設定する場合は、`apps/wp-plugin-php/src/Infrastructure/WordPress/Mapper/WidgetAttributesMapper.php`の設定も確認すること。
		sellingNetworkCategoryId: {
			type: 'number',
			// nullを指定するとシンタックスエラーになるため強制的に型を指定。
			default: null as unknown as number,
		},
		sellingAmount: {
			type: 'string',
			default: null as unknown as string,
		},
		sellingSymbol: {
			type: 'string',
			default: null as unknown as string,
		},
	},
	/**
	 * @see ./edit.js
	 */
	edit: Edit,
	/**
	 * @see ./save.js
	 */
	save,
});
