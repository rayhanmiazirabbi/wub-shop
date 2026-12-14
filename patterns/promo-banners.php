<?php
/**
 * Title: Promo banners
 * Slug: wub-shop/promo-banners
 * Categories: wub-shop-ecommerce
 * Description: A large promotional tile with two smaller ones beside it. Add images and links in the block sidebar.
 *
 * @package WubShop
 */

if ( ! function_exists( 'wc_get_page_permalink' ) ) {
	return;
}

$wub_shop_shop  = wc_get_page_permalink( 'shop' );
$wub_shop_attrs = array(
	'align'  => 'wide',
	'layout' => '1-2',
	'items'  => array(
		array(
			'url'     => $wub_shop_shop,
			'eyebrow' => __( 'New season', 'wub-shop' ),
			'heading' => __( 'Fresh arrivals are here', 'wub-shop' ),
			'text'    => __( 'Discover the latest additions to the store.', 'wub-shop' ),
			'button'  => __( 'Shop new in', 'wub-shop' ),
			'color'   => 'accent',
		),
		array(
			'url'     => $wub_shop_shop,
			'heading' => __( 'Gift ideas', 'wub-shop' ),
			'button'  => __( 'Explore', 'wub-shop' ),
			'color'   => 'base-2',
		),
		array(
			'url'     => $wub_shop_shop,
			'heading' => __( 'Bestsellers', 'wub-shop' ),
			'button'  => __( 'See favourites', 'wub-shop' ),
			'color'   => 'contrast',
		),
	),
);
?>
<!-- wp:wub-shop/promo-banners <?php echo wp_json_encode( $wub_shop_attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ); ?> /-->
