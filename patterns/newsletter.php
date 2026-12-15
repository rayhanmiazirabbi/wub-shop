<?php
/**
 * Title: Newsletter signup
 * Slug: wub-shop/newsletter
 * Categories: wub-shop-ecommerce
 * Description: A heading and text above your newsletter form. Add your provider's form block below.
 *
 * @package WubShop
 */

?>
<!-- wp:group {"align":"full","backgroundColor":"contrast","textColor":"base","layout":{"type":"constrained","contentSize":"40rem"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}}} -->
<div class="wp-block-group alignfull has-base-color has-contrast-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
	<!-- wp:heading {"textAlign":"center","level":2} -->
	<h2 class="wp-block-heading has-text-align-center"><?php esc_html_e( 'Stay in touch', 'wub-shop' ); ?></h2>
	<!-- /wp:heading -->
	<!-- wp:paragraph {"align":"center"} -->
	<p class="has-text-align-center"><?php esc_html_e( 'Tell visitors what they will receive and how often.', 'wub-shop' ); ?></p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
