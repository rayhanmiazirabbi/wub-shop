<?php
/**
 * Inline style path tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Performance;

use PHPUnit\Framework\TestCase;
use WubShop\Performance\InlineStyles;

final class InlineStylesTest extends TestCase {

	private const URI = 'https://shop.test/wp-content/themes/wub-shop/';
	private const DIR = '/var/www/wp-content/themes/wub-shop/';

	public function test_theme_css_url_maps_to_file_without_query(): void {
		$this->assertSame(
			self::DIR . 'assets/css/footer.css',
			InlineStyles::path_for( self::URI . 'assets/css/footer.css?ver=123', self::URI, self::DIR )
		);
	}

	public function test_urls_outside_theme_or_not_css_are_ignored(): void {
		$this->assertNull( InlineStyles::path_for( 'https://shop.test/wp-content/plugins/x/a.css', self::URI, self::DIR ) );
		$this->assertNull( InlineStyles::path_for( self::URI . 'assets/build/app.js', self::URI, self::DIR ) );
		$this->assertNull( InlineStyles::path_for( self::URI . '../other/a.css', self::URI, self::DIR ) );
	}

	public function test_limit_is_raised_but_never_lowered(): void {
		$this->assertSame( InlineStyles::LIMIT, InlineStyles::limit( 40000 ) );
		$this->assertSame( 120000, InlineStyles::limit( 120000 ) );
		$this->assertSame( InlineStyles::LIMIT, InlineStyles::limit( 'bogus' ) );
	}
}
