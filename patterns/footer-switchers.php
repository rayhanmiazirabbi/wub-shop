<?php
/**
 * Title: Footer language and currency switchers
 * Slug: wub-shop/footer-switchers
 * Inserter: no
 *
 * Renders the switcher blocks only when the Integrations options place them in the footer.
 *
 * @package WubShop
 */

use WubShop\Integrations\Switchers;

$wub_shop_blocks = '';
foreach ( array( 'language', 'currency' ) as $wub_shop_kind ) {
	if ( Switchers::placed_in( $wub_shop_kind, 'footer' ) ) {
		$wub_shop_blocks .= '<!-- wp:wub-shop/' . $wub_shop_kind . '-switcher /-->';
	}
}

if ( '' === $wub_shop_blocks ) {
	return;
}
?>
<!-- wp:group {"layout":{"type":"flex","flexWrap":"wrap"}} -->
<div class="wp-block-group">
	<?php echo $wub_shop_blocks; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static block comments built above. ?>
</div>
<!-- /wp:group -->
