<?php
/**
 * Trims unused fields from WooCommerce's interactive product store.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Performance;

/**
 * WooCommerce's Product Template block loads every product card's full Store
 * API response into the `woocommerce/products` Interactivity API state,
 * which is printed as JSON in the page. The long `description` and
 * `short_description` HTML make up about half of that JSON, and no
 * WooCommerce interactive script reads them from this store (checked
 * against WooCommerce 11.3).
 *
 * Fields to drop are adjustable with the `wub_shop_product_store_drop_fields`
 * filter; return an empty array to turn this off.
 */
final class ProductStoreData {

	/**
	 * Interactivity API store namespace.
	 */
	public const STORE = 'woocommerce/products';

	/**
	 * Product fields removed by default.
	 *
	 * @var list<string>
	 */
	public const DROP = array( 'description', 'short_description' );

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		// After core adds the collected state at the default priority.
		add_filter( 'script_module_data_@wordpress/interactivity', array( $this, 'filter' ), 20 );
	}

	/**
	 * Filter callback.
	 *
	 * @param mixed $data Script module data.
	 * @return mixed
	 */
	public function filter( mixed $data ): mixed {
		if ( ! is_array( $data ) || is_admin() ) {
			return $data;
		}

		$fields = apply_filters( 'wub_shop_product_store_drop_fields', self::DROP );
		return self::trim( $data, is_array( $fields ) ? array_values( array_filter( $fields, 'is_string' ) ) : array() );
	}

	/**
	 * Remove fields from each product in the store state.
	 *
	 * @param array<mixed> $data   Script module data.
	 * @param string[]     $fields Product fields to remove.
	 * @return array<mixed>
	 */
	public static function trim( array $data, array $fields ): array {
		if ( array() === $fields || ! isset( $data['state'][ self::STORE ]['products'] ) || ! is_array( $data['state'][ self::STORE ]['products'] ) ) {
			return $data;
		}

		foreach ( $data['state'][ self::STORE ]['products'] as $id => $product ) {
			if ( is_array( $product ) ) {
				$data['state'][ self::STORE ]['products'][ $id ] = array_diff_key( $product, array_flip( $fields ) );
			}
		}

		return $data;
	}
}
