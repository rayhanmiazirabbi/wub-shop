<?php
/**
 * Title: Featured products
 * Slug: wub-shop/featured-products
 * Categories: wub-shop-ecommerce
 * Description: Products marked as featured in your store. Needs WooCommerce.
 *
 * @package WubShop
 */

if ( ! function_exists( 'wc_get_page_permalink' ) ) {
	return;
}
?>
<!-- wp:group {"align":"wide","layout":{"type":"constrained","contentSize":"80rem"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}}} -->
<div class="wp-block-group alignwide" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
	<?php
	$wub_shop_section_header = WubShop\Layout\SectionHeader::markup(
		array(
			'eyebrow'   => __( 'Hand-picked', 'wub-shop' ),
			'heading'   => __( 'Featured products', 'wub-shop' ),
			'url'       => wc_get_page_permalink( 'shop' ),
			'link_text' => __( 'View all products', 'wub-shop' ),
		)
	);
	echo $wub_shop_section_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in SectionHeader::markup().
	?>
	<!-- wp:woocommerce/product-collection {"queryId":92,"query":{"inherit":false,"postType":"product","perPage":4,"pages":1,"offset":0,"order":"desc","orderBy":"date","isProductCollectionBlock":true,"woocommerceStockStatus":["instock","onbackorder"],"featured":true},"displayLayout":{"type":"flex","columns":4,"shrinkColumns":true},"tagName":"div"} -->
	<div class="wp-block-woocommerce-product-collection">
		<!-- wp:woocommerce/product-template -->
		<!-- wp:woocommerce/product-image {"imageSizing":"thumbnail","isDescendentOfQueryLoop":true,"aspectRatio":"1"} /-->
		<!-- wp:post-title {"level":3,"isLink":true,"fontSize":"medium","__woocommerceNamespace":"woocommerce/product-collection/product-title"} /-->
		<!-- wp:woocommerce/product-price {"isDescendentOfQueryLoop":true} /-->
		<!-- wp:woocommerce/product-button {"isDescendentOfQueryLoop":true,"fontSize":"small"} /-->
		<!-- /wp:woocommerce/product-template -->
	</div>
	<!-- /wp:woocommerce/product-collection -->
</div>
<!-- /wp:group -->
