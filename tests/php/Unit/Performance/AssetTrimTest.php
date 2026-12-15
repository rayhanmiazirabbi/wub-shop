<?php
/**
 * Remote font detection tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Performance;

use PHPUnit\Framework\TestCase;
use WubShop\Performance\AssetTrim;

final class AssetTrimTest extends TestCase {

	public function test_known_font_hosts_match(): void {
		$this->assertTrue( AssetTrim::is_remote_font_url( 'https://fonts.googleapis.com/css2?family=Inter' ) );
		$this->assertTrue( AssetTrim::is_remote_font_url( '//fonts.gstatic.com' ) );
		$this->assertTrue( AssetTrim::is_remote_font_url( 'https://FONTS.BUNNY.NET/css?family=x' ) );
	}

	public function test_other_urls_do_not_match(): void {
		$this->assertFalse( AssetTrim::is_remote_font_url( 'https://example.com/wp-content/themes/wub-shop/assets/fonts/inter.woff2' ) );
		$this->assertFalse( AssetTrim::is_remote_font_url( 'https://example.com/?u=fonts.googleapis.com' ) );
		$this->assertFalse( AssetTrim::is_remote_font_url( '/wp-includes/css/dist/block-library/style.min.css' ) );
		$this->assertFalse( AssetTrim::is_remote_font_url( '' ) );
	}
}
