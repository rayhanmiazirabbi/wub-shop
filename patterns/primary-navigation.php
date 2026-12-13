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
	);
	$wub_shop_links      = array(
		__( 'New arrivals', 'wub-shop' ) => add_query_arg( 'orderby', 'date', wc_get_page_permalink( 'shop' ) ),
		__( 'Best sellers', 'wub-shop' ) => add_query_arg( 'orderby', 'popularity', wc_get_page_permalink( 'shop' ) ),
	);
	foreach ( $wub_shop_links as $wub_shop_label => $wub_shop_url ) {
		$wub_shop_navigation[] = array(
			'blockName' => 'core/navigation-link',
			'attrs'     => array(
				'label'     => $wub_shop_label,
				'url'       => $wub_shop_url,
				'className' => 'wub-nav-chip',
			),
		);
	}
	$wub_shop_terms = get_terms(
		array(
			'taxonomy' => 'product_cat',
			'parent'   => 0,
			'number'   => 6,
			'exclude'  => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	foreach ( is_array( $wub_shop_terms ) ? $wub_shop_terms : array() as $wub_shop_term ) {
		$wub_shop_url = get_term_link( $wub_shop_term );
		if ( is_string( $wub_shop_url ) ) {
			$wub_shop_navigation[] = array(
				'blockName' => 'core/navigation-link',
				'attrs'     => array(
					'label' => wp_strip_all_tags( $wub_shop_term->name ),
					'url'   => $wub_shop_url,
					'kind'  => 'taxonomy',
					'type'  => 'product_cat',
					'id'    => $wub_shop_term->term_id,
				),
			);
		}
	}
	$wub_shop_navigation[] = array(
		'blockName' => 'core/navigation-link',
		'attrs'     => array(
			'label' => __( 'Account', 'wub-shop' ),
			'url'   => wc_get_page_permalink( 'myaccount' ),
		),
	);
}
?>
<!-- wp:navigation {"overlayMenu":"mobile","icon":"menu","layout":{"type":"flex","justifyContent":"left"}} -->
<!-- wp:home-link /-->
<?php
foreach ( $wub_shop_navigation as $wub_shop_item ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Serializes and escapes block comment attributes.
	echo serialize_block( $wub_shop_item + array( 'innerContent' => array() ) );
}
?>
<!-- /wp:navigation -->
