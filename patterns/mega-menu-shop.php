<?php
/**
 * Title: Shop mega menu
 * Slug: wub-shop/mega-menu-shop
 * Categories: header
 * Block Types: core/template-part/wub-mega-menu
 * Description: Product categories, newest in-stock products and a link to the full catalogue.
 *
 * Every item comes from live store data: categories with products, the three
 * newest in-stock products, and the configured Shop page.
 *
 * @package WubShop
 */

if ( ! function_exists( 'wc_get_page_permalink' ) ) {
	return;
}
?>
<!-- wp:columns {"className":"wub-mega-menu-shop","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|50"}}}} -->
<div class="wp-block-columns wub-mega-menu-shop">
	<!-- wp:column {"width":"25%"} -->
	<div class="wp-block-column" style="flex-basis:25%">
		<!-- wp:paragraph {"className":"wub-mega-menu__heading"} -->
		<p class="wub-mega-menu__heading"><?php esc_html_e( 'Categories', 'wub-shop' ); ?></p>
		<!-- /wp:paragraph -->
		<!-- wp:woocommerce/product-categories {"hasCount":false,"hasEmpty":false,"isHierarchical":false} /-->
	</div>
	<!-- /wp:column -->
	<!-- wp:column {"width":"50%"} -->
	<div class="wp-block-column" style="flex-basis:50%">
		<!-- wp:paragraph {"className":"wub-mega-menu__heading"} -->
		<p class="wub-mega-menu__heading"><?php esc_html_e( 'New arrivals', 'wub-shop' ); ?></p>
		<!-- /wp:paragraph -->
		<!-- wp:woocommerce/product-collection {"queryId":91,"query":{"inherit":false,"postType":"product","perPage":3,"pages":1,"offset":0,"order":"desc","orderBy":"date","isProductCollectionBlock":true,"woocommerceStockStatus":["instock"]},"displayLayout":{"type":"flex","columns":3,"shrinkColumns":true},"tagName":"div","className":"wub-mega-menu-products"} -->
		<div class="wp-block-woocommerce-product-collection wub-mega-menu-products">
			<!-- wp:woocommerce/product-template -->
			<!-- wp:woocommerce/product-image {"imageSizing":"thumbnail","isDescendentOfQueryLoop":true,"aspectRatio":"1","showSaleBadge":false} /-->
			<!-- wp:post-title {"level":0,"isLink":true,"fontSize":"small","__woocommerceNamespace":"woocommerce/product-collection/product-title"} /-->
			<!-- wp:woocommerce/product-price {"isDescendentOfQueryLoop":true,"fontSize":"small"} /-->
			<!-- /wp:woocommerce/product-template -->
		</div>
		<!-- /wp:woocommerce/product-collection -->
	</div>
	<!-- /wp:column -->
	<!-- wp:column {"width":"25%"} -->
	<div class="wp-block-column" style="flex-basis:25%">
		<!-- wp:group {"className":"wub-mega-menu-promo","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40","right":"var:preset|spacing|40"}},"border":{"radius":"var:custom|radius|md"}},"backgroundColor":"base-2","layout":{"type":"flex","orientation":"vertical"}} -->
		<div class="wp-block-group wub-mega-menu-promo has-base-2-background-color has-background" style="border-radius:var(--wp--custom--radius--md);padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
			<!-- wp:paragraph {"className":"wub-mega-menu__heading"} -->
			<p class="wub-mega-menu__heading"><?php esc_html_e( 'Browse everything', 'wub-shop' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph -->
			<p><?php esc_html_e( 'See the full catalogue with filters for price, category and availability.', 'wub-shop' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:buttons -->
			<div class="wp-block-buttons">
				<!-- wp:button {"fontSize":"small"} -->
				<div class="wp-block-button has-custom-font-size has-small-font-size"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Shop all', 'wub-shop' ); ?></a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:column -->
</div>
<!-- /wp:columns -->
