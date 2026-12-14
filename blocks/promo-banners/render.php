<?php
/**
 * Promo banners block render.
 *
 * Tiles with an image (or a colour when there is none), text and a link.
 * Images are lazy-loaded unless "Load first image right away" is on, which
 * is meant for a block at the top of the page where its image can be the
 * LCP element.
 *
 * @package WubShop
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

declare( strict_types=1 );

use WubShop\WooCommerce\Promotions;

defined( 'ABSPATH' ) || exit;

$wub_shop_layout = is_string( $attributes['layout'] ?? null ) && isset( Promotions::LAYOUTS[ $attributes['layout'] ] ) ? $attributes['layout'] : '1-2';
$wub_shop_tiles  = Promotions::tiles( $attributes['items'] ?? array(), $wub_shop_layout );
if ( array() === $wub_shop_tiles ) {
	return;
}

$wub_shop_height   = in_array( $attributes['height'] ?? '', array( 'small', 'medium', 'large' ), true ) ? $attributes['height'] : 'medium';
$wub_shop_position = in_array( $attributes['textPosition'] ?? '', array( 'bottom', 'center', 'top' ), true ) ? $attributes['textPosition'] : 'bottom';
$wub_shop_priority = true === ( $attributes['priority'] ?? false );
$wub_shop_count    = count( $wub_shop_tiles );
$wub_shop_split    = in_array( $wub_shop_layout, array( '1-2', '2-1' ), true );

$wub_shop_html = '';
foreach ( $wub_shop_tiles as $wub_shop_i => $wub_shop_tile ) {
	$wub_shop_large = 1 === $wub_shop_count || ( $wub_shop_split && 0 === $wub_shop_i );
	$wub_shop_image = '';
	if ( $wub_shop_tile['imageId'] > 0 ) {
		$wub_shop_first = $wub_shop_priority && 0 === $wub_shop_i;
		$wub_shop_attr  = array(
			'class'    => 'wub-promo-tile__image',
			'alt'      => '',
			'sizes'    => $wub_shop_large ? '(min-width: 782px) 60vw, 100vw' : sprintf( '(min-width: 782px) %dvw, 100vw', (int) ceil( 100 / max( 2, min( 4, $wub_shop_count ) ) ) ),
			'decoding' => 'async',
			'loading'  => $wub_shop_first ? false : 'lazy',
		);
		if ( $wub_shop_first ) {
			$wub_shop_attr['fetchpriority'] = 'high';
		}
		$wub_shop_image = wp_get_attachment_image( $wub_shop_tile['imageId'], $wub_shop_large ? 'full' : 'large', false, $wub_shop_attr );
	}

	$wub_shop_text = '';
	if ( '' !== $wub_shop_tile['eyebrow'] ) {
		$wub_shop_text .= '<span class="wub-promo-tile__eyebrow">' . esc_html( $wub_shop_tile['eyebrow'] ) . '</span>';
	}
	if ( '' !== $wub_shop_tile['heading'] ) {
		$wub_shop_text .= '<span class="wub-promo-tile__heading">' . esc_html( $wub_shop_tile['heading'] ) . '</span>';
	}
	if ( '' !== $wub_shop_tile['text'] ) {
		$wub_shop_text .= '<span class="wub-promo-tile__text">' . esc_html( $wub_shop_tile['text'] ) . '</span>';
	}
	if ( '' !== $wub_shop_tile['button'] && '' !== $wub_shop_tile['url'] ) {
		$wub_shop_text .= '<span class="wub-promo-tile__button wp-element-button">' . esc_html( $wub_shop_tile['button'] ) . '</span>';
	}

	$wub_shop_inner = $wub_shop_image . ( '' !== $wub_shop_text ? '<span class="wub-promo-tile__content">' . $wub_shop_text . '</span>' : '' );
	$wub_shop_class = sprintf(
		'wub-promo-tile%1$s%2$s has-%3$s-background-color',
		'' !== $wub_shop_image ? ' has-image' : '',
		$wub_shop_large ? ' is-large' : '',
		$wub_shop_tile['color']
	);

	$wub_shop_html .= '' !== $wub_shop_tile['url']
		? sprintf( '<a class="%1$s" href="%2$s">%3$s</a>', esc_attr( $wub_shop_class ), esc_url( $wub_shop_tile['url'] ), $wub_shop_inner )
		: sprintf( '<div class="%1$s">%2$s</div>', esc_attr( $wub_shop_class ), $wub_shop_inner );
}

$wub_shop_wrapper = get_block_wrapper_attributes(
	array(
		'class' => sprintf(
			'wub-promo-banners is-layout-%1$s is-height-%2$s is-text-%3$s',
			// Fewer tiles than the layout needs: fall back to an even grid.
			$wub_shop_split && 3 !== $wub_shop_count ? (string) $wub_shop_count : $wub_shop_layout,
			$wub_shop_height,
			$wub_shop_position
		),
	)
);
?>
<div <?php echo $wub_shop_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
	<?php echo $wub_shop_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above. ?>
</div>
