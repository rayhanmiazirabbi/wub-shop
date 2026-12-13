<?php
/**
 * Title: Category grid
 * Slug: wub-shop/category-grid
 * Categories: wub-shop-ecommerce
 * Description: Shop categories from your store, with counts. Needs WooCommerce.
 *
 * @package WubShop
 */

if ( ! function_exists( 'wc_get_page_permalink' ) ) {
	return;
}
?>
<!-- wp:group {"align":"wide","layout":{"type":"constrained","contentSize":"80rem"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}}} -->
<div class="wp-block-group alignwide" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
	<!-- wp:heading {"level":2} -->
	<h2 class="wp-block-heading"><?php esc_html_e( 'Shop by category', 'wub-shop' ); ?></h2>
	<!-- /wp:heading -->
	<!-- wp:woocommerce/product-categories {"hasCount":true,"hasEmpty":false,"isHierarchical":false,"className":"wub-category-grid"} /-->
</div>
<!-- /wp:group -->
