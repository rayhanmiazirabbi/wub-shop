<?php
/**
 * Drops storefront scripts that load but have nothing to do on the page.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Performance;

/**
 * Two script chains load on every storefront page without doing any work:
 *
 * - `woocommerce` (woocommerce.js) with `wc-jquery-blockui` and `wc-js-cookie`.
 *   It drives shortcode-era UI: catalogue ordering, the store notice, password
 *   toggles. Block output covers those itself (catalog-sorting has its own
 *   Interactivity module), so outside product, cart, checkout and account pages
 *   it only drags in render-blocking jQuery and jquery-migrate.
 * - `wub-engine-cart-extras`, queued by every mini-cart render. It needs the
 *   `wc/store/cart` data store, which only WooCommerce's React blocks (cart,
 *   checkout) register; the Interactivity API mini-cart does not. Without that
 *   store it gives up after a few retries, but its `wp-data` dependency has
 *   already pulled in React and about fifteen other scripts.
 *
 * Return false from the `wub_shop_trim_storefront_scripts` filter to keep them.
 */
final class StorefrontScripts {

	/**
	 * WooCommerce's shortcode-era frontend script and its helpers.
	 *
	 * @var array<int, string>
	 */
	public const LEGACY_HANDLES = array( 'woocommerce', 'wc-jquery-blockui', 'wc-js-cookie' );

	/**
	 * Script that only works once the block cart store exists.
	 */
	public const CART_EXTRAS = 'wub-engine-cart-extras';

	/**
	 * Script that registers the `wc/store/cart` data store.
	 */
	public const CART_STORE = 'wc-blocks-data-store';

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'trim_legacy' ), 100 );
		// Blocks queue scripts while rendering, so check just before footer scripts print (priority 20).
		add_action( 'wp_footer', array( $this, 'trim_cart_extras' ), 19 );
	}

	/**
	 * Dequeue woocommerce.js and its jQuery helpers on block-only pages.
	 */
	public function trim_legacy(): void {
		if ( ! $this->enabled() || $this->needs_legacy_script() ) {
			return;
		}
		foreach ( self::LEGACY_HANDLES as $handle ) {
			wp_dequeue_script( $handle );
		}
	}

	/**
	 * Dequeue cart extras when nothing on the page registers the cart store.
	 */
	public function trim_cart_extras(): void {
		if ( ! $this->enabled() || ! wp_script_is( self::CART_EXTRAS ) ) {
			return;
		}
		$scripts = wp_scripts();
		$deps    = array();
		foreach ( $scripts->registered as $handle => $dependency ) {
			$deps[ (string) $handle ] = array_map( 'strval', $dependency->deps );
		}
		if ( ! self::queue_loads( $scripts->queue, $deps, self::CART_STORE ) ) {
			wp_dequeue_script( self::CART_EXTRAS );
		}
	}

	/**
	 * Whether a queue, with its dependencies resolved, loads a handle.
	 *
	 * @param array<int, string>                $queue  Queued handles.
	 * @param array<string, array<int, string>> $deps   Dependencies keyed by handle.
	 * @param string                            $handle Handle to look for.
	 */
	public static function queue_loads( array $queue, array $deps, string $handle ): bool {
		$seen  = array();
		$stack = $queue;
		while ( array() !== $stack ) {
			$current = (string) array_pop( $stack );
			if ( $current === $handle ) {
				return true;
			}
			if ( isset( $seen[ $current ] ) ) {
				continue;
			}
			$seen[ $current ] = true;
			array_push( $stack, ...( $deps[ $current ] ?? array() ) );
		}
		return false;
	}

	/**
	 * Whether the trims are switched on.
	 */
	private function enabled(): bool {
		return ! is_admin() && true === apply_filters( 'wub_shop_trim_storefront_scripts', true );
	}

	/**
	 * Pages whose WooCommerce output still uses woocommerce.js.
	 */
	private function needs_legacy_script(): bool {
		return ( function_exists( 'is_product' ) && is_product() )
			|| ( function_exists( 'is_cart' ) && is_cart() )
			|| ( function_exists( 'is_checkout' ) && is_checkout() )
			|| ( function_exists( 'is_account_page' ) && is_account_page() );
	}
}
