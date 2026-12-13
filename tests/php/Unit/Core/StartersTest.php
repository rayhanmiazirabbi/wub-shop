<?php
/**
 * Starter site definition tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use WubShop\Core\Starters;

final class StartersTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../..';

	/**
	 * @return array<string, mixed>
	 */
	private static function valid(): array {
		return array(
			'slug'  => 'demo',
			'title' => 'Demo',
			'pages' => array(
				array(
					'key'      => 'home',
					'title'    => 'Home',
					'front'    => true,
					'patterns' => array( 'wub-shop/hero', 'bad pattern' ),
				),
			),
		);
	}

	public function test_valid_definition_is_normalised(): void {
		$def = Starters::validate( self::valid() );

		$this->assertSame( 'demo', $def['slug'] );
		$this->assertSame( array( 'wub-shop/hero' ), $def['pages'][0]['patterns'] );
		$this->assertTrue( $def['pages'][0]['front'] );
	}

	public function test_invalid_definitions_are_rejected(): void {
		$this->assertNull( Starters::validate( 'x' ) );
		$this->assertNull( Starters::validate( array( 'slug' => 'Bad Slug', 'title' => 'x', 'pages' => self::valid()['pages'] ) ) );
		$this->assertNull( Starters::validate( array( 'slug' => 'ok', 'title' => '', 'pages' => self::valid()['pages'] ) ) );
		$this->assertNull( Starters::validate( array( 'slug' => 'ok', 'title' => 'x', 'pages' => array() ) ) );
	}

	public function test_options_merge_is_validated(): void {
		$merged = Starters::merge_options( array(), array( 'header' => array( 'variant' => 'centered' ), 'blog' => array( 'layout' => 'sideways' ), 'nope' => array( 'a' => 1 ) ) );

		$this->assertSame( 'centered', $merged['header']['variant'] );
		$this->assertSame( 'list', $merged['blog']['layout'] );
		$this->assertArrayNotHasKey( 'nope', $merged );
	}

	public function test_merge_keeps_unrelated_current_options(): void {
		$merged = Starters::merge_options( array( 'header' => array( 'sticky' => 'off' ) ), array( 'header' => array( 'variant' => 'minimal' ) ) );

		$this->assertSame( 'off', $merged['header']['sticky'] );
		$this->assertSame( 'minimal', $merged['header']['variant'] );
	}

	public function test_shipped_starters_are_valid_and_use_existing_patterns(): void {
		$files = glob( self::ROOT . '/' . Starters::DIR . '/*.json' ) ?: array();
		$this->assertNotEmpty( $files );

		foreach ( $files as $file ) {
			$def = Starters::validate( json_decode( (string) file_get_contents( $file ), true, 512, JSON_THROW_ON_ERROR ) );
			$this->assertNotNull( $def, basename( $file ) );
			$this->assertSame( basename( $file, '.json' ), $def['slug'] );

			foreach ( $def['pages'] as $page ) {
				foreach ( $page['patterns'] as $pattern ) {
					$this->assertFileExists( self::ROOT . '/patterns/' . substr( $pattern, strlen( 'wub-shop/' ) ) . '.php', $pattern );
				}
			}
			$this->assertSame( $def['options'], json_decode( (string) json_encode( $def['options'] ), true ) );
		}
	}
}
