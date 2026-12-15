<?php
/**
 * Structural checks that need no WordPress runtime.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ThemeFilesTest extends TestCase {

	private const ROOT = __DIR__ . '/../../..';

	public function test_style_css_header_matches_constants(): void {
		$header = (string) file_get_contents( self::ROOT . '/style.css' );
		$this->assertMatchesRegularExpression( '/^Text Domain:\s*wub-shop$/m', $header );
		$this->assertMatchesRegularExpression( '/^Requires PHP:\s*8\.2$/m', $header );

		preg_match( '/^Version:\s*(\S+)$/m', $header, $style_version );
		preg_match( "/define\( 'WUB_SHOP_VERSION', '([^']+)' \)/", (string) file_get_contents( self::ROOT . '/functions.php' ), $php_version );
		$this->assertSame( $style_version[1] ?? null, $php_version[1] ?? null, 'style.css Version and WUB_SHOP_VERSION must match.' );
	}

	public function test_theme_json_is_valid_v3(): void {
		$data = json_decode( (string) file_get_contents( self::ROOT . '/theme.json' ), true, 512, JSON_THROW_ON_ERROR );
		$this->assertSame( 3, $data['version'] );
	}

	public function test_template_parts_referenced_in_theme_json_exist(): void {
		$data = json_decode( (string) file_get_contents( self::ROOT . '/theme.json' ), true, 512, JSON_THROW_ON_ERROR );
		foreach ( $data['templateParts'] as $part ) {
			$this->assertFileExists( self::ROOT . '/parts/' . $part['name'] . '.html' );
		}
	}

	public function test_index_template_exists(): void {
		$this->assertFileExists( self::ROOT . '/templates/index.html' );
	}

	public function test_store_page_templates_render_assigned_page_content(): void {
		foreach ( array( 'cart', 'checkout' ) as $page ) {
			$template = (string) file_get_contents( self::ROOT . '/templates/page-' . $page . '.html' );
			$this->assertStringContainsString( 'wp:woocommerce/page-content-wrapper {"page":"' . $page . '"}', $template );
			$this->assertStringContainsString( 'wp:post-content', $template );
			$this->assertDoesNotMatchRegularExpression( '#wp:woocommerce/' . $page . '(?:\s|/)#', $template );
		}
	}
}
