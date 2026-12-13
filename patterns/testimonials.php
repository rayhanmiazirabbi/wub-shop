<?php
/**
 * Title: Customer reviews
 * Slug: wub-shop/testimonials
 * Categories: wub-shop-ecommerce
 * Description: Quotes from real customers. Replace the placeholders with genuine reviews, with permission.
 *
 * @package WubShop
 */

?>
<!-- wp:group {"align":"wide","layout":{"type":"constrained","contentSize":"80rem"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}}} -->
<div class="wp-block-group alignwide" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
	<!-- wp:heading {"level":2} -->
	<h2 class="wp-block-heading"><?php esc_html_e( 'What customers say', 'wub-shop' ); ?></h2>
	<!-- /wp:heading -->
	<!-- wp:columns -->
	<div class="wp-block-columns">
		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:quote -->
			<blockquote class="wp-block-quote"><!-- wp:paragraph -->
				<p><?php esc_html_e( 'Paste a real customer review here.', 'wub-shop' ); ?></p>
				<!-- /wp:paragraph --><cite><?php esc_html_e( 'Customer name', 'wub-shop' ); ?></cite></blockquote>
			<!-- /wp:quote -->
		</div>
		<!-- /wp:column -->
		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:quote -->
			<blockquote class="wp-block-quote"><!-- wp:paragraph -->
				<p><?php esc_html_e( 'Paste a real customer review here.', 'wub-shop' ); ?></p>
				<!-- /wp:paragraph --><cite><?php esc_html_e( 'Customer name', 'wub-shop' ); ?></cite></blockquote>
			<!-- /wp:quote -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
