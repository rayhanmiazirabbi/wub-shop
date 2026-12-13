<?php
/**
 * Title: Review highlights
 * Slug: wub-shop/review-highlights
 * Categories: wub-shop-ecommerce
 * Description: Recent approved product reviews with your store's real average rating. Hidden until a review matches. Needs WooCommerce.
 *
 * @package WubShop
 */

if ( ! function_exists( 'wc_get_page_permalink' ) ) {
	return;
}
?>
<!-- wp:group {"align":"wide","className":"wub-hide-if-empty","layout":{"type":"constrained","contentSize":"80rem"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}}} -->
<div class="wp-block-group alignwide wub-hide-if-empty" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
	<?php
	$wub_shop_section_header = WubShop\Layout\SectionHeader::markup(
		array(
			'eyebrow' => __( 'Reviews', 'wub-shop' ),
			'heading' => __( 'What customers say', 'wub-shop' ),
		)
	);
	echo $wub_shop_section_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in SectionHeader::markup().
	?>
	<!-- wp:wub-shop/review-highlights /-->
</div>
<!-- /wp:group -->
