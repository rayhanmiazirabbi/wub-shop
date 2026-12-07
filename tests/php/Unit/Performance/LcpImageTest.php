<?php
/**
 * LCP image helper tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Performance;

use PHPUnit\Framework\TestCase;
use WubShop\Performance\LcpImage;

final class LcpImageTest extends TestCase {

	public function test_link_attributes_include_srcset_and_sizes(): void {
		$this->assertSame(
			array(
				'href'          => 'https://example.test/a.jpg',
				'imagesrcset'   => 'a-300.jpg 300w, a-600.jpg 600w',
				'imagesizes'    => '(max-width: 600px) 100vw, 600px',
				'fetchpriority' => 'high',
			),
			LcpImage::link_attributes( 'https://example.test/a.jpg', 'a-300.jpg 300w, a-600.jpg 600w', '(max-width: 600px) 100vw, 600px' )
		);
	}

	public function test_link_attributes_without_srcset_omit_sizes(): void {
		$this->assertSame(
			array(
				'href'          => 'https://example.test/a.jpg',
				'fetchpriority' => 'high',
			),
			LcpImage::link_attributes( 'https://example.test/a.jpg', '', '100vw' )
		);
	}
}
