<?php
/**
 * Title: Shop by brand
 * Slug: wub-shop/brand-logos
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
	$wub_shop_header = WubShop\Layout\SectionHeader::markup( array( 'heading' => __( 'Shop by brand', 'wub-shop' ) ) );
	echo $wub_shop_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by SectionHeader.
	?>
	<!-- wp:wub-shop/brand-logos /-->
</div>
<!-- /wp:group -->
