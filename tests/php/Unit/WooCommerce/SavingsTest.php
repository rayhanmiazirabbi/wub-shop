<?php
/**
 * Savings maths tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\WooCommerce;

use PHPUnit\Framework\TestCase;
use WubShop\WooCommerce\Savings;

final class SavingsTest extends TestCase {

	public function test_percent_rounds_down_so_it_never_overstates(): void {
		$this->assertSame( 10, Savings::percent( 10000, 9000 ) );
		$this->assertSame( 33, Savings::percent( '29.99', '19.99' ) );
		$this->assertSame( 49, Savings::percent( 100, 50.01 ) );
		$this->assertSame( 30, Savings::percent( 0.3, 0.21 ) );
	}

	public function test_no_figure_without_a_real_saving(): void {
		$this->assertNull( Savings::percent( 100, 100 ) );
		$this->assertNull( Savings::percent( 100, 120 ) );
		$this->assertNull( Savings::percent( 100, 99.5 ) );
		$this->assertNull( Savings::percent( 0, 0 ) );
		$this->assertNull( Savings::percent( 100, -5 ) );
		$this->assertNull( Savings::percent( '', '10' ) );
		$this->assertNull( Savings::percent( null, 10 ) );
	}

	public function test_max_percent_uses_matching_variations_only(): void {
		$regular = array(
			11 => '100',
			12 => '50',
			13 => '80',
		);
		$sale    = array(
			11 => '90',
			12 => '25',
			14 => '1',
		);
		$this->assertSame( 50, Savings::max_percent( $regular, $sale ) );
		$this->assertNull( Savings::max_percent( array( 1 => '10' ), array( 1 => '10' ) ) );
		$this->assertNull( Savings::max_percent( array(), array() ) );
	}

	public function test_store_api_rows(): void {
		$row = array(
			'on_sale' => true,
			'prices'  => array(
				'regular_price' => '10000',
				'sale_price'    => '9000',
				'price_range'   => null,
			),
		);
		$this->assertSame( 10, Savings::from_store_api( $row ) );

		$this->assertNull( Savings::from_store_api( array( 'on_sale' => false ) + $row ) );

		$range                          = $row;
		$range['prices']['price_range'] = array(
			'min_amount' => '5100',
			'max_amount' => '8000',
		);
		$this->assertNull( Savings::from_store_api( $range ) );
		$this->assertNull( Savings::from_store_api( array() ) );
	}

	public function test_js_mirror_uses_the_same_rounding(): void {
		$js = (string) file_get_contents( __DIR__ . '/../../../../src/js/product-tabs.mjs' );
		$this->assertStringContainsString( 'Math.floor( ( ( regular - sale ) / regular ) * 100 + 1e-9 )', $js );
		$this->assertStringContainsString( 'percent >= 1 ? percent : null', $js );
	}

	public function test_sale_format_parts(): void {
		$this->assertNull( Savings::parts( 20, 'off' ) );
		$this->assertSame( array( 'amount' => true, 'percent' => 20 ), Savings::parts( 20, 'both' ) );
		$this->assertSame( array( 'amount' => true, 'percent' => null ), Savings::parts( null, 'both' ) );
		$this->assertSame( array( 'amount' => true, 'percent' => null ), Savings::parts( 20, 'amount' ) );
		$this->assertSame( array( 'amount' => false, 'percent' => 20 ), Savings::parts( 20, 'percent' ) );
		// Under 1% there is no honest percent to show.
		$this->assertNull( Savings::parts( null, 'percent' ) );
	}
}
