<?php
/**
 * Dark mode and style variation tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Layout;

use PHPUnit\Framework\TestCase;
use WubShop\Layout\DarkMode;

final class DarkModeTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../..';

	public function test_system_mode_uses_media_query(): void {
		$css = DarkMode::css( 'system', array( 'base' => '#111111' ) );

		$this->assertStringStartsWith( '@media (prefers-color-scheme:dark)', $css );
		$this->assertStringContainsString( '--wp--preset--color--base:#111111;', $css );
		$this->assertStringContainsString( ':not([data-wub-theme="light"])', $css );
	}

	public function test_manual_mode_uses_attribute(): void {
		$css = DarkMode::css( 'manual', array( 'base' => '#111111' ) );

		$this->assertStringStartsWith( ':root[data-wub-theme="dark"]{', $css );
		$this->assertStringNotContainsString( '@media', $css );
	}

	public function test_no_css_when_off_or_without_palette(): void {
		$this->assertSame( '', DarkMode::css( 'off', array( 'base' => '#111111' ) ) );
		$this->assertSame( '', DarkMode::css( 'system', array() ) );
	}

	public function test_palette_reads_the_dark_variation(): void {
		$palette = DarkMode::palette( self::ROOT . '/' . DarkMode::FILE );

		$this->assertArrayHasKey( 'base', $palette );
		$this->assertArrayHasKey( 'contrast', $palette );
		$this->assertSame( array(), DarkMode::palette( self::ROOT . '/styles/missing.json' ) );
	}

	public function test_restore_script_only_accepts_known_values(): void {
		$script = DarkMode::restore_script();

		$this->assertStringContainsString( "'dark'", $script );
		$this->assertStringContainsString( "'light'", $script );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function variations(): array {
		$cases = array( 'theme' => array( self::ROOT . '/theme.json' ) );
		foreach ( glob( self::ROOT . '/styles/*.json' ) ?: array() as $file ) {
			$cases[ basename( $file ) ] = array( $file );
		}
		return $cases;
	}

	#[\PHPUnit\Framework\Attributes\DataProvider( 'variations' )]
	public function test_palette_meets_wcag_contrast( string $file ): void {
		$data    = json_decode( (string) file_get_contents( $file ), true, 512, JSON_THROW_ON_ERROR );
		$palette = array();
		foreach ( $data['settings']['color']['palette'] as $entry ) {
			$palette[ $entry['slug'] ] = $entry['color'];
		}

		$text = array(
			array( 'contrast', 'base' ),
			array( 'contrast', 'base-2' ),
			array( 'contrast-2', 'base' ),
			array( 'contrast-2', 'base-2' ),
			array( 'accent', 'base' ),
			array( 'accent-hover', 'base' ),
			array( 'on-accent', 'accent' ),
			array( 'on-accent', 'accent-hover' ),
			array( 'sale', 'base' ),
			array( 'success', 'base' ),
			array( 'warning', 'base' ),
		);
		foreach ( $text as list( $foreground, $background ) ) {
			$this->assertGreaterThanOrEqual( 4.5, self::ratio( $palette[ $foreground ], $palette[ $background ] ), basename( $file ) . ": $foreground on $background" );
		}
		$this->assertGreaterThanOrEqual( 3.0, self::ratio( $palette['border-strong'], $palette['base'] ), basename( $file ) . ': border-strong on base' );
	}

	public function test_variations_define_the_same_slugs_as_the_theme(): void {
		$slugs = static fn( string $file ): array => array_column(
			json_decode( (string) file_get_contents( $file ), true, 512, JSON_THROW_ON_ERROR )['settings']['color']['palette'],
			'slug'
		);

		$expected = $slugs( self::ROOT . '/theme.json' );
		foreach ( glob( self::ROOT . '/styles/*.json' ) ?: array() as $file ) {
			$this->assertEqualsCanonicalizing( $expected, $slugs( $file ), basename( $file ) );
		}
	}

	private static function ratio( string $a, string $b ): float {
		$one = self::luminance( $a );
		$two = self::luminance( $b );
		return ( max( $one, $two ) + 0.05 ) / ( min( $one, $two ) + 0.05 );
	}

	private static function luminance( string $hex ): float {
		$channels = array_map(
			static function ( string $part ): float {
				$value = hexdec( $part ) / 255;
				return $value <= 0.03928 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
			},
			str_split( ltrim( $hex, '#' ), 2 )
		);
		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	}
}
