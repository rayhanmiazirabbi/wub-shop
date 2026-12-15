<?php
/**
 * Price format tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\WooCommerce;

use PHPUnit\Framework\TestCase;
use WubShop\WooCommerce\PriceFormat;
use WubShop\WooCommerce\Savings;

final class PriceFormatTest extends TestCase {

	public function test_symbol_loses_stray_no_break_spaces(): void {
		$this->assertSame( '&#2547;', PriceFormat::clean_symbol( '&#2547;&nbsp;' ) );
		$this->assertSame( "\u{09F3}", PriceFormat::clean_symbol( "\u{09F3}\u{00A0}" ) );
		$this->assertSame( '$', PriceFormat::clean_symbol( '$' ) );
	}

	public function test_zero_decimals_are_dropped_but_real_ones_stay(): void {
		$this->assertSame( '1,100', PriceFormat::trim_zero_decimals( '1,100.00' ) );
		$this->assertSame( '1,100.50', PriceFormat::trim_zero_decimals( '1,100.50' ) );
		$this->assertSame( '1.100', PriceFormat::trim_zero_decimals( '1.100,00', ',' ) );
		$this->assertSame( '100.05', PriceFormat::trim_zero_decimals( '100.05' ) );
	}

	public function test_saving_amount_is_the_real_difference(): void {
		$this->assertSame( 150.0, Savings::amount( 1250, 1100 ) );
		$this->assertNull( Savings::amount( 100, 100 ) );
		$this->assertNull( Savings::amount( 100, 120 ) );
		$this->assertNull( Savings::amount( '', 10 ) );
	}
}
