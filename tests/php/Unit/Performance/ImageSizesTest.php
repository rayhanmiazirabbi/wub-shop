<?php
/**
 * Image sizes helper tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Performance;

use PHPUnit\Framework\TestCase;
use WubShop\Performance\ImageSizes;

final class ImageSizesTest extends TestCase {

	public function test_widens_thumbnail_and_scales_height(): void {
		$size = ImageSizes::widen(
			array(
				'width'  => 300,
				'height' => 300,
				'crop'   => 1,
			),
			480
		);
		$this->assertSame( 480, $size['width'] );
		$this->assertSame( 480, $size['height'] );
		$this->assertSame( 1, $size['crop'] );
	}

	public function test_keeps_uncropped_height_empty(): void {
		$size = ImageSizes::widen(
			array(
				'width'  => 300,
				'height' => '',
				'crop'   => 0,
			),
			480
		);
		$this->assertSame( 480, $size['width'] );
		$this->assertSame( '', $size['height'] );
	}

	public function test_does_not_shrink_larger_custom_size(): void {
		$size = array(
			'width'  => 600,
			'height' => 600,
			'crop'   => 1,
		);
		$this->assertSame( $size, ImageSizes::widen( $size, 480 ) );
	}

}
