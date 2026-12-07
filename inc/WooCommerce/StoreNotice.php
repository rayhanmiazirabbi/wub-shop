<?php
/**
 * WooCommerce demo store notice styling.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

/**
 * Loads `assets/css/store-notice.css` only while WooCommerce is showing the
 * demo store notice, so other pages pay nothing for it.
 */
final class StoreNotice {

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue the stylesheet when the notice is showing.
	 */
	public function enqueue(): void {
		if ( ! function_exists( 'is_store_notice_showing' ) || ! is_store_notice_showing() ) {
			return;
		}

		wp_enqueue_style(
			'wub-shop-store-notice',
			get_theme_file_uri( 'assets/css/store-notice.css' ),
			array(),
			(string) filemtime( WUB_SHOP_DIR . '/assets/css/store-notice.css' )
		);
	}
}
