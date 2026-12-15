<?php
/**
 * Title: Storefront content
 * Slug: wub-shop/storefront
 * Categories: wub-shop-ecommerce
 * Inserter: no
 *
 * @package WubShop
 */

?>
<?php if ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) : ?>
	<!-- wp:post-content {"align":"full","layout":{"type":"constrained"}} /-->
<?php else : ?>
	<!-- wp:site-title {"level":1,"isLink":false,"className":"screen-reader-text"} /-->
	<!-- wp:pattern {"slug":"wub-shop/banner-slider"} /-->
	<!-- wp:pattern {"slug":"wub-shop/category-grid"} /-->
	<!-- wp:pattern {"slug":"wub-shop/product-tabs"} /-->
	<!-- wp:pattern {"slug":"wub-shop/category-slider"} /-->
	<!-- wp:pattern {"slug":"wub-shop/product-carousel"} /-->
	<!-- wp:pattern {"slug":"wub-shop/countdown"} /-->
	<!-- wp:pattern {"slug":"wub-shop/video-reel"} /-->
	<!-- wp:pattern {"slug":"wub-shop/review-highlights"} /-->
	<!-- wp:pattern {"slug":"wub-shop/brand-logos"} /-->
	<!-- wp:pattern {"slug":"wub-shop/journal"} /-->
	<!-- wp:pattern {"slug":"wub-shop/promo-popup"} /-->
	<!-- wp:pattern {"slug":"wub-shop/chat"} /-->
<?php endif; ?>
