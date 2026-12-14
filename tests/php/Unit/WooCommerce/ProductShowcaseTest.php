<?php
/**
 * Product showcase and promotion helper tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\WooCommerce;

use PHPUnit\Framework\TestCase;
use WubShop\WooCommerce\CommerceBlocks;
use WubShop\WooCommerce\ProductShowcase;
use WubShop\WooCommerce\Promotions;

final class ProductShowcaseTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../..';

	public function test_all_products_query(): void {
		$this->assertSame(
			array(
				'per_page'     => 8,
				'orderby'      => 'popularity',
				'order'        => 'desc',
				'stock_status' => array( 'instock', 'onbackorder' ),
			),
			ProductShowcase::query( array() )
		);
	}

	public function test_hand_picked_products_keep_their_order(): void {
		$query = ProductShowcase::query(
			array(
				'source'      => 'products',
				'products'    => array( 9, '4', 9, 0 ),
				'order'       => 'price',
				'limit'       => 2,
				'inStockOnly' => false,
			)
		);
		$this->assertSame(
			array(
				'per_page' => 2,
				'orderby'  => 'include',
				'order'    => 'asc',
				'include'  => array( 9, 4 ),
			),
			$query
		);
		$this->assertNull( ProductShowcase::query( array( 'source' => 'products' ) ) );
	}

	public function test_term_sources_and_filters(): void {
		$query = ProductShowcase::query(
			array(
				'source'     => 'categories',
				'categories' => array( 3, 7 ),
				'onSale'     => true,
				'featured'   => true,
				'order'      => 'date',
				'limit'      => 99,
			)
		);
		$this->assertIsArray( $query );
		$this->assertSame( '3,7', $query['category'] );
		$this->assertSame( 24, $query['per_page'] );
		$this->assertSame( 'date', $query['orderby'] );
		$this->assertTrue( $query['on_sale'] );
		$this->assertTrue( $query['featured'] );

		$tags = ProductShowcase::query(
			array(
				'source' => 'tags',
				'tags'   => array( 5 ),
			)
		);
		$this->assertIsArray( $tags );
		$this->assertSame( '5', $tags['tag'] );
		$this->assertNull( ProductShowcase::query( array( 'source' => 'tags' ) ) );
	}

	public function test_time_left_never_goes_negative(): void {
		$this->assertSame(
			array(
				'd' => 1,
				'h' => 2,
				'm' => 3,
				's' => 4,
			),
			Promotions::time_left( 1000 + 86400 + 7200 + 180 + 4, 1000 )
		);
		$this->assertSame(
			array(
				'd' => 0,
				'h' => 0,
				'm' => 0,
				's' => 0,
			),
			Promotions::time_left( 10, 500 )
		);
	}

	public function test_block_metadata_matches_helpers(): void {
		foreach ( array( 'product-showcase', 'product-showcase-banner' ) as $name ) {
			$meta = json_decode( (string) file_get_contents( self::ROOT . '/blocks/' . $name . '/block.json' ), true, 512, JSON_THROW_ON_ERROR );
			$this->assertSame( ProductShowcase::SOURCES, $meta['attributes']['source']['enum'] );
			$this->assertSame( array_keys( CommerceBlocks::ORDERS ), $meta['attributes']['order']['enum'] );
		}
		$banner = json_decode( (string) file_get_contents( self::ROOT . '/blocks/product-showcase-banner/block.json' ), true, 512, JSON_THROW_ON_ERROR );
		$this->assertSame( array_keys( ProductShowcase::BANNER_WIDTHS ), $banner['attributes']['bannerWidth']['enum'] );

		$promo = json_decode( (string) file_get_contents( self::ROOT . '/blocks/promo-banners/block.json' ), true, 512, JSON_THROW_ON_ERROR );
		$this->assertSame( array_map( 'strval', array_keys( Promotions::LAYOUTS ) ), $promo['attributes']['layout']['enum'] );
	}
}
