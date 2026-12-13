<?php
/**
 * Title: Journal
 * Slug: wub-shop/journal
 * Categories: wub-shop-ecommerce
 *
 * @package WubShop
 */

if ( ! get_posts(
	array(
		'numberposts' => 1,
		'fields'      => 'ids',
	)
) ) {
	return;
}
?>
<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}}} -->
<div class="wp-block-group alignwide" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
	<?php
	$wub_shop_header = WubShop\Layout\SectionHeader::markup( array( 'heading' => __( 'From the journal', 'wub-shop' ) ) );
	echo $wub_shop_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by SectionHeader.
	?>
	<!-- wp:query {"queryId":94,"query":{"perPage":3,"pages":1,"offset":0,"postType":"post","order":"desc","orderBy":"date","inherit":false,"sticky":"exclude"},"className":"wub-journal-cards"} -->
	<div class="wp-block-query wub-journal-cards">
		<!-- wp:post-template {"layout":{"type":"grid","columnCount":3}} -->
			<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"4/3","sizeSlug":"medium_large"} /-->
			<!-- wp:post-date {"format":"j F Y","fontSize":"small"} /-->
			<!-- wp:post-title {"level":3,"isLink":true,"fontSize":"large"} /-->
			<!-- wp:post-excerpt {"excerptLength":18,"showMoreOnNewLine":false,"fontSize":"small"} /-->
		<!-- /wp:post-template -->
	</div>
	<!-- /wp:query -->
</div>
<!-- /wp:group -->
