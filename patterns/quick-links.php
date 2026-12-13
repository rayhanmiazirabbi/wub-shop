<?php
/**
 * Title: Shop shortcuts
 * Slug: wub-shop/quick-links
 * Categories: wub-shop-ecommerce
 *
 * @package WubShop
 */

if ( ! taxonomy_exists( 'product_cat' ) ) {
	return;
}
$wub_shop_terms = get_terms(
	array(
		'taxonomy' => 'product_cat',
		'parent'   => 0,
		'number'   => 10,
		'exclude'  => array( (int) get_option( 'default_product_cat' ) ),
	)
);
if ( ! is_array( $wub_shop_terms ) || ! $wub_shop_terms ) {
	return;
}
?>
<!-- wp:navigation {"align":"wide","overlayMenu":"never","className":"is-style-scroll-links"} -->
<?php
foreach ( $wub_shop_terms as $wub_shop_term ) {
	$wub_shop_url = get_term_link( $wub_shop_term );
	if ( is_string( $wub_shop_url ) ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped block comment attributes.
		echo get_comment_delimited_block_content(
			'core/navigation-link',
			array(
				'label' => wp_strip_all_tags( $wub_shop_term->name ),
				'url'   => esc_url_raw( $wub_shop_url ),
				'kind'  => 'taxonomy',
				'type'  => 'product_cat',
				'id'    => $wub_shop_term->term_id,
			),
			''
		);
	}
}
?>
<!-- /wp:navigation -->
