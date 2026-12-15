<?php
/**
 * Title: Watch and shop
 * Slug: wub-shop/video-reel
 * Categories: wub-shop-ecommerce
 *
 * @package WubShop
 */

if ( ! function_exists( 'wc_get_product' ) ) {
	return;
}
?>
<!-- wp:group {"align":"wide","className":"wub-hide-if-empty"} -->
<div class="wp-block-group alignwide wub-hide-if-empty">
	<?php
	$wub_shop_header = WubShop\Layout\SectionHeader::markup( array( 'heading' => __( 'Watch and shop', 'wub-shop' ) ) );
	echo $wub_shop_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by SectionHeader.
	?>
	<!-- wp:wub-shop/video-reel /-->
</div>
<!-- /wp:group -->
