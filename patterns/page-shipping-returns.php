<?php
/**
 * Title: Shipping and returns
 * Slug: wub-shop/page-shipping-returns
 * Categories: wub-shop-pages
 * Description: Delivery and returns information. Also works as a synced pattern reused in product pages.
 *
 * @package WubShop
 */

?>
<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group">
	<!-- wp:heading {"level":1} -->
	<h1 class="wp-block-heading"><?php esc_html_e( 'Shipping and returns', 'wub-shop' ); ?></h1>
	<!-- /wp:heading -->
	<!-- wp:heading {"level":2} -->
	<h2 class="wp-block-heading"><?php esc_html_e( 'Shipping', 'wub-shop' ); ?></h2>
	<!-- /wp:heading -->
	<!-- wp:paragraph -->
	<p><?php esc_html_e( 'Describe where you ship, delivery times and costs.', 'wub-shop' ); ?></p>
	<!-- /wp:paragraph -->
	<!-- wp:heading {"level":2} -->
	<h2 class="wp-block-heading"><?php esc_html_e( 'Returns and refunds', 'wub-shop' ); ?></h2>
	<!-- /wp:heading -->
	<!-- wp:paragraph -->
	<p><?php esc_html_e( 'Describe how long customers have to return an item, its condition and how refunds are paid.', 'wub-shop' ); ?></p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
