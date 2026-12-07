<?php
/**
 * Speculation Rules helper tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Performance;

use PHPUnit\Framework\TestCase;
use WubShop\Performance\SpeculationRules;

final class SpeculationRulesTest extends TestCase {

	public function test_relative_path_strips_home_query_and_trailing_slash(): void {
		$this->assertSame( '/cart', SpeculationRules::relative_path( 'https://shop.test/cart/', 'https://shop.test' ) );
		$this->assertSame( '/shop/basket', SpeculationRules::relative_path( 'https://shop.test/shop/basket/?a=1#x', 'https://shop.test/' ) );
	}

	public function test_relative_path_handles_subdirectory_home(): void {
		$this->assertSame( '/cart', SpeculationRules::relative_path( 'https://shop.test/sub/cart/', 'https://shop.test/sub' ) );
	}

	public function test_relative_path_rejects_offsite_and_home(): void {
		$this->assertNull( SpeculationRules::relative_path( 'https://other.test/cart/', 'https://shop.test' ) );
		$this->assertNull( SpeculationRules::relative_path( 'https://shop.test/', 'https://shop.test' ) );
		$this->assertNull( SpeculationRules::relative_path( 'https://shop.test/cart/', '' ) );
	}

	public function test_eagerness_allows_only_conservative_and_moderate(): void {
		$this->assertSame( 'conservative', SpeculationRules::eagerness( 'conservative' ) );
		$this->assertSame( 'moderate', SpeculationRules::eagerness( 'moderate' ) );
		$this->assertSame( 'moderate', SpeculationRules::eagerness( 'eager' ) );
		$this->assertSame( 'moderate', SpeculationRules::eagerness( null ) );
	}

	public function test_merge_dedupes_and_drops_non_strings(): void {
		$this->assertSame(
			array( '/a', '/b', '/c' ),
			SpeculationRules::merge( array( '/a', '/b' ), array( '/b', 5, '', '/c' ) )
		);
	}
}
