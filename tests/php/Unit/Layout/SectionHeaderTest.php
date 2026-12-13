<?php
/**
 * Section header markup tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Layout;

use PHPUnit\Framework\TestCase;
use WubShop\Layout\SectionHeader;

final class SectionHeaderTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../..';

	public function test_empty_heading_gives_no_markup(): void {
		$this->assertSame( '', SectionHeader::markup( array( 'heading' => '  ' ) ) );
	}

	public function test_full_header_has_one_h2_eyebrow_and_link(): void {
		$html = SectionHeader::markup(
			array(
				'eyebrow'   => 'Label',
				'heading'   => 'Title',
				'subtitle'  => 'Intro',
				'url'       => 'https://example.test/shop/',
				'link_text' => 'View all',
			)
		);

		$this->assertSame( 1, substr_count( $html, '<h2' ) );
		$this->assertStringContainsString( '<p class="is-style-eyebrow">Label</p>', $html );
		$this->assertStringContainsString( '<p>Intro</p>', $html );
		$this->assertStringContainsString( '<a href="https://example.test/shop/">View all</a>', $html );
		$this->assertStringContainsString( '"justifyContent":"space-between"', $html );
	}

	public function test_block_comments_are_balanced(): void {
		$html = SectionHeader::markup(
			array(
				'eyebrow'   => 'Label',
				'heading'   => 'Title',
				'subtitle'  => 'Intro',
				'url'       => '/shop/',
				'link_text' => 'View all',
				'align'     => 'center',
			)
		);

		foreach ( array( 'group', 'heading', 'paragraph' ) as $block ) {
			preg_match_all( '/<!-- wp:' . $block . '[ {]/', $html, $open );
			$this->assertSame( count( $open[0] ), substr_count( $html, '<!-- /wp:' . $block . ' -->' ), $block );
		}
		$this->assertStringContainsString( '<h2 class="wp-block-heading has-text-align-center">', $html );
		$this->assertStringContainsString( '<!-- wp:paragraph {"align":"center","className":"is-style-eyebrow"} -->', $html );
		$this->assertStringContainsString( '<p class="is-style-eyebrow has-text-align-center">', $html );
	}

	public function test_text_is_escaped(): void {
		$html = SectionHeader::markup(
			array(
				'heading'   => '<script>x</script>',
				'url'       => '/a?b="c"',
				'link_text' => 'A & B',
			)
		);

		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringContainsString( '&lt;script&gt;', $html );
		$this->assertStringContainsString( 'href="/a?b=&quot;c&quot;"', $html );
		$this->assertStringContainsString( 'A &amp; B', $html );
	}

	public function test_link_needs_url_and_text(): void {
		$this->assertStringNotContainsString( '<a ', SectionHeader::markup( array( 'heading' => 'T', 'url' => '/shop/' ) ) );
		$this->assertStringNotContainsString( '<a ', SectionHeader::markup( array( 'heading' => 'T', 'link_text' => 'Go' ) ) );
	}

	public function test_unsafe_urls_are_dropped(): void {
		$this->assertSame( '', SectionHeader::safe_url( 'javascript:alert(1)' ) );
		$this->assertSame( '', SectionHeader::safe_url( '//evil.test/' ) );
		$this->assertSame( '', SectionHeader::safe_url( 'data:text/html,x' ) );
		$this->assertSame( '/shop/', SectionHeader::safe_url( ' /shop/ ' ) );
		$this->assertSame( '#reviews', SectionHeader::safe_url( '#reviews' ) );
		$this->assertSame( 'HTTPS://example.test', SectionHeader::safe_url( 'HTTPS://example.test' ) );
	}

	public function test_block_style_variations_are_well_formed(): void {
		$files = array_merge( glob( self::ROOT . '/styles/sections/*.json' ) ?: array(), glob( self::ROOT . '/styles/blocks/*.json' ) ?: array() );
		$this->assertNotEmpty( $files );

		$slugs = array();
		foreach ( $files as $file ) {
			$data = json_decode( (string) file_get_contents( $file ), true, 512, JSON_THROW_ON_ERROR );
			$name = basename( $file );

			$this->assertSame( 3, $data['version'], $name );
			$this->assertSame( basename( $file, '.json' ), $data['slug'], $name );
			$this->assertNotEmpty( $data['blockTypes'], $name );
			$this->assertArrayNotHasKey( 'settings', $data, $name . ': block variations must not change settings' );
			$this->assertNotContains( $data['slug'], $slugs );
			$slugs[] = $data['slug'];
		}

		$this->assertContains( 'eyebrow', $slugs );
		$this->assertContains( 'section-soft', $slugs );
		$this->assertContains( 'section-inverted', $slugs );
	}
}
