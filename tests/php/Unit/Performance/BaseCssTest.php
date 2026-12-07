<?php
/**
 * Base CSS helper tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Performance;

use PHPUnit\Framework\TestCase;
use WubShop\Performance\BaseCss;

final class BaseCssTest extends TestCase {

	public function test_minify_strips_comments_and_whitespace(): void {
		$css = "/* note */\nbody {\n\tmargin: 0;\n\tcolor: red;\n}\n\na,\nb > c { padding: 1px; }\n";

		$this->assertSame( 'body{margin:0;color:red}a,b>c{padding:1px}', BaseCss::minify( $css ) );
	}

	public function test_load_returns_empty_string_for_missing_file(): void {
		$this->assertSame( '', BaseCss::load( '/nonexistent/base.css' ) );
	}

	public function test_shipped_base_css_is_small(): void {
		$css = BaseCss::minify( BaseCss::load( dirname( __DIR__, 4 ) . '/' . BaseCss::FILE ) );

		$this->assertNotSame( '', $css );
		$this->assertLessThan( 4096, strlen( $css ) );
	}
}
