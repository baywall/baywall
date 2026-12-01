<?php
declare(strict_types=1);

namespace Baywall\Core\Domain\Service;

use Baywall\Core\Domain\Entity\Chain;
use Baywall\Core\Domain\Entity\Post;
use Baywall\Core\Domain\Entity\Token;
use Baywall\Core\Domain\Specification\ChainsSpecification;
use Baywall\Core\Domain\Specification\TokensSpecification;

/**
 * 投稿の支払いにトークンを使用できるかを判定します。
 */
class PayableTokenService {
	public function __construct( private readonly PriceExchangeService $price_exchange_service ) {}

	/** 指定投稿・指定チェーンで指定トークンが支払いに使用できるかどうかを取得します */
	public function isPayable( Post $post, Chain $chain, Token $token ): bool {
		$selling_network_category_id = $post->sellingNetworkCategoryId();
		if ( $selling_network_category_id === null ) {
			return false;
		}

		$chain_satisfied = ( new ChainsSpecification( network_category_id: $selling_network_category_id, is_connectable: true ) )
			->isSatisfiedBy( $chain );
		if ( ! $chain_satisfied ) {
			return false;
		}

		$token_satisfied = ( new TokensSpecification( chain_id: $chain->id(), is_payable: true ) )
			->isSatisfiedBy( $token );
		if ( ! $token_satisfied ) {
			return false;
		}

		$selling_price = $post->sellingPrice();
		if ( $selling_price === null ) {
			return false;
		}

		return $this->price_exchange_service->exchangeable( $selling_price, $token->symbol() );
	}
}
