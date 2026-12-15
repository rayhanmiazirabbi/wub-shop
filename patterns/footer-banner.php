<?php
/**
 * Title: Footer store banner
 * Slug: wub-shop/footer-banner
 * Inserter: no
 *
 * @package WubShop
 */

$wub_shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
?>
<!-- wp:group {"align":"wide","className":"wub-footer-banner","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
<div class="wp-block-group alignwide wub-footer-banner">
	<!-- wp:group {"layout":{"type":"default"}} -->
	<div class="wp-block-group">
		<!-- wp:heading {"level":2,"className":"wub-footer-banner__heading"} -->
		<h2 class="wp-block-heading wub-footer-banner__heading"><?php esc_html_e( 'Explore our latest arrivals', 'wub-shop' ); ?></h2>
		<!-- /wp:heading -->
		<!-- wp:paragraph {"className":"wub-footer-banner__text"} -->
		<p class="wub-footer-banner__text"><?php esc_html_e( 'Curated essentials, new drops, and seasonal favourites.', 'wub-shop' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
	<!-- wp:buttons {"className":"wub-footer-banner__cta"} -->
	<div class="wp-block-buttons wub-footer-banner__cta">
		<!-- wp:button -->
		<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $wub_shop_url ); ?>"><?php esc_html_e( 'Shop now →', 'wub-shop' ); ?></a></div>
		<!-- /wp:button -->
	</div>
	<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
