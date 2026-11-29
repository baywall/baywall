import { BlockNumber, BlockNumberProps } from './BlockNumber';

const NON_NEGATIVE_NUMERIC_INPUT_PATTERN = /^[0-9]*\.?[0-9]*$/;

export interface NonNegativeNumberProps extends BlockNumberProps {}

export const NonNegativeNumber = (props: NonNegativeNumberProps) => {
	return (
		<BlockNumber
			{...props}
			pattern={NON_NEGATIVE_NUMERIC_INPUT_PATTERN.source}
			onKeyDownCapture={useOnKeyDownCapture(props.onKeyDownCapture)}
		/>
	);
};

const useOnKeyDownCapture = (
	onKeyDownCapture: NonNegativeNumberProps['onKeyDownCapture']
): NonNegativeNumberProps['onKeyDownCapture'] => {
	return (e) => {
		// 単独のマイナス入力を防止(修飾キー付きはショートカット、変換中は「ー」等の変換文字のため通す)
		// ※ その他のキーはBlockNumberのuseOnKeyDownCaptureで制御
		if (e.key === '-' && !e.ctrlKey && !e.metaKey && !e.nativeEvent.isComposing) {
			e.preventDefault(); // 入力をキャンセル
		} else {
			onKeyDownCapture?.(e);
		}
	};
};
