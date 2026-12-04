import { ValueObject } from './base/ValueObject.js';

const brand: unique symbol = Symbol('Decimals');

/** 小数点以下桁数を表すvalue-object */
export class Decimals implements ValueObject<Decimals> {
	/** 型区別用のフィールド */
	// @ts-ignore: unused-variable
	private [brand]!: void;

	// ERC-20 / AggregatorV3 の decimals() は uint8 を返すため 255 が技術的上限（PHP 実装の Decimals::MAX_VALUE と揃える）
	private static readonly MAX_VALUE = 255;

	public readonly value: number;

	private constructor(value: number) {
		Decimals.checkDecimalsValue(value);
		this.value = value;
	}

	public static from(decimalsValue: number): Decimals {
		return new Decimals(decimalsValue);
	}

	public toString(): string {
		return `${this.value}`;
	}

	public equals(other: Decimals): boolean {
		return this.value === other.value;
	}

	public compare(other: Decimals): number {
		if (this.value < other.value) {
			return -1;
		} else if (this.value > other.value) {
			return 1;
		} else {
			return 0;
		}
	}

	private static checkDecimalsValue(decimalsValue: number): void {
		if (!Number.isInteger(decimalsValue) || decimalsValue < 0) {
			throw new Error(
				`[844AB833] Decimals must be a non negative integer. ${decimalsValue} (${typeof decimalsValue})`
			);
		}
		if (decimalsValue > Decimals.MAX_VALUE) {
			throw new Error(`[50850339] Decimals must be no greater than ${Decimals.MAX_VALUE}. ${decimalsValue}`);
		}
	}
}
