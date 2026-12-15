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

$wub_shop_cart_count = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
$wub_shop_nav_js     = <<<'JS'
( function () {
	// Open the cart drawer when the header Mini-Cart button exists (drawer on, not the cart/checkout page).
	var cartLink = document.querySelector( '.wub-mobile-shop-nav a[data-wub-nav-cart]' );
	if ( cartLink ) {
		cartLink.addEventListener( 'click', function ( e ) {
			var open = document.querySelector( '.wub-header-cart button.wc-block-mini-cart__button' );
			if ( open && ! e.metaKey && ! e.ctrlKey && ! e.shiftKey ) {
				e.preventDefault();
				open.click();
			}
		} );
	}
	var badge = document.querySelector( '[data-wub-nav-cart-count]' );
	if ( ! badge || ! window.fetch ) {
		return;
	}
	var url = __WUB_URL__;
	function set( n ) {
		badge.textContent = n > 99 ? '99+' : String( n );
		badge.hidden = n < 1;
	}
	function refresh() {
		fetch( url, { credentials: 'same-origin', headers: { Accept: 'application/json' } } )
			.then( function ( r ) { return r.ok ? r.json() : null; } )
			.then( function ( c ) { if ( c && typeof c.items_count === 'number' ) { set( c.items_count ); } } )
			.catch( function () {} );
	}
	[ 'wc-blocks_added_to_cart', 'wc-blocks_removed_from_cart', 'wc-blocks_cart_updated' ].forEach( function ( e ) {
		document.body.addEventListener( e, refresh );
	} );
	window.addEventListener( 'storage', function ( e ) { if ( e.key && e.key.indexOf( 'wc-blocks_mini_cart' ) === 0 ) { refresh(); } } );
	window.addEventListener( 'pageshow', function ( e ) { if ( e.persisted ) { refresh(); } } );
	if ( window.jQuery ) { window.jQuery( document.body ).on( 'added_to_cart removed_from_cart updated_cart_totals', refresh ); }
}() );
JS;
wp_register_script( 'wub-shop-mobile-nav', false, array(), WUB_SHOP_VERSION, array( 'in_footer' => true ) );
wp_enqueue_script( 'wub-shop-mobile-nav' );
wp_add_inline_script( 'wub-shop-mobile-nav', str_replace( '__WUB_URL__', wp_json_encode( esc_url_raw( rest_url( 'wc/store/v1/cart' ) ) ), $wub_shop_nav_js ) );
?>
<!-- wp:html -->
<nav class="wub-mobile-shop-nav" aria-label="<?php esc_attr_e( 'Shop shortcuts', 'wub-shop' ); ?>">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php wub_shop_the_icon( 'home', array( 'size' => 20 ) ); ?><?php esc_html_e( 'Home', 'wub-shop' ); ?></a>
	<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php wub_shop_the_icon( 'grid', array( 'size' => 20 ) ); ?><?php esc_html_e( 'Shop', 'wub-shop' ); ?></a>
	<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php wub_shop_the_icon( 'user', array( 'size' => 20 ) ); ?><?php echo esc_html( is_user_logged_in() ? __( 'My account', 'wub-shop' ) : __( 'Sign in', 'wub-shop' ) ); ?></a>
	<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-wub-nav-cart><?php wub_shop_the_icon( 'bag', array( 'size' => 20 ) ); ?><?php esc_html_e( 'Cart', 'wub-shop' ); ?><span class="wub-mobile-shop-nav__count" data-wub-nav-cart-count<?php echo $wub_shop_cart_count > 0 ? '' : ' hidden'; ?>><?php echo esc_html( (string) $wub_shop_cart_count ); ?></span></a>
</nav>
<!-- /wp:html -->
