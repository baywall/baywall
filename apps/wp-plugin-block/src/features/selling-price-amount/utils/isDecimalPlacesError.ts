import { Amount, Decimals } from '@baywall/lib-value-object';

/**
 * 入力された金額の小数点以下が最大桁数を超えてエラーの状態になっているかどうかを取得します。
 * @param inputAmount
 * @param maxDecimals
 */
export const isDecimalPlacesError = (
	inputAmount: Amount | null | undefined,
	maxDecimals: Decimals | null | undefined
) => {
	if (!inputAmount || !maxDecimals) {
		// 値が取得できない場合はエラーの状態でないという判定にする
		return false;
	}

	try {
		return inputAmount.decimals.compare(maxDecimals) > 0;
	} catch (error) {
		// Decimals の上限（255）を超える小数部は桁数として生成できないため、最大桁数超過として扱う
		if (error instanceof Error && error.message.startsWith('[50850339]')) {
			return true;
		}
		// 上限以外の例外は桁数超過と誤判定しないよう再スローする
		throw error;
	}
};
