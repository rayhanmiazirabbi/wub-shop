<?php
/**
 * Title: About page
 * Slug: wub-shop/page-about
 * Categories: wub-shop-pages
 * Description: Your story, values and a call to action.
 *
 * @package WubShop
 */

?>
<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group">
	<!-- wp:heading {"level":1} -->
	<h1 class="wp-block-heading"><?php esc_html_e( 'About us', 'wub-shop' ); ?></h1>
	<!-- /wp:heading -->
	<!-- wp:paragraph {"fontSize":"large"} -->
	<p class="has-large-font-size"><?php esc_html_e( 'Tell the story of your store: who you are and why you started.', 'wub-shop' ); ?></p>
	<!-- /wp:paragraph -->
	<!-- wp:heading {"level":2} -->
	<h2 class="wp-block-heading"><?php esc_html_e( 'What we stand for', 'wub-shop' ); ?></h2>
	<!-- /wp:heading -->
	<!-- wp:list -->
	<ul class="wp-block-list"><!-- wp:list-item -->
		<li><?php esc_html_e( 'Add a value of your business.', 'wub-shop' ); ?></li>
		<!-- /wp:list-item --><!-- wp:list-item -->
		<li><?php esc_html_e( 'Add another value.', 'wub-shop' ); ?></li>
		<!-- /wp:list-item --></ul>
	<!-- /wp:list -->
	<!-- wp:buttons -->
	<div class="wp-block-buttons">
		<!-- wp:button -->
		<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ); ?>"><?php esc_html_e( 'Browse the shop', 'wub-shop' ); ?></a></div>
		<!-- /wp:button -->
	</div>
	<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
