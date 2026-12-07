<?php
/**
 * Font preload and font file consistency tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Performance;

use PHPUnit\Framework\TestCase;
use WubShop\Performance\FontPreload;

final class FontPreloadTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../..';

	/**
	 * Theme-relative paths of every fontFace src in theme.json.
	 *
	 * @return list<string>
	 */
	private static function font_face_paths(): array {
		$theme = json_decode( (string) file_get_contents( self::ROOT . '/theme.json' ), true, 512, JSON_THROW_ON_ERROR );
		$paths = array();
		foreach ( $theme['settings']['typography']['fontFamilies'] as $family ) {
			foreach ( $family['fontFace'] ?? array() as $face ) {
				foreach ( (array) $face['src'] as $src ) {
					$paths[] = preg_replace( '#^file:\./#', '', $src );
				}
			}
		}
		return $paths;
	}

	public function test_sanitize_keeps_unique_relative_woff2_only(): void {
		$this->assertSame(
			array( 'assets/fonts/a.woff2', 'assets/fonts/b.woff2' ),
			FontPreload::sanitize(
				array(
					'/assets/fonts/a.woff2',
					'assets/fonts/a.woff2',
					'assets/fonts/b.woff2',
					'assets/fonts/c.ttf',
					'../wp-config.woff2',
					'https://cdn.example.test/x.woff2',
					42,
				)
			)
		);
	}

	public function test_every_font_face_file_exists(): void {
		$paths = self::font_face_paths();
		$this->assertNotEmpty( $paths );
		foreach ( $paths as $path ) {
			$this->assertFileExists( self::ROOT . '/' . $path );
		}
	}

	public function test_default_preloads_are_declared_font_faces(): void {
		$faces = self::font_face_paths();
		foreach ( FontPreload::DEFAULTS as $path ) {
			$this->assertContains( $path, $faces );
		}
	}

	public function test_font_licence_ships_with_files(): void {
		$this->assertFileExists( self::ROOT . '/assets/fonts/inter/LICENSE.txt' );
	}
}
