<?php
/**
 * Title: Deal spotlight
 * Slug: wub-shop/deal-spotlight
 * Categories: wub-shop-ecommerce
 * Description: The on-sale product whose sale ends soonest, with its real saving and a countdown to the scheduled sale end. Hidden when nothing is on sale.
 *
 * @package WubShop
 */

if ( ! function_exists( 'wc_get_page_permalink' ) ) {
	return;
}

$wub_shop_attrs = array(
	'align'   => 'wide',
	'eyebrow' => __( 'Featured offer', 'wub-shop' ),
);
?>
<!-- wp:wub-shop/deal-spotlight <?php echo wp_json_encode( $wub_shop_attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ); ?> /-->
