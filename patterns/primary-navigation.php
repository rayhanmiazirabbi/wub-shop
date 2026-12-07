<?php
/**
 * Title: Primary navigation
 * Slug: wub-shop/primary-navigation
 * Inserter: no
 *
 * @package WubShop
 */

$wub_shop_navigation = array();
if ( function_exists( 'wc_get_page_permalink' ) ) {
	$wub_shop_navigation = array(
		array(
			'label' => __( 'Shop', 'wub-shop' ),
			'url'   => wc_get_page_permalink( 'shop' ),
		),
		array(
			'label' => __( 'Account', 'wub-shop' ),
			'url'   => wc_get_page_permalink( 'myaccount' ),
		),
	);
}
?>
<!-- wp:navigation {"overlayMenu":"mobile","icon":"menu","layout":{"type":"flex","justifyContent":"right"}} -->
<!-- wp:home-link /-->
<?php
foreach ( $wub_shop_navigation as $wub_shop_link ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Serializes and escapes block comment attributes.
	echo serialize_block(
		array(
			'blockName'    => 'core/navigation-link',
			'attrs'        => $wub_shop_link,
			'innerContent' => array(),
		)
	);
}
?>
<!-- /wp:navigation -->
