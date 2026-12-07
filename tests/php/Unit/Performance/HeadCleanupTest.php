<?php
/**
 * Head cleanup toggle tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Performance;

use PHPUnit\Framework\TestCase;
use WubShop\Performance\HeadCleanup;

final class HeadCleanupTest extends TestCase {

	public function test_no_overrides_returns_defaults(): void {
		$this->assertSame( HeadCleanup::DEFAULTS, HeadCleanup::resolve( array() ) );
	}

	public function test_overrides_are_cast_and_unknown_keys_dropped(): void {
		$resolved = HeadCleanup::resolve(
			array(
				'emoji'     => 0,
				'rest_link' => '1',
				'bogus'     => true,
			)
		);

		$this->assertFalse( $resolved['emoji'] );
		$this->assertTrue( $resolved['rest_link'] );
		$this->assertArrayNotHasKey( 'bogus', $resolved );
		$this->assertSame( array_keys( HeadCleanup::DEFAULTS ), array_keys( $resolved ) );
	}

	public function test_defaults_keep_output_other_code_may_rely_on(): void {
		$this->assertFalse( HeadCleanup::DEFAULTS['rest_link'] );
		$this->assertFalse( HeadCleanup::DEFAULTS['feed_links_extra'] );
	}
}
