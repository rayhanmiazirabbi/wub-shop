<?php
/**
 * Checkout extras option parsing tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\WooCommerce;

use PHPUnit\Framework\TestCase;
use WubShop\Core\Options;
use WubShop\WooCommerce\CheckoutExtras;

final class CheckoutExtrasTest extends TestCase {

	public function test_parse_ids_keeps_order_and_drops_duplicates(): void {
		$this->assertSame( array( 12, 48, 103 ), CheckoutExtras::parse_ids( '12, 48,103 48 12' ) );
	}

	public function test_parse_ids_ignores_non_positive_values(): void {
		$this->assertSame( array( 7 ), CheckoutExtras::parse_ids( ' 0, -3, 7, ,, 08x ' ) );
		$this->assertSame( array(), CheckoutExtras::parse_ids( '' ) );
	}

	public function test_product_list_option_rejects_anything_but_ids(): void {
		$result = Options::sanitize(
			array(
				'checkout' => array(
					'cross_sell_products' => '12, <script>',
					'cross_sell_category' => 'skin-care',
				),
			)
		);
		$this->assertSame( '', $result['checkout']['cross_sell_products'] );
		$this->assertSame( 'skin-care', $result['checkout']['cross_sell_category'] );
	}

	public function test_category_option_rejects_markup(): void {
		$result = Options::sanitize( array( 'checkout' => array( 'cross_sell_category' => '<b>x</b>' ) ) );
		$this->assertSame( '', $result['checkout']['cross_sell_category'] );
	}
}
