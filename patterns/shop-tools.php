<?php
/**
 * Title: Storefront header tools
 * Slug: wub-shop/shop-tools
 * Inserter: no
 *
 * @package WubShop
 */

use WubShop\Integrations\Switchers;

$wub_shop_switchers = '';
foreach ( array( 'language', 'currency' ) as $wub_shop_kind ) {
	if ( Switchers::placed_in( $wub_shop_kind, 'header' ) ) {
		$wub_shop_switchers .= '<!-- wp:wub-shop/' . $wub_shop_kind . '-switcher /-->';
	}
}

if ( ! class_exists( 'WooCommerce' ) && '' === $wub_shop_switchers ) {
	return;
}
?>
<!-- wp:group {"className":"wub-shop-tools","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group wub-shop-tools">
	<?php echo $wub_shop_switchers; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static block comments built above. ?>
	<?php if ( class_exists( 'WooCommerce' ) ) : ?>
	<!-- wp:search {"label":"<?php echo esc_attr_x( 'Search', 'product search', 'wub-shop' ); ?>","showLabel":false,"placeholder":"<?php esc_attr_e( 'Search products…', 'wub-shop' ); ?>","buttonUseIcon":true,"query":{"post_type":"product"},"className":"wub-desktop-search"} /-->
	<!-- wp:details {"className":"wub-product-search"} -->
	<details class="wp-block-details wub-product-search"><summary title="<?php echo esc_attr_x( 'Search', 'product search', 'wub-shop' ); ?>" aria-label="<?php echo esc_attr_x( 'Search', 'product search', 'wub-shop' ); ?>"><?php wub_shop_the_icon( 'search', array( 'size' => 20 ) ); ?><span class="screen-reader-text"><?php esc_html_e( 'Search', 'wub-shop' ); ?></span></summary>
		<!-- wp:pattern {"slug":"woocommerce/product-search-form"} /-->
	</details>
	<!-- /wp:details -->
	<!-- wp:wub-engine/wishlist-link /-->
	<!-- wp:wub-engine/compare-link /-->
	<!-- wp:woocommerce/mini-cart {"miniCartIcon":"bag","className":"wub-header-cart"} /-->
	<?php endif; ?>
	<!-- wp:wub-shop/dark-mode-toggle /-->
	<!-- wp:wub-shop/login-modal /-->
</div>
<!-- /wp:group -->
