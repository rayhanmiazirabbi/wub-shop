<?php
/**
 * Title: Product tabs
 * Slug: wub-shop/product-tabs
 * Categories: wub-shop-ecommerce
 * Description: Products in tabs, one per category, tag or attribute value (e.g. skin type). Needs WooCommerce.
 *
 * @package WubShop
 */

if ( ! function_exists( 'wc_get_page_permalink' ) ) {
	return;
}
?>
<!-- wp:group {"align":"wide","className":"wub-hide-if-empty","layout":{"type":"constrained","contentSize":"100%"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}}} -->
<div class="wp-block-group alignwide wub-hide-if-empty" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
	<?php
	$wub_shop_section_header = WubShop\Layout\SectionHeader::markup(
		array(
			'eyebrow' => __( 'Explore the range', 'wub-shop' ),
			'heading' => __( 'Find your favourites', 'wub-shop' ),
		)
	);
	echo $wub_shop_section_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in SectionHeader::markup().
	?>
	<!-- wp:wub-shop/product-tabs /-->
</div>
<!-- /wp:group -->
