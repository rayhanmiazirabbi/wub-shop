<?php
/**
 * Product card option tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\WooCommerce;

use PHPUnit\Framework\TestCase;
use WubShop\WooCommerce\CardDisplay;

final class CardDisplayTest extends TestCase {

	private const NOW = 1_800_000_000;
	private const DAY = 86400;

	public function test_zero_days_disables_the_badge(): void {
		$this->assertFalse( CardDisplay::is_new( self::NOW - 60, self::NOW, 0 ) );
	}

	public function test_inside_and_outside_the_window(): void {
		$this->assertTrue( CardDisplay::is_new( self::NOW - 6 * self::DAY, self::NOW, 7 ) );
		$this->assertFalse( CardDisplay::is_new( self::NOW - 7 * self::DAY, self::NOW, 7 ) );
		$this->assertFalse( CardDisplay::is_new( self::NOW - 30 * self::DAY, self::NOW, 7 ) );
	}

	public function test_unknown_or_future_dates_are_not_new(): void {
		$this->assertFalse( CardDisplay::is_new( 0, self::NOW, 7 ) );
		$this->assertFalse( CardDisplay::is_new( self::NOW + self::DAY, self::NOW, 7 ) );
	}
}
