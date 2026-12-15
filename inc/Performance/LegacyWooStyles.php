<?php
/**
 * Drops WooCommerce's legacy shortcode-era stylesheets where block output does
 * not use them.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Performance;

/**
 * WooCommerce still enqueues `woocommerce-general`, `-layout` and
 * `-smallscreen`, plus `woocommerce-blocktheme`, for block themes. Pages built
 * only from blocks (front page, content pages, shop and product archives) style
 * products with block CSS and the theme's own sheets, so about 130 KB raw of
 * render-blocking CSS is dead weight there. Pages that still render
 * shortcode-era markup (single product, cart, checkout, account) keep them.
 *
 * Override with the `wub_shop_trim_woocommerce_styles` filter (return false to
 * keep every WooCommerce stylesheet).
 */
final class LegacyWooStyles {

	/**
	 * Handles enqueued through `woocommerce_enqueue_styles`.
	 *
	 * @var array<int, string>
	 */
	private const HANDLES = array( 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen' );

	/**
	 * Handle enqueued on `enqueue_block_assets` for block themes.
	 */
	private const BLOCK_THEME_HANDLE = 'woocommerce-blocktheme';

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_filter( 'woocommerce_enqueue_styles', array( $this, 'filter_styles' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'dequeue_block_theme_style' ), 100 );
	}

	/**
	 * Remove the legacy handles on pages that do not use them.
	 *
	 * @param mixed $styles Style definitions keyed by handle.
	 * @return mixed
	 */
	public function filter_styles( $styles ) {
		if ( ! is_array( $styles ) || ! $this->should_trim() ) {
			return $styles;
		}

		return array_diff_key( $styles, array_flip( self::HANDLES ) );
	}

	/**
	 * Remove the block theme compatibility sheet on pages that do not use it.
	 */
	public function dequeue_block_theme_style(): void {
		if ( $this->should_trim() ) {
			wp_dequeue_style( self::BLOCK_THEME_HANDLE );
		}
	}

	/**
	 * Whether the legacy sheets are dropped on this request.
	 */
	private function should_trim(): bool {
		return ! is_admin()
			&& ! $this->needs_legacy_styles()
			&& true === apply_filters( 'wub_shop_trim_woocommerce_styles', true );
	}

	/**
	 * Whether the current request renders shortcode-era WooCommerce markup.
	 */
	private function needs_legacy_styles(): bool {
		return ( function_exists( 'is_product' ) && is_product() )
			|| ( function_exists( 'is_cart' ) && is_cart() )
			|| ( function_exists( 'is_checkout' ) && is_checkout() )
			|| ( function_exists( 'is_account_page' ) && is_account_page() );
	}
}
