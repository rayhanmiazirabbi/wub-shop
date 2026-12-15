<?php
/**
 * Title: Catalogue with product filters
 * Slug: wub-shop/catalogue
 * Inserter: no
 *
 * @package WubShop
 */

$wub_shop_view     = \WubShop\WooCommerce\Storefront::catalogue_view();
$wub_shop_columns  = (int) \WubShop\Core\Options::get( 'shop.columns' );
$wub_shop_per_page = (int) \WubShop\Core\Options::get( 'shop.per_page' );
?>
<!-- wp:group {"align":"wide","className":"wub-catalogue-layout","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide wub-catalogue-layout">
	<!-- wp:woocommerce/product-filters -->
	<div class="wp-block-woocommerce-product-filters wc-block-product-filters">
		<!-- wp:heading -->
		<h2 class="wp-block-heading"><?php esc_html_e( 'Filters', 'wub-shop' ); ?></h2>
		<!-- /wp:heading -->
		<!-- wp:woocommerce/product-filter-active -->
		<div class="wp-block-woocommerce-product-filter-active">
			<!-- wp:woocommerce/product-filter-removable-chips -->
			<div class="wp-block-woocommerce-product-filter-removable-chips wc-block-product-filter-removable-chips"></div>
			<!-- /wp:woocommerce/product-filter-removable-chips -->
			<!-- wp:woocommerce/product-filter-clear-button -->
			<!-- wp:buttons {"layout":{"type":"flex","verticalAlignment":"stretched"}} -->
			<div class="wp-block-buttons"><!-- wp:button {"className":"wc-block-product-filter-clear-button is-style-outline"} -->
			<div class="wp-block-button wc-block-product-filter-clear-button is-style-outline"><a class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Clear filters', 'wub-shop' ); ?></a></div>
			<!-- /wp:button --></div>
			<!-- /wp:buttons -->
			<!-- /wp:woocommerce/product-filter-clear-button -->
		</div>
		<!-- /wp:woocommerce/product-filter-active -->
		<!-- wp:woocommerce/product-filter-price -->
		<div class="wp-block-woocommerce-product-filter-price">
			<!-- wp:heading {"level":3} -->
			<h3 class="wp-block-heading"><?php esc_html_e( 'Price', 'wub-shop' ); ?></h3>
			<!-- /wp:heading -->
			<!-- wp:woocommerce/product-filter-price-slider {"showInputFields":true} -->
			<div class="wp-block-woocommerce-product-filter-price-slider wc-block-product-filter-price-slider"></div>
			<!-- /wp:woocommerce/product-filter-price-slider -->
		</div>
		<!-- /wp:woocommerce/product-filter-price -->
		<!-- wp:woocommerce/product-filter-taxonomy {"taxonomy":"product_cat"} -->
		<div class="wp-block-woocommerce-product-filter-taxonomy">
			<!-- wp:heading {"level":3} -->
			<h3 class="wp-block-heading"><?php esc_html_e( 'Categories', 'wub-shop' ); ?></h3>
			<!-- /wp:heading -->
			<!-- wp:woocommerce/product-filter-checkbox-list -->
			<div class="wp-block-woocommerce-product-filter-checkbox-list wc-block-product-filter-checkbox-list"></div>
			<!-- /wp:woocommerce/product-filter-checkbox-list -->
		</div>
		<!-- /wp:woocommerce/product-filter-taxonomy -->
		<!-- wp:woocommerce/product-filter-status -->
		<div class="wp-block-woocommerce-product-filter-status">
			<!-- wp:heading {"level":3} -->
			<h3 class="wp-block-heading"><?php esc_html_e( 'Availability', 'wub-shop' ); ?></h3>
			<!-- /wp:heading -->
			<!-- wp:woocommerce/product-filter-checkbox-list -->
			<div class="wp-block-woocommerce-product-filter-checkbox-list wc-block-product-filter-checkbox-list"></div>
			<!-- /wp:woocommerce/product-filter-checkbox-list -->
		</div>
		<!-- /wp:woocommerce/product-filter-status -->
	</div>
	<!-- /wp:woocommerce/product-filters -->
	<!-- wp:group {"className":"wub-catalogue-results","layout":{"type":"default"}} -->
	<div class="wp-block-group wub-catalogue-results">
		<!-- wp:group {"className":"wub-catalogue-toolbar","layout":{"type":"flex","justifyContent":"space-between"}} -->
		<div class="wp-block-group wub-catalogue-toolbar">
			<!-- wp:woocommerce/product-results-count /-->
			<!-- wp:woocommerce/catalog-sorting /-->
			<!-- wp:html -->
			<nav class="wub-catalogue-views" aria-label="<?php esc_attr_e( 'Product layout', 'wub-shop' ); ?>">
				<a href="<?php echo esc_url( add_query_arg( 'wub_view', 'grid' ) ); ?>" aria-current="<?php echo 'grid' === $wub_shop_view ? 'true' : 'false'; ?>"><?php esc_html_e( 'Grid', 'wub-shop' ); ?></a>
				<a href="<?php echo esc_url( add_query_arg( 'wub_view', 'list' ) ); ?>" aria-current="<?php echo 'list' === $wub_shop_view ? 'true' : 'false'; ?>"><?php esc_html_e( 'List', 'wub-shop' ); ?></a>
			</nav>
			<!-- /wp:html -->
		</div>
		<!-- /wp:group -->
		<!-- wp:heading {"className":"screen-reader-text"} -->
		<h2 class="wp-block-heading screen-reader-text"><?php esc_html_e( 'Products', 'wub-shop' ); ?></h2>
		<!-- /wp:heading -->
		<!-- wp:woocommerce/product-collection {"queryId":0,"query":{"inherit":true,"postType":"product","perPage":<?php echo (int) $wub_shop_per_page; ?>,"isProductCollectionBlock":true,"woocommerceStockStatus":["instock","outofstock","onbackorder"]},"displayLayout":{"type":"flex","columns":<?php echo (int) $wub_shop_columns; ?>,"shrinkColumns":true},"queryContextIncludes":["collection"],"tagName":"div"} -->
		<div class="wp-block-woocommerce-product-collection">
			<!-- wp:woocommerce/product-template -->
			<!-- wp:woocommerce/product-image {"imageSizing":"thumbnail","isDescendentOfQueryLoop":true,"aspectRatio":"1","className":"wub-catalogue-image"} /-->
			<!-- wp:post-title {"level":3,"isLink":true,"fontSize":"medium","__woocommerceNamespace":"woocommerce/product-collection/product-title"} /-->
			<!-- wp:woocommerce/product-price {"isDescendentOfQueryLoop":true} /-->
			<!-- wp:woocommerce/product-stock-indicator /-->
			<!-- wp:woocommerce/product-button {"isDescendentOfQueryLoop":true,"fontSize":"small"} /-->
			<!-- /wp:woocommerce/product-template -->
			<!-- wp:query-pagination {"layout":{"type":"flex","justifyContent":"center"}} -->
			<!-- wp:query-pagination-previous /-->
			<!-- wp:query-pagination-numbers /-->
			<!-- wp:query-pagination-next /-->
			<!-- /wp:query-pagination -->
			<!-- wp:woocommerce/product-collection-no-results -->
			<!-- wp:pattern {"slug":"wub-shop/no-products"} /-->
			<!-- /wp:woocommerce/product-collection-no-results -->
		</div>
		<!-- /wp:woocommerce/product-collection -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
