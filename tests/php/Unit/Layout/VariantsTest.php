<?php
/**
 * Header and footer variant tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Layout;

use PHPUnit\Framework\TestCase;
use WubShop\Layout\Variants;

final class VariantsTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../..';

	public function test_front_page_header_overrides_when_set(): void {
		$this->assertSame( 'minimal', Variants::resolve( 'header', 'centered', 'minimal', true ) );
		$this->assertSame( 'centered', Variants::resolve( 'header', 'centered', 'minimal', false ) );
		$this->assertSame( 'centered', Variants::resolve( 'header', 'centered', 'inherit', true ) );
	}

	public function test_unknown_variant_falls_back_to_default(): void {
		$this->assertSame( 'default', Variants::resolve( 'header', 'neon', 'inherit', false ) );
		$this->assertSame( 'default', Variants::resolve( 'footer', 'centered', 'inherit', false ) );
		$this->assertSame( 'default', Variants::resolve( 'sidebar', 'minimal', 'inherit', false ) );
	}

	public function test_part_slug(): void {
		$this->assertSame( 'header', Variants::part_slug( 'header', 'default' ) );
		$this->assertSame( 'header-centered', Variants::part_slug( 'header', 'centered' ) );
		$this->assertSame( 'footer-minimal', Variants::part_slug( 'footer', 'minimal' ) );
	}

	public function test_every_variant_has_a_template_part_declared_in_theme_json(): void {
		$data  = json_decode( (string) file_get_contents( self::ROOT . '/theme.json' ), true, 512, JSON_THROW_ON_ERROR );
		$names = array_column( $data['templateParts'], 'name' );

		foreach ( Variants::VARIANTS as $area => $variants ) {
			foreach ( $variants as $variant ) {
				$slug = Variants::part_slug( $area, $variant );
				$this->assertContains( $slug, $names, $slug );
				$this->assertFileExists( self::ROOT . '/parts/' . $slug . '.html' );
			}
		}
	}
}
