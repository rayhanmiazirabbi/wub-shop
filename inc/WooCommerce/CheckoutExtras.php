<?php
/**
 * Block checkout extras: sticky mobile Place order bar, editable summary
 * quantities and an add-on products slider.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

use WubShop\Assets\Manifest;
use WubShop\Core\Options;

/**
 * Loads the checkout extras script on block checkout pages and passes it the
 * add-on product IDs chosen in the theme options. All cart writes go through
 * the WooCommerce Store API from the browser.
 */
final class CheckoutExtras {

	public const HANDLE = 'wub-shop-checkout-extras';

	/**
	 * Most add-on products passed to the slider.
	 */
	public const LIMIT = 12;

	/** Hook into WordPress when WooCommerce is active. */
	public function register(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'body_class', array( $this, 'body_class' ) );
	}

	/**
	 * Whether this request renders the block checkout form.
	 */
	private static function is_block_checkout(): bool {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() || is_checkout_pay_page() ) {
			return false;
		}
		return has_block( 'woocommerce/checkout', (int) get_queried_object_id() );
	}

	/**
	 * Flag the sticky Place order bar for the stylesheet.
	 *
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public function body_class( array $classes ): array {
		if ( Options::get( 'checkout.sticky_place_order' ) && self::is_block_checkout() ) {
			$classes[] = 'wub-checkout--sticky-order';
		}
		return $classes;
	}

	/** Enqueue the script with its configuration. */
	public function enqueue(): void {
		if ( ! self::is_block_checkout() ) {
			return;
		}

		$config = array(
			'editable'    => (bool) Options::get( 'checkout.editable_summary' ),
			'stickyTotal' => (bool) Options::get( 'checkout.sticky_place_order' ),
			'crossSells'  => (bool) Options::get( 'checkout.cross_sells' ),
			'products'    => array(),
		);
		if ( $config['crossSells'] ) {
			$config['products'] = $this->product_ids();
		}
		if ( ! $config['editable'] && ! $config['stickyTotal'] && ! $config['crossSells'] ) {
			return;
		}

		$asset = ( new Manifest( WUB_SHOP_DIR . '/assets/build', WUB_SHOP_VERSION ) )->get( 'checkout-extras' );
		$deps  = array_merge(
			$asset['dependencies'],
			array( 'wp-plugins', 'wc-blocks-checkout', 'wc-blocks-data-store', 'wc-blocks-components', 'wc-price-format' )
		);
		wp_enqueue_script( self::HANDLE, get_theme_file_uri( 'assets/build/checkout-extras.js' ), array_values( array_unique( array_filter( $deps, 'is_string' ) ) ), $asset['version'], true );
		wp_set_script_translations( self::HANDLE, 'wub-shop' );
		wp_add_inline_script( self::HANDLE, 'window.wubCheckoutExtras = ' . wp_json_encode( $config ) . ';', 'before' );
	}

	/**
	 * Add-on products: the listed IDs first, then the chosen category's newest
	 * in-stock products. Empty means the script falls back to the cart's own
	 * cross-sells.
	 *
	 * @return list<int>
	 */
	private function product_ids(): array {
		$ids      = self::parse_ids( (string) Options::get( 'checkout.cross_sell_products' ) );
		$category = trim( (string) Options::get( 'checkout.cross_sell_category' ) );

		if ( '' !== $category && count( $ids ) < self::LIMIT ) {
			$term = ctype_digit( $category )
				? get_term( (int) $category, 'product_cat' )
				: get_term_by( 'slug', sanitize_title( $category ), 'product_cat' );

			if ( $term instanceof \WP_Term ) {
				$found = wc_get_products(
					array(
						'status'       => 'publish',
						'visibility'   => 'catalog',
						'stock_status' => 'instock',
						'category'     => array( $term->slug ),
						'limit'        => self::LIMIT,
						'orderby'      => 'date',
						'order'        => 'DESC',
						'return'       => 'ids',
					)
				);
				if ( is_array( $found ) ) {
					$ids = array_merge( $ids, array_map( 'intval', $found ) );
				}
			}
		}

		return array_slice( array_values( array_unique( $ids ) ), 0, self::LIMIT );
	}

	/**
	 * Parse a comma or space separated list of product IDs.
	 *
	 * @param string $raw Option value.
	 * @return list<int> Positive, unique IDs in their given order.
	 */
	public static function parse_ids( string $raw ): array {
		$parts = preg_split( '/[\s,]+/', $raw, -1, PREG_SPLIT_NO_EMPTY );
		$ids   = array();
		foreach ( false === $parts ? array() : $parts as $part ) {
			$id = filter_var( $part, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
			if ( false !== $id && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}
}
