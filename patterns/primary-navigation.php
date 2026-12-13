<?php
/**
 * Title: Primary navigation
 * Slug: wub-shop/primary-navigation
 * Inserter: no
 *
 * @package WubShop
 */

/*
 * With WooCommerce, "Shop" is a mega menu showing the "Shop mega menu" part.
 * It falls back to a plain link when that part renders nothing.
 */
$wub_shop_navigation = array();
if ( function_exists( 'wc_get_page_permalink' ) ) {
	$wub_shop_navigation = array(
		array(
			'blockName' => 'wub-shop/mega-menu',
			'attrs'     => array(
				'label'    => __( 'Shop', 'wub-shop' ),
				'url'      => wc_get_page_permalink( 'shop' ),
				'menuSlug' => 'mega-menu-shop',
			),
		),
		array(
			'blockName' => 'core/navigation-link',
			'attrs'     => array(
				'label' => __( 'Account', 'wub-shop' ),
				'url'   => wc_get_page_permalink( 'myaccount' ),
			),
		),
	);
}
?>
<!-- wp:navigation {"overlayMenu":"mobile","icon":"menu","layout":{"type":"flex","justifyContent":"right"}} -->
<!-- wp:home-link /-->
<?php
foreach ( $wub_shop_navigation as $wub_shop_item ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Serializes and escapes block comment attributes.
	echo serialize_block( $wub_shop_item + array( 'innerContent' => array() ) );
}
?>
<!-- /wp:navigation -->
