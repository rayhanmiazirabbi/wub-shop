<?php
/**
 * Keeps the header cart icon on the Cart page.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

/**
 * WooCommerce swaps the Mini-Cart block for an invisible placeholder on the
 * cart and checkout pages. The icon then vanishes and the header shifts. On the
 * cart page the theme prints the same icon as a link to the cart instead, with
 * the item count taken from the real cart (the cart summary script keeps it in
 * step when quantities change).
 */
final class CartHeader {

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_filter( 'render_block_woocommerce/mini-cart', array( $this, 'keep_icon' ), 20 );
	}

	/**
	 * Replace WooCommerce's hidden cart placeholder with a visible link.
	 *
	 * @param string $content Mini-Cart block output.
	 */
	public function keep_icon( string $content ): string {
		if ( ! is_cart() || ! str_contains( $content, 'visibility:hidden' ) || ! str_contains( $content, 'wc-block-mini-cart__button' ) ) {
			return $content;
		}

		$count = function_exists( 'WC' ) ? (int) WC()->cart->get_cart_contents_count() : 0;
		/* translators: %d: number of items in the cart. */
		$label = $count > 0 ? sprintf( _n( 'Cart, %d item', 'Cart, %d items', $count, 'wub-shop' ), $count ) : __( 'Cart', 'wub-shop' );

		$root = new \WP_HTML_Tag_Processor( $content );
		if ( ! $root->next_tag() ) {
			return $content;
		}
		$root->remove_attribute( 'style' );
		$root->remove_attribute( 'aria-hidden' );
		$root->add_class( 'wub-header-cart--current' );
		$html = $root->get_updated_html();

		// Badge: show the real count, hidden when the cart is empty.
		$html = (string) preg_replace(
			'#<span class="wc-block-mini-cart__badge"[^>]*></span>#',
			sprintf(
				'<span class="wc-block-mini-cart__badge" data-wub-cart-count%s>%d</span>',
				$count > 0 ? '' : ' hidden',
				$count
			),
			$html,
			1
		);

		// Button to link: same classes and inner markup (icon, badge), pointing at the cart.
		return (string) preg_replace_callback(
			'#<button class="wc-block-mini-cart__button"[^>]*>(.*?)</button>#s',
			static fn( array $m ): string => sprintf(
				'<a class="wc-block-mini-cart__button" href="%1$s" aria-current="page" aria-label="%2$s" data-wub-cart-label>%3$s</a>',
				esc_url( wc_get_cart_url() ),
				esc_attr( $label ),
				$m[1]
			),
			$html,
			1
		);
	}
}
