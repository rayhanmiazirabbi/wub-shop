<?php
/**
 * Title: Section header
 * Slug: wub-shop/section-header
 * Categories: wub-shop-ecommerce
 * Description: Eyebrow, heading, short intro and a "View all" link. Put it at the top of any homepage section.
 *
 * @package WubShop
 */

use WubShop\Layout\SectionHeader;

$wub_shop_section_header = SectionHeader::markup(
	array(
		'eyebrow'   => __( 'Section label', 'wub-shop' ),
		'heading'   => __( 'Section heading', 'wub-shop' ),
		'subtitle'  => __( 'One short line about what visitors will find here.', 'wub-shop' ),
		'url'       => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ),
		'link_text' => __( 'View all', 'wub-shop' ),
	)
);
echo $wub_shop_section_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in SectionHeader::markup().
