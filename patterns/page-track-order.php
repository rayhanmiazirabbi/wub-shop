<?php
/**
 * Title: Track order page
 * Slug: wub-shop/page-track-order
 * Categories: wub-shop-pages
 * Description: Order tracking form from WooCommerce. Needs WooCommerce.
 *
 * @package WubShop
 */

if ( ! function_exists( 'wc_get_page_permalink' ) ) {
	return;
}
?>
<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group">
	<!-- wp:heading {"level":1} -->
	<h1 class="wp-block-heading"><?php esc_html_e( 'Track your order', 'wub-shop' ); ?></h1>
	<!-- /wp:heading -->
	<!-- wp:paragraph -->
	<p><?php esc_html_e( 'Enter the order number from your confirmation email and the billing email used for the order.', 'wub-shop' ); ?></p>
	<!-- /wp:paragraph -->
	<!-- wp:shortcode -->
	[woocommerce_order_tracking]
	<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
