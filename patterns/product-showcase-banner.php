<?php
/**
 * Title: Products with portrait banner
 * Slug: wub-shop/product-showcase-banner
 * Categories: wub-shop-ecommerce
 * Description: New products in a slider beside a portrait banner slider. Add banner images in the block sidebar; without them the products fill the row.
 *
 * @package WubShop
 */

if ( ! function_exists( 'wc_get_page_permalink' ) ) {
	return;
}

$wub_shop_attrs = array(
	'align'    => 'wide',
	'heading'  => __( 'New in', 'wub-shop' ),
	'linkText' => __( 'View all', 'wub-shop' ),
	'order'    => 'date',
	'limit'    => 9,
	'columns'  => 3,
);
?>
<!-- wp:wub-shop/product-showcase-banner <?php echo wp_json_encode( $wub_shop_attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ); ?> /-->
