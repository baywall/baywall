import { Decimal } from 'decimal.js';
import { DivideByZeroError } from '../error/DivideByZeroError.js';
import { ValueObject } from './base/ValueObject.js';
import { Decimals } from './Decimals.js';

const brand: unique symbol = Symbol('Amount');

/** 数量を表すvalue-object */
export class Amount implements ValueObject<Amount> {
	/** 型区別用のフィールド */
	// @ts-ignore: unused-variable
	private [brand]!: void;

	// 指数表記に変更する桁数
	//
	// uint256 の最大値が78桁なので80桁を指定:
	// https://rareskills.io/post/uint-max-value-solidity
	// type(uint256).max: 115792089237316195423570985008687907853269984665640564039457584007913129639935
	private static readonly TO_EXP_NEG = -81; // 80桁まで指数表記にしない
	private static readonly TO_EXP_POS = 81; // 80桁まで指数表記にしない

	// 値を10進数の文字列で保持
	public readonly value: string;

	private constructor(value: string) {
		Amount.checkAmountValue(value);
		this.value = Amount.format(value);
	}

	public static from(amountValue: string): Amount {
		return new Amount(amountValue);
	}

	/** 小数点以下桁数を取得します */
	public get decimals(): Decimals {
		const decimalPart = this.value.split('.')[1];
		return Decimals.from(decimalPart ? decimalPart.length : 0);
	}

	public add(other: Amount): Amount {
		const D = Amount.unroundedDecimalConstructor(this, other);
		return Amount.from(D.add(this.value, other.value).toString());
	}

	public sub(other: Amount): Amount {
		const D = Amount.unroundedDecimalConstructor(this, other);
		return Amount.from(D.sub(this.value, other.value).toString());
	}

	public mul(other: Amount): Amount {
		const D = Amount.unroundedDecimalConstructor(this, other);
		return Amount.from(D.mul(this.value, other.value).toString());
	}

	/**
	 * 除算します。割り切れない場合は小数点以下 decimals 桁で切り捨てます（PHP の Amount::div（bcdiv）と同じ）。
	 * @param other
	 * @param decimals
	 */
	public div(other: Amount, decimals: Decimals): Amount {
		if (other.isZero()) {
			throw new DivideByZeroError();
		}
		const D = Decimal.clone({
			// decimal.js の precision は有効桁数であり bcdiv の scale とは異なる。
			// 切り捨て位置より上位の桁が中間結果で欠落しないよう、被演算子の桁数から精度を見積もる。
			precision: this.value.length + other.value.length + decimals.value + 2,
			// 既定は四捨五入。切り捨て位置の直前で繰り上がると toDecimalPlaces の切り捨てがずれるため、
			// 中間除算も切り捨てにする。
			rounding: Decimal.ROUND_DOWN,
			toExpNeg: Amount.TO_EXP_NEG,
			toExpPos: Amount.TO_EXP_POS,
		});
		const quotient = D.div(this.value, other.value).toDecimalPlaces(decimals.value, Decimal.ROUND_DOWN);
		return Amount.from(quotient.toString());
	}

	public equals(other: Amount): boolean {
		return this.value === other.value;
	}

	public toString(): string {
		return this.value;
	}

	public isZero(): boolean {
		return this.value === '0';
	}

	public isNegative(): boolean {
		return this.value.startsWith('-');
	}

	/** 整数かどうかを取得します */
	public isInteger(): boolean {
		return !this.value.includes('.');
	}

	/**
	 * 演算結果を丸めない Decimal コンストラクタを生成します。
	 *
	 * decimal.js の precision は有効桁数であり、既定の 20 桁では加算・減算・乗算の結果が丸められて
	 * PHP の Amount（bcadd / bcsub / bcmul は桁落ちしない）と一致しない。真値を保持できる桁数は
	 * 被演算子の桁数から見積もれるため、文字列長（符号・小数点を含む）から precision を決める。
	 * @param a 演算の一方の被演算子。文字列長を precision の見積もりに使う。
	 * @param b 演算のもう一方の被演算子。
	 */
	private static unroundedDecimalConstructor(a: Amount, b: Amount): typeof Decimal {
		return Decimal.clone({
			precision: a.value.length + b.value.length + 2,
			toExpNeg: Amount.TO_EXP_NEG,
			toExpPos: Amount.TO_EXP_POS,
		});
	}

	private static format(amountValue: string): string {
		// 小数点がある場合
		if (amountValue.includes('.')) {
			amountValue = amountValue
				.replace(/0+$/, '') // 末尾の0を削除
				.replace(/\.$/, ''); // 末尾が小数点の場合、小数点を削除
		}
		// 負ゼロはゼロとして扱う（PHP の Amount と文字列表現を揃える）
		if (amountValue === '-0') {
			return '0';
		}
		return amountValue;
	}

	private static checkAmountValue(amountValue: string): void {
		if (!Amount.isAmountValue(amountValue)) {
			throw new Error(`[9664AE79] Invalid amount value: '${amountValue}'`);
		}
	}

	private static isAmountValue(amountValue: string): boolean {
		// 整数または小数点を含む数字の文字列であるかどうかをチェック
		// 例: "123", "-123", "123.45", "-123.45"
		return /^-?(?:0|[1-9]\d*)(\.\d+)?$/.test(amountValue);
	}
}
