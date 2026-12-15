<?php
/**
 * Design token checks for theme.json.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DesignSystemTest extends TestCase {

	private const ROOT = __DIR__ . '/../../..';

	/**
	 * Text/UI colour pairs that must meet WCAG 2.2 AA.
	 * [foreground, background, minimum ratio].
	 *
	 * @var list<array{string, string, float}>
	 */
	private const CONTRAST_PAIRS = array(
		array( 'contrast', 'base', 4.5 ),
		array( 'contrast', 'base-2', 4.5 ),
		array( 'contrast-2', 'base', 4.5 ),
		array( 'contrast-2', 'base-2', 4.5 ),
		array( 'accent', 'base', 4.5 ),
		array( 'accent', 'base-2', 4.5 ),
		array( 'accent-hover', 'base', 4.5 ),
		array( 'on-accent', 'accent', 4.5 ),
		array( 'on-accent', 'accent-hover', 4.5 ),
		array( 'sale', 'base', 4.5 ),
		array( 'success', 'base', 4.5 ),
		array( 'warning', 'base', 4.5 ),
		array( 'base', 'sale', 4.5 ),
		array( 'border-strong', 'base', 3.0 ),
		array( 'border-strong', 'base-2', 3.0 ),
	);

	/**
	 * Decoded theme.json.
	 *
	 * @return array<string, mixed>
	 */
	private static function theme(): array {
		return json_decode( (string) file_get_contents( self::ROOT . '/theme.json' ), true, 512, JSON_THROW_ON_ERROR );
	}

	/**
	 * Palette as slug => hex.
	 *
	 * @return array<string, string>
	 */
	private static function palette(): array {
		return array_column( self::theme()['settings']['color']['palette'], 'color', 'slug' );
	}

	/**
	 * @return iterable<string, array{string, string, float}>
	 */
	public static function contrast_pairs(): iterable {
		foreach ( self::CONTRAST_PAIRS as $pair ) {
			yield "{$pair[0]} on {$pair[1]}" => $pair;
		}
	}

	#[DataProvider( 'contrast_pairs' )]
	public function test_palette_pair_meets_contrast( string $fg, string $bg, float $min ): void {
		$palette = self::palette();
		$this->assertArrayHasKey( $fg, $palette );
		$this->assertArrayHasKey( $bg, $palette );

		$ratio = self::ratio( $palette[ $fg ], $palette[ $bg ] );
		$this->assertGreaterThanOrEqual( $min, $ratio, sprintf( '%s on %s is %.2f:1', $fg, $bg, $ratio ) );
	}

	public function test_preset_references_resolve(): void {
		$settings = self::theme()['settings'];
		$defined  = array(
			'color'       => array_column( $settings['color']['palette'], 'slug' ),
			'font-size'   => array_column( $settings['typography']['fontSizes'], 'slug' ),
			'font-family' => array_column( $settings['typography']['fontFamilies'], 'slug' ),
			'spacing'     => array_column( $settings['spacing']['spacingSizes'], 'slug' ),
			'shadow'      => array_column( $settings['shadow']['presets'], 'slug' ),
		);

		foreach ( self::sources() as $file => $content ) {
			preg_match_all( '/var:preset\|([a-z-]+)\|([a-z0-9-]+)/', $content, $short, PREG_SET_ORDER );
			preg_match_all( '/var\(--wp--preset--([a-z-]+?)--([a-z0-9-]+)\)/', $content, $long, PREG_SET_ORDER );
			foreach ( array_merge( $short, $long ) as $match ) {
				$this->assertArrayHasKey( $match[1], $defined, "{$file}: unknown preset type {$match[1]}" );
				$this->assertContains( $match[2], $defined[ $match[1] ], "{$file}: undefined preset {$match[0]}" );
			}
		}
	}

	public function test_custom_references_resolve(): void {
		$custom = self::theme()['settings']['custom'];

		foreach ( self::sources() as $file => $content ) {
			preg_match_all( '/var\(--wp--custom--([a-z0-9-]+)--([a-z0-9-]+)\)/', $content, $matches, PREG_SET_ORDER );
			foreach ( $matches as $match ) {
				$this->assertArrayHasKey( $match[2], $custom[ $match[1] ] ?? array(), "{$file}: undefined custom token {$match[0]}" );
			}
		}
	}

	public function test_slugs_are_unique(): void {
		$settings = self::theme()['settings'];
		foreach (
			array(
				$settings['color']['palette'],
				$settings['typography']['fontSizes'],
				$settings['spacing']['spacingSizes'],
				$settings['shadow']['presets'],
			) as $presets
		) {
			$slugs = array_column( $presets, 'slug' );
			$this->assertSame( array_unique( $slugs ), $slugs );
		}
	}

	/**
	 * theme.json plus every template and part.
	 *
	 * @return array<string, string>
	 */
	private static function sources(): array {
		$files = array_merge(
			array( self::ROOT . '/theme.json' ),
			glob( self::ROOT . '/templates/*.html' ) ?: array(),
			glob( self::ROOT . '/parts/*.html' ) ?: array(),
			glob( self::ROOT . '/styles/sections/*.json' ) ?: array(),
			glob( self::ROOT . '/styles/blocks/*.json' ) ?: array()
		);
		$out = array();
		foreach ( $files as $file ) {
			$out[ basename( $file ) ] = (string) file_get_contents( $file );
		}
		return $out;
	}

	/**
	 * WCAG relative-luminance contrast ratio of two #rrggbb colours.
	 */
	private static function ratio( string $a, string $b ): float {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	private static function luminance( string $hex ): float {
		$rgb = array_map(
			static function ( string $pair ): float {
				$c = hexdec( $pair ) / 255;
				return $c <= 0.04045 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
			},
			str_split( ltrim( $hex, '#' ), 2 )
		);
		return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
	}
}
