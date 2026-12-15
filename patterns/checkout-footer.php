<?php
/**
 * Title: Checkout footer
 * Slug: wub-shop/checkout-footer
 * Inserter: no
 *
 * @package WubShop
 */

if ( ! function_exists( 'wc_get_cart_url' ) || ! \WubShop\Core\Options::get( 'checkout.focused' ) ) {
	?>
	<!-- wp:template-part {"slug":"footer"} /-->
	<?php
	return;
}

$wub_shop_privacy_link = get_the_privacy_policy_link();
if ( '' === $wub_shop_privacy_link ) {
	return;
}
?>
<!-- wp:html -->
<div class="wub-checkout-footer"><?php echo wp_kses_post( $wub_shop_privacy_link ); ?></div>
<!-- /wp:html -->
