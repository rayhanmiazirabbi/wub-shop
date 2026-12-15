<?php
/**
 * Title: Checkout header
 * Slug: wub-shop/checkout-header
 * Inserter: no
 *
 * @package WubShop
 */

if ( ! function_exists( 'wc_get_cart_url' ) || ! \WubShop\Core\Options::get( 'checkout.focused' ) ) {
	?>
	<!-- wp:template-part {"slug":"header"} /-->
	<?php
	return;
}
?>
<!-- wp:group {"className":"wub-checkout-header","layout":{"type":"constrained"}} -->
<div class="wp-block-group wub-checkout-header">
	<!-- wp:group {"align":"wide","layout":{"type":"flex","justifyContent":"space-between"}} -->
	<div class="wp-block-group alignwide">
		<!-- wp:site-title {"level":0} /-->
		<!-- wp:html -->
		<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Back to cart', 'wub-shop' ); ?></a>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
