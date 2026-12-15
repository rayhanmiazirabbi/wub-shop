<?php
/**
 * Slider helper tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Layout;

use PHPUnit\Framework\TestCase;
use WubShop\Layout\Slider;

final class SliderTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../..';

	protected function tearDown(): void {
		Slider::reset();
	}

	public function test_ratio_accepts_offered_values_only(): void {
		$this->assertSame( '16 / 9', Slider::ratio( '16/9', '21/9' ) );
		$this->assertSame( '21 / 9', Slider::ratio( '7/3', '21/9' ) );
		$this->assertSame( '4 / 5', Slider::ratio( 'url(x)', '4/5' ) );
		$this->assertSame( '4 / 5', Slider::ratio( null, '4/5' ) );
	}

	public function test_interval_is_clamped_to_three_to_fifteen_seconds(): void {
		$this->assertSame( 6000, Slider::interval_ms( 6 ) );
		$this->assertSame( 3000, Slider::interval_ms( 1 ) );
		$this->assertSame( 15000, Slider::interval_ms( 99 ) );
		$this->assertSame( 6000, Slider::interval_ms( 'abc' ) );
	}

	public function test_content_position_falls_back_to_left(): void {
		$this->assertSame( 'center', Slider::content_position( 'center' ) );
		$this->assertSame( 'right', Slider::content_position( 'right' ) );
		$this->assertSame( 'left', Slider::content_position( 'top' ) );
		$this->assertSame( 'left', Slider::content_position( array() ) );
	}

	public function test_sizes_follow_alignment(): void {
		$this->assertSame( '100vw', Slider::sizes( 'full' ) );
		$this->assertSame( '(min-width: 1360px) 1360px, 100vw', Slider::sizes( 'wide' ) );
		$this->assertSame( '(min-width: 1360px) 1360px, 100vw', Slider::sizes( null ) );
	}

	public function test_ratio_value_parses_offered_values(): void {
		$this->assertEqualsWithDelta( 21 / 9, Slider::ratio_value( '21/9', '4/5' ), 0.0001 );
		$this->assertEqualsWithDelta( 0.8, Slider::ratio_value( '7/1', '4/5' ), 0.0001 );
	}

	public function test_cover_sizes_grow_mobile_width_for_narrow_frames(): void {
		$desktop = Slider::sizes( 'wide' );
		// Wide frame matching the image: no change.
		$this->assertSame( $desktop, Slider::cover_sizes( $desktop, 21 / 9, 21 / 9 ) );
		// Square frame: cover scales a 21:9 image to about 2.34x the viewport.
		$this->assertSame( '(max-width: 781px) 234vw, ' . $desktop, Slider::cover_sizes( $desktop, 21 / 9, 1.0 ) );
	}

	public function test_only_one_slider_claims_priority_per_request(): void {
		$this->assertTrue( Slider::claim_priority() );
		$this->assertFalse( Slider::claim_priority() );
		Slider::reset();
		$this->assertTrue( Slider::claim_priority() );
	}

	public function test_editor_ratio_list_matches_server(): void {
		$js = (string) file_get_contents( self::ROOT . '/src/blocks/slider/index.jsx' );
		preg_match( '/const RATIOS = \[(.*?)\]/s', $js, $match );
		preg_match_all( "/'(\d+\/\d+)'/", $match[1] ?? '', $values );
		$this->assertSame( Slider::RATIOS, $values[1] );
	}

	public function test_block_defaults_are_valid(): void {
		$meta = json_decode( (string) file_get_contents( self::ROOT . '/blocks/slider/block.json' ), true, 512, JSON_THROW_ON_ERROR );
		$this->assertContains( $meta['attributes']['ratio']['default'], Slider::RATIOS );
		$this->assertContains( $meta['attributes']['mobileRatio']['default'], Slider::RATIOS );
		$this->assertSame( array( 'wub-shop/slide' ), $meta['allowedBlocks'] );

		$slide = json_decode( (string) file_get_contents( self::ROOT . '/blocks/slide/block.json' ), true, 512, JSON_THROW_ON_ERROR );
		$this->assertSame( array( 'wub-shop/slider' ), $slide['parent'] );
		$this->assertFileExists( self::ROOT . '/blocks/slide/render.php' );
	}
}
