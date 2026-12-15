<?php
/**
 * Title: Product showcase
 * Slug: wub-shop/product-showcase
 * Categories: wub-shop-ecommerce
 * Description: Best-selling products in a slider with a heading and a link to the shop. Pick products, categories or tags in the block sidebar.
 *
 * @package WubShop
 */

if ( ! function_exists( 'wc_get_page_permalink' ) ) {
	return;
}

$wub_shop_attrs = array(
	'align'    => 'wide',
	'heading'  => __( 'Bestsellers', 'wub-shop' ),
	'linkText' => __( 'View all', 'wub-shop' ),
	'order'    => 'popularity',
	'limit'    => 10,
);
?>
<!-- wp:wub-shop/product-showcase <?php echo wp_json_encode( $wub_shop_attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ); ?> /-->
