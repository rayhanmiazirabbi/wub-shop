<?php
/**
 * Storefront script trim tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Performance;

use PHPUnit\Framework\TestCase;
use WubShop\Performance\StorefrontScripts;

final class StorefrontScriptsTest extends TestCase {

	/**
	 * Dependency map shaped like WooCommerce's: the checkout block reaches the
	 * cart store through a chain, cart extras only through wp-data.
	 *
	 * @var array<string, array<int, string>>
	 */
	private const DEPS = array(
		'wc-checkout-block-frontend'  => array( 'wc-blocks-checkout' ),
		'wc-blocks-checkout'          => array( 'wc-blocks-data-store', 'wp-data' ),
		'wc-blocks-data-store'        => array( 'wp-data', 'wc-settings' ),
		StorefrontScripts::CART_EXTRAS => array( 'wp-data' ),
		'wp-data'                     => array( 'wp-element' ),
		'wp-element'                  => array( 'react' ),
	);

	public function test_finds_store_through_dependency_chain(): void {
		$queue = array( StorefrontScripts::CART_EXTRAS, 'wc-checkout-block-frontend' );

		$this->assertTrue( StorefrontScripts::queue_loads( $queue, self::DEPS, StorefrontScripts::CART_STORE ) );
	}

	public function test_cart_extras_alone_does_not_load_store(): void {
		$queue = array( StorefrontScripts::CART_EXTRAS, 'wub-engine-instant-search' );

		$this->assertFalse( StorefrontScripts::queue_loads( $queue, self::DEPS, StorefrontScripts::CART_STORE ) );
	}

	public function test_handles_cycles_and_unknown_handles(): void {
		$deps = array(
			'a' => array( 'b' ),
			'b' => array( 'a', 'missing' ),
		);

		$this->assertFalse( StorefrontScripts::queue_loads( array( 'a' ), $deps, 'z' ) );
		$this->assertTrue( StorefrontScripts::queue_loads( array( 'a' ), $deps, 'missing' ) );
	}
}
