<?php
/**
 * Title: Storefront header tools
 * Slug: wub-shop/shop-tools
 * Inserter: no
 *
 * @package WubShop
 */

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}
?>
<!-- wp:group {"className":"wub-shop-tools","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group wub-shop-tools">
	<!-- wp:details {"className":"wub-product-search"} -->
	<details class="wp-block-details wub-product-search"><summary><?php esc_html_e( 'Search', 'wub-shop' ); ?></summary>
		<!-- wp:pattern {"slug":"woocommerce/product-search-form"} /-->
	</details>
	<!-- /wp:details -->
	<!-- wp:woocommerce/mini-cart {"miniCartIcon":"bag","className":"wub-header-cart"} /-->
</div>
<!-- /wp:group -->
