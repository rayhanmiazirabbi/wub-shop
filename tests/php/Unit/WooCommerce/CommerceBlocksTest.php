<?php
/**
 * Commerce block helper tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\WooCommerce;

use PHPUnit\Framework\TestCase;
use WubShop\WooCommerce\CommerceBlocks;

final class CommerceBlocksTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../..';

	public function test_clamp_and_ids(): void {
		$this->assertSame( 24, CommerceBlocks::clamp( 99, 1, 24, 6 ) );
		$this->assertSame( 1, CommerceBlocks::clamp( -3, 1, 24, 6 ) );
		$this->assertSame( 6, CommerceBlocks::clamp( 'abc', 1, 24, 6 ) );
		$this->assertSame( array( 5, 2, 9 ), CommerceBlocks::ids( array( 5, '2', 5, 0, -1, 'x', 9 ) ) );
		$this->assertSame( array(), CommerceBlocks::ids( '5' ) );
	}

	public function test_tab_taxonomies(): void {
		$this->assertTrue( CommerceBlocks::is_tab_taxonomy( 'product_cat' ) );
		$this->assertTrue( CommerceBlocks::is_tab_taxonomy( 'product_tag' ) );
		$this->assertTrue( CommerceBlocks::is_tab_taxonomy( 'pa_skin-type' ) );
		$this->assertFalse( CommerceBlocks::is_tab_taxonomy( 'category' ) );
		$this->assertFalse( CommerceBlocks::is_tab_taxonomy( 'pa_' ) );
		$this->assertFalse( CommerceBlocks::is_tab_taxonomy( array( 'product_cat' ) ) );
	}

	public function test_tab_query_per_taxonomy(): void {
		$this->assertSame(
			array(
				'per_page'     => 8,
				'orderby'      => 'popularity',
				'order'        => 'desc',
				'category'     => '12',
				'stock_status' => array( 'instock', 'onbackorder' ),
			),
			CommerceBlocks::tab_query( 'product_cat', 12, 8, 'popularity', true )
		);

		$tag = CommerceBlocks::tab_query( 'product_tag', 3, 4, 'price', false );
		$this->assertSame( '3', $tag['tag'] );
		$this->assertSame( array( 'price', 'asc' ), array( $tag['orderby'], $tag['order'] ) );
		$this->assertArrayNotHasKey( 'stock_status', $tag );

		$attribute = CommerceBlocks::tab_query( 'pa_skin-type', 7, 4, 'unknown', false );
		$this->assertSame(
			array(
				array(
					'attribute' => 'pa_skin-type',
					'term_id'   => 7,
				),
			),
			$attribute['attributes']
		);
		$this->assertSame( 'date', $attribute['orderby'] );
	}

	public function test_sort_options_match_block_and_editor(): void {
		$meta = json_decode( (string) file_get_contents( self::ROOT . '/blocks/product-tabs/block.json' ), true, 512, JSON_THROW_ON_ERROR );
		$this->assertSame( array_keys( CommerceBlocks::ORDERS ), $meta['attributes']['order']['enum'] );
		$this->assertArrayHasKey( $meta['attributes']['order']['default'], CommerceBlocks::ORDERS );

		$js = (string) file_get_contents( self::ROOT . '/src/blocks/commerce/shared.jsx' );
		preg_match( '/const ORDERS = \[(.*?)\];/s', $js, $match );
		preg_match_all( "/value: '([a-z_-]+)'/", $match[1] ?? '', $values );
		$this->assertEqualsCanonicalizing( array_keys( CommerceBlocks::ORDERS ), $values[1] );
	}

	public function test_empty_section_is_dropped_only_when_its_block_rendered_nothing(): void {
		$block = array(
			'attrs'       => array( 'className' => 'alignwide wub-hide-if-empty' ),
			'innerBlocks' => array(
				array( 'blockName' => 'core/heading' ),
				array( 'blockName' => 'wub-shop/review-highlights' ),
			),
		);
		$this->assertSame( '', CommerceBlocks::hide_empty_section( '<div><h2>Reviews</h2></div>', $block ) );

		$full = '<div><h2>Reviews</h2><div class="wub-review-highlights wp-block-wub-shop-review-highlights"></div></div>';
		$this->assertSame( $full, CommerceBlocks::hide_empty_section( $full, $block ) );

		$block['attrs']['className'] = 'alignwide';
		$this->assertSame( '<div><h2>Reviews</h2></div>', CommerceBlocks::hide_empty_section( '<div><h2>Reviews</h2></div>', $block ) );
	}

	public function test_blocks_have_valid_metadata(): void {
		foreach ( array( 'category-cards', 'product-tabs', 'review-highlights', 'product-showcase', 'promo-banners', 'deal-spotlight', 'coupon-banner' ) as $name ) {
			$meta = json_decode( (string) file_get_contents( self::ROOT . '/blocks/' . $name . '/block.json' ), true, 512, JSON_THROW_ON_ERROR );
			$this->assertSame( 'wub-shop/' . $name, $meta['name'] );
			$this->assertSame( CommerceBlocks::EDITOR_SCRIPT, $meta['editorScript'] );
			$this->assertFileExists( self::ROOT . '/blocks/' . $name . '/render.php' );
		}
	}
}
