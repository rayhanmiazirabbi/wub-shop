<?php
/**
 * Title: Category grid
 * Slug: wub-shop/category-grid
 * Categories: wub-shop-ecommerce
 * Description: Category cards from your store, with images and real product counts. Needs WooCommerce.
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
			'eyebrow'   => __( 'Collections', 'wub-shop' ),
			'heading'   => __( 'Shop by category', 'wub-shop' ),
			'url'       => wc_get_page_permalink( 'shop' ),
			'link_text' => __( 'Shop all', 'wub-shop' ),
		)
	);
	echo $wub_shop_section_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in SectionHeader::markup().
	?>
	<!-- wp:wub-shop/category-cards {"columns":4,"limit":12,"className":"wub-collection-grid"} /-->
</div>
<!-- /wp:group -->
