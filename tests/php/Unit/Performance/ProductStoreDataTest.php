<?php
/**
 * Product store trimming tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Performance;

use PHPUnit\Framework\TestCase;
use WubShop\Performance\ProductStoreData;

final class ProductStoreDataTest extends TestCase {

	public function test_drops_fields_from_each_product_only(): void {
		$data = array(
			'config' => array( 'x' => 1 ),
			'state'  => array(
				'woocommerce/products' => array(
					'productId' => 5,
					'products'  => array(
						5 => array(
							'id'                => 5,
							'name'              => 'Box',
							'description'       => '<p>Long</p>',
							'short_description' => '<p>Short</p>',
						),
					),
				),
				'other/store'          => array( 'description' => 'kept' ),
			),
		);

		$trimmed = ProductStoreData::trim( $data, ProductStoreData::DROP );

		$this->assertSame( array( 'id' => 5, 'name' => 'Box' ), $trimmed['state']['woocommerce/products']['products'][5] );
		$this->assertSame( 5, $trimmed['state']['woocommerce/products']['productId'] );
		$this->assertSame( 'kept', $trimmed['state']['other/store']['description'] );
		$this->assertSame( $data['config'], $trimmed['config'] );
	}

	public function test_data_without_store_or_fields_is_unchanged(): void {
		$data = array( 'state' => array( 'core/router' => array( 'url' => '/' ) ) );
		$this->assertSame( $data, ProductStoreData::trim( $data, ProductStoreData::DROP ) );

		$with = array( 'state' => array( 'woocommerce/products' => array( 'products' => array( 1 => array( 'description' => 'd' ) ) ) ) );
		$this->assertSame( $with, ProductStoreData::trim( $with, array() ) );
	}
}
