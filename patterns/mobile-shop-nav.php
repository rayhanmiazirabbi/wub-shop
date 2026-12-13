<?php
/**
 * Title: Mobile storefront navigation
 * Slug: wub-shop/mobile-shop-nav
 * Inserter: no
 *
 * @package WubShop
 */

if ( ! function_exists( 'wc_get_page_permalink' ) ) {
	return;
}
?>
<!-- wp:html -->
<nav class="wub-mobile-shop-nav" aria-label="<?php esc_attr_e( 'Shop shortcuts', 'wub-shop' ); ?>">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php wub_shop_the_icon( 'home', array( 'size' => 20 ) ); ?><?php esc_html_e( 'Home', 'wub-shop' ); ?></a>
	<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php wub_shop_the_icon( 'grid', array( 'size' => 20 ) ); ?><?php esc_html_e( 'Shop', 'wub-shop' ); ?></a>
	<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php wub_shop_the_icon( 'user', array( 'size' => 20 ) ); ?><?php echo esc_html( is_user_logged_in() ? __( 'My account', 'wub-shop' ) : __( 'Sign in', 'wub-shop' ) ); ?></a>
	<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php wub_shop_the_icon( 'bag', array( 'size' => 20 ) ); ?><?php esc_html_e( 'Cart', 'wub-shop' ); ?></a>
</nav>
<!-- /wp:html -->
