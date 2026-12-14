<?php
/**
 * Product showcase block render (also `wub-shop/product-showcase-banner`).
 *
 * Products come from an in-process Store API request and use the shared
 * product card. The slider layout is the shared scroll row: it works without
 * JavaScript and the scroller module adds buttons and optional autoplay.
 * The banner variant adds a portrait image slider beside the products, built
 * on the same scroll row with one slide in view.
 *
 * @package WubShop
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var WP_Block             $block      Block instance.
 */

declare( strict_types=1 );

use WubShop\Layout\Scroller;
use WubShop\Layout\Slider;
use WubShop\WooCommerce\CommerceBlocks;
use WubShop\WooCommerce\ProductShowcase;

defined( 'ABSPATH' ) || exit;

$wub_shop_query = ProductShowcase::query( $attributes );
if ( null === $wub_shop_query ) {
	return;
}
$wub_shop_products = CommerceBlocks::store_products( $wub_shop_query );
if ( array() === $wub_shop_products ) {
	return;
}

$wub_shop_slider  = 'grid' !== ( $attributes['layout'] ?? 'slider' );
$wub_shop_columns = CommerceBlocks::clamp( $attributes['columns'] ?? 4, 2, 6, 4 );
$wub_shop_heading = is_string( $attributes['heading'] ?? null ) ? trim( wp_strip_all_tags( $attributes['heading'] ) ) : '';
$wub_shop_more    = is_string( $attributes['linkText'] ?? null ) ? trim( wp_strip_all_tags( $attributes['linkText'] ) ) : '';
$wub_shop_label   = '' !== $wub_shop_heading ? $wub_shop_heading : __( 'Products', 'wub-shop' );
$wub_shop_cards   = implode( '', array_map( array( CommerceBlocks::class, 'card' ), $wub_shop_products ) );

// Products.
$wub_shop_products_html = sprintf(
	'<div class="wub-showcase__products%1$s"%2$s><ul class="wub-showcase__list%3$s"%4$s>%5$s</ul>%6$s</div>',
	$wub_shop_slider ? ' wub-scroller' : '',
	$wub_shop_slider && true === ( $attributes['autoplay'] ?? false ) ? ' data-autoplay="' . esc_attr( (string) Slider::interval_ms( $attributes['interval'] ?? 6 ) ) . '"' : '',
	$wub_shop_slider ? ' wub-scroller__track' : '',
	$wub_shop_slider ? ' tabindex="0" aria-label="' . esc_attr( $wub_shop_label ) . '"' : '',
	$wub_shop_cards, // Escaped in CommerceBlocks::card().
	$wub_shop_slider ? Scroller::controls( __( 'products', 'wub-shop' ) ) : ''
);

// Portrait banner slider (banner variant only).
$wub_shop_banner_html = '';
$wub_shop_width       = ProductShowcase::BANNER_WIDTHS[ $attributes['bannerWidth'] ?? '' ] ?? ProductShowcase::BANNER_WIDTHS['narrow'];
$wub_shop_banners     = 'wub-shop/product-showcase-banner' === ( $block->name ?? '' ) ? ProductShowcase::banners( $attributes['banners'] ?? array() ) : array();
if ( array() !== $wub_shop_banners ) {
	$wub_shop_many  = count( $wub_shop_banners ) > 1;
	$wub_shop_count = count( $wub_shop_banners );

	$wub_shop_slides = '';
	foreach ( $wub_shop_banners as $wub_shop_i => $wub_shop_slide ) {
		$wub_shop_image = wp_get_attachment_image(
			$wub_shop_slide['imageId'],
			'large',
			false,
			array(
				'class'    => 'wub-showcase-banner__image',
				'sizes'    => sprintf( '(min-width: 782px) %s, 100vw', '22%' === $wub_shop_width ? '22vw' : '34vw' ),
				'decoding' => 'async',
				// Only later slides are lazy: the first one may be in view on load.
				'loading'  => 0 === $wub_shop_i ? false : 'lazy',
			)
		);
		if ( '' === $wub_shop_image ) {
			continue;
		}

		$wub_shop_text = '';
		if ( '' !== $wub_shop_slide['heading'] ) {
			$wub_shop_text .= '<span class="wub-showcase-banner__heading">' . esc_html( $wub_shop_slide['heading'] ) . '</span>';
		}
		if ( '' !== $wub_shop_slide['text'] ) {
			$wub_shop_text .= '<span class="wub-showcase-banner__text">' . esc_html( $wub_shop_slide['text'] ) . '</span>';
		}
		if ( '' !== $wub_shop_slide['button'] && '' !== $wub_shop_slide['url'] ) {
			$wub_shop_text .= '<span class="wub-showcase-banner__button wp-element-button">' . esc_html( $wub_shop_slide['button'] ) . '</span>';
		}
		$wub_shop_inner = $wub_shop_image . ( '' !== $wub_shop_text ? '<span class="wub-showcase-banner__content">' . $wub_shop_text . '</span>' : '' );

		$wub_shop_slides .= sprintf(
			'<li class="wub-showcase-banner"%1$s>%2$s</li>',
			/* translators: 1: slide number, 2: number of slides. */
			$wub_shop_many ? ' aria-label="' . esc_attr( sprintf( __( '%1$d of %2$d', 'wub-shop' ), $wub_shop_i + 1, $wub_shop_count ) ) . '"' : '',
			'' !== $wub_shop_slide['url']
				? sprintf( '<a class="wub-showcase-banner__link" href="%1$s">%2$s</a>', esc_url( $wub_shop_slide['url'] ), $wub_shop_inner )
				: '<span class="wub-showcase-banner__link">' . $wub_shop_inner . '</span>'
		);
	}

	if ( '' !== $wub_shop_slides ) {
		$wub_shop_banner_html = sprintf(
			'<div class="wub-showcase__banner%1$s"%2$s><ul class="wub-showcase__slides%3$s"%4$s>%5$s</ul>%6$s</div>',
			$wub_shop_many ? ' wub-scroller' : '',
			$wub_shop_many && false !== ( $attributes['bannerAutoplay'] ?? true ) ? ' data-autoplay="' . esc_attr( (string) Slider::interval_ms( $attributes['bannerInterval'] ?? 5 ) ) . '"' : '',
			$wub_shop_many ? ' wub-scroller__track' : '',
			$wub_shop_many ? ' tabindex="0" aria-roledescription="' . esc_attr__( 'carousel', 'wub-shop' ) . '" aria-label="' . esc_attr__( 'Promotions', 'wub-shop' ) . '"' : '',
			$wub_shop_slides,
			$wub_shop_many ? Scroller::controls( __( 'promotions', 'wub-shop' ) ) : ''
		);
	}
}

$wub_shop_has_banner = '' !== $wub_shop_banner_html;
$wub_shop_style      = '--wub-columns:' . $wub_shop_columns . ';';
if ( $wub_shop_has_banner ) {
	$wub_shop_style .= '--wub-banner-width:' . $wub_shop_width . ';';
}

$wub_shop_wrapper = get_block_wrapper_attributes(
	array(
		'class' => implode(
			' ',
			array_filter(
				array(
					'wub-showcase',
					'is-layout-' . ( $wub_shop_slider ? 'slider' : 'grid' ),
					$wub_shop_has_banner ? 'has-banner is-banner-' . ( 'right' === ( $attributes['bannerPosition'] ?? 'left' ) ? 'right' : 'left' ) : '',
				)
			)
		),
		'style' => $wub_shop_style,
	)
);

$wub_shop_head = '';
if ( '' !== $wub_shop_heading || '' !== $wub_shop_more ) {
	$wub_shop_head = sprintf(
		'<div class="wub-showcase__head">%1$s%2$s</div>',
		'' !== $wub_shop_heading ? '<h2 class="wub-showcase__heading">' . esc_html( $wub_shop_heading ) . '</h2>' : '',
		'' !== $wub_shop_more ? '<a class="wub-showcase__more" href="' . esc_url( ProductShowcase::link( $attributes ) ) . '">' . esc_html( $wub_shop_more ) . wub_shop_icon( 'arrow-right', array( 'size' => 16 ) ) . '</a>' : ''
	);
}
?>
<section <?php echo $wub_shop_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?><?php echo '' === $wub_shop_heading ? ' aria-label="' . esc_attr( $wub_shop_label ) . '"' : ''; ?>>
	<?php echo $wub_shop_head; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above. ?>
	<div class="wub-showcase__body">
		<?php echo $wub_shop_banner_html . $wub_shop_products_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above. ?>
	</div>
</section>
