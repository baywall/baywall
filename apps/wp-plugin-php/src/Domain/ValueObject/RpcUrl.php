<?php
declare(strict_types=1);

namespace Baywall\Core\Domain\ValueObject;

/**
 * RPC URLを表すValueObjectクラス
 */
final readonly class RpcUrl extends Url {
	private function __construct( string $rpd_url ) {
		parent::__construct( $rpd_url );
		if ( ! $this->isSchemeAllowed() ) {
			$scheme = parse_url( $this->value(), PHP_URL_SCHEME );
			// RPC URLはAPIキー等を含みうるため、文面にはスキームのみを含める
			throw new \InvalidArgumentException( "[CBA1CF7B] RPC URL scheme is not allowed. scheme: {$scheme}" );
		}
	}

	public static function from( string $rpd_url ): self {
		return new self( $rpd_url );
	}

	public static function fromNullable( ?string $rpd_url ): ?self {
		if ( $rpd_url === null ) {
			return null;
		}
		return new self( $rpd_url );
	}

	/**
	 * RPC URLのスキーム・ホストが許容されるかどうか。
	 *
	 * 支払確認と自動更新はRPC応答をそのまま信頼するため、経路上で改ざんされうる
	 * 公開ホスト宛のhttpを排除する。httpsは全ホストで許可し、httpはlocalhost / 127.0.0.1 /
	 * .testホストのみ許可する（IPレンジ・IPv6の判定は持たない）。
	 *
	 * 拒否はコンストラクタ（from() / fromNullable()）で行われるため、
	 * 生成された値オブジェクトは必ず許可条件を満たす。
	 */
	private function isSchemeAllowed(): bool {
		$url_value = $this->value();
		$scheme    = parse_url( $url_value, PHP_URL_SCHEME );
		if ( 'https' === $scheme ) {
			return true;
		}
		if ( 'http' !== $scheme ) {
			return false;
		}

		$host = parse_url( $url_value, PHP_URL_HOST );
		if ( ! is_string( $host ) || '' === $host ) {
			return false;
		}
		$host = strtolower( $host );
		return 'localhost' === $host || '127.0.0.1' === $host || str_ends_with( $host, '.test' );
	}
}
