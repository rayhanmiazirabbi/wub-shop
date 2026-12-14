<?php
/**
 * Pattern library structure tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WubShop\Layout\Patterns;

final class PatternLibraryTest extends TestCase {

	private const ROOT = __DIR__ . '/../../..';

	public function test_library_patterns_have_registered_categories_and_unique_slugs(): void {
		$categories = Patterns::SLUGS;
		$slugs      = array();
		$found      = 0;

		foreach ( glob( self::ROOT . '/patterns/*.php' ) ?: array() as $file ) {
			$header = (string) file_get_contents( $file, false, null, 0, 1200 );
			preg_match( '/^ \* Slug: (\S+)\s*$/m', $header, $slug );
			$this->assertNotEmpty( $slug, basename( $file ) . ' needs a Slug header' );
			$this->assertNotContains( $slug[1], $slugs, 'Duplicate slug ' . $slug[1] );
			$slugs[] = $slug[1];

			if ( 1 === preg_match( '/^ \* Categories: (.+)$/m', $header, $cats ) && str_contains( $cats[1], 'wub-shop-' ) ) {
				++$found;
				foreach ( array_map( 'trim', explode( ',', $cats[1] ) ) as $category ) {
					if ( str_starts_with( $category, 'wub-shop-' ) ) {
						$this->assertContains( $category, $categories, basename( $file ) );
					}
				}
			}
		}

		$this->assertGreaterThanOrEqual( 11, $found, 'Expected the ecommerce and store page patterns.' );
	}

	public function test_roadmap_pattern_set_exists(): void {
		foreach ( array( 'hero', 'storefront', 'video-reel', 'brand-logos', 'journal', 'brand-gallery', 'countdown', 'promo-popup', 'social-gallery', 'banner-slider', 'category-grid', 'featured-products', 'usp-bar', 'testimonials', 'newsletter', 'page-contact', 'page-faq', 'page-about', 'page-legal', 'page-shipping-returns', 'page-track-order' ) as $name ) {
			$this->assertFileExists( self::ROOT . '/patterns/' . $name . '.php' );
		}
	}

	public function test_patterns_invent_no_numbers_or_scarcity(): void {
		foreach ( glob( self::ROOT . '/patterns/{hero,usp-bar,testimonials,newsletter,category-grid,product-tabs,product-carousel,review-highlights,promo-banners,product-showcase,product-showcase-banner,deal-spotlight,page-*}.php', GLOB_BRACE ) ?: array() as $file ) {
			$source = (string) file_get_contents( $file );
			$this->assertDoesNotMatchRegularExpression( '/\b(only \d+ left|\d+ people|\d+% off|limited time|sold \d+)/i', $source, basename( $file ) );
		}
	}

	public function test_server_blocks_have_valid_metadata(): void {
		foreach ( array( 'dark-mode-toggle', 'login-modal', 'language-switcher', 'currency-switcher', 'mega-menu', 'slider', 'category-cards', 'product-tabs', 'review-highlights', 'brand-logos', 'video-reel', 'chat-button', 'product-showcase', 'promo-banners', 'deal-spotlight', 'coupon-banner' ) as $block ) {
			$dir  = self::ROOT . '/blocks/' . $block;
			$meta = json_decode( (string) file_get_contents( $dir . '/block.json' ), true, 512, JSON_THROW_ON_ERROR );

			$this->assertSame( 'wub-shop/' . $block, $meta['name'] );
			$this->assertFileExists( $dir . '/render.php' );
			$this->assertFileExists( $dir . '/style.css' );
		}
	}
}
