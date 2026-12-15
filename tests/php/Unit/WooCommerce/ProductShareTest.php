<?php
/**
 * Product share link tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\WooCommerce;

use PHPUnit\Framework\TestCase;
use WubShop\WooCommerce\ProductShare;

final class ProductShareTest extends TestCase {

	public function test_links_encode_url_and_title(): void {
		$links = ProductShare::links( 'https://shop.test/p/a?b=1&c=2', 'Rose & Oud' );

		$this->assertSame( array( 'facebook', 'x', 'whatsapp', 'email' ), array_keys( $links ) );
		$this->assertSame( 'https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Fshop.test%2Fp%2Fa%3Fb%3D1%26c%3D2', $links['facebook'] );
		$this->assertStringContainsString( '&text=Rose%20%26%20Oud', $links['x'] );
		$this->assertSame( 'mailto:?subject=Rose%20%26%20Oud&body=https%3A%2F%2Fshop.test%2Fp%2Fa%3Fb%3D1%26c%3D2', $links['email'] );
	}

	public function test_pinterest_needs_an_image(): void {
		$links = ProductShare::links( 'https://shop.test/p', 'A', 'https://shop.test/a.jpg' );
		$this->assertArrayHasKey( 'pinterest', $links );
		$this->assertStringContainsString( 'media=https%3A%2F%2Fshop.test%2Fa.jpg', $links['pinterest'] );
	}
}
