<?php
/**
 * Title: Legal page
 * Slug: wub-shop/page-legal
 * Categories: wub-shop-pages
 * Description: Long-form policy layout with contents list and last-updated date. Add your policy text; have it reviewed for your jurisdiction.
 *
 * @package WubShop
 */

?>
<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group">
	<!-- wp:heading {"level":1} -->
	<h1 class="wp-block-heading"><?php esc_html_e( 'Policy title', 'wub-shop' ); ?></h1>
	<!-- /wp:heading -->
	<!-- wp:paragraph {"fontSize":"small"} -->
	<p class="has-small-font-size"><?php esc_html_e( 'Last updated:', 'wub-shop' ); ?></p>
	<!-- /wp:paragraph -->
	<!-- wp:post-date {"displayType":"modified","fontSize":"small"} /-->
	<!-- wp:table-of-contents /-->
	<!-- wp:heading {"level":2} -->
	<h2 class="wp-block-heading"><?php esc_html_e( 'First section', 'wub-shop' ); ?></h2>
	<!-- /wp:heading -->
	<!-- wp:paragraph -->
	<p><?php esc_html_e( 'Add your policy text here.', 'wub-shop' ); ?></p>
	<!-- /wp:paragraph -->
	<!-- wp:heading {"level":2} -->
	<h2 class="wp-block-heading"><?php esc_html_e( 'Second section', 'wub-shop' ); ?></h2>
	<!-- /wp:heading -->
	<!-- wp:paragraph -->
	<p><?php esc_html_e( 'Add your policy text here.', 'wub-shop' ); ?></p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
