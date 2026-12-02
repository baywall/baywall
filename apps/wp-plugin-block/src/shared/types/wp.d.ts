// WordPressが実行時に提供するグローバル wp オブジェクトの型宣言
// ※ module scopeで参照するパッケージは `@wordpress/*` から import し、
//   `index.asset.php` の依存に自動で反映させるため、ここには関数スコープ内で参照するもののみ宣言する
declare interface Window {
	wp: {
		data: {
			dispatch: (storeNameOrDescriptor: string) => Record<string, (...args: any[]) => any>;
			useSelect: <T>(
				mapSelect: (select: (storeNameOrDescriptor: string) => Record<string, (...args: any[]) => any>) => T,
				deps?: readonly unknown[]
			) => T;
		};
		blockEditor: {
			useBlockProps: ((...args: any[]) => Record<string, unknown>) & {
				save: (props?: Record<string, unknown>) => Record<string, unknown>;
			};
		};
	};
}
