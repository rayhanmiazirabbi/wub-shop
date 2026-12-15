<?php
/**
 * Render the video-reel block.
 *
 * @package WubShop
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

declare( strict_types=1 );

use WubShop\Layout\Scroller;
use WubShop\WooCommerce\ProductVideo;
use WubShop\WooCommerce\Storefront;

defined( 'ABSPATH' ) || exit;

$wub_shop_items = '';
foreach ( array_slice( (array) ( $attributes['videos'] ?? array() ), 0, 12 ) as $wub_shop_clip ) {
	if ( ! is_array( $wub_shop_clip ) || ! is_string( $wub_shop_clip['url'] ?? null ) ) {
		continue;
	}
	$wub_shop_video = ProductVideo::parse( $wub_shop_clip['url'] );
	if ( ! $wub_shop_video ) {
		continue;
	}

	$wub_shop_id      = absint( $wub_shop_clip['productId'] ?? 0 );
	$wub_shop_product = $wub_shop_id ? wc_get_product( $wub_shop_id ) : false;
	if ( $wub_shop_product && ( 'publish' !== $wub_shop_product->get_status() || ! $wub_shop_product->is_visible() ) ) {
		$wub_shop_product = false;
	}
	$wub_shop_poster = absint( $wub_shop_clip['posterId'] ?? 0 );
	if ( ! $wub_shop_poster && $wub_shop_product ) {
		$wub_shop_poster = $wub_shop_product->get_image_id();
	}
	$wub_shop_label  = is_string( $wub_shop_clip['title'] ?? null ) ? trim( $wub_shop_clip['title'] ) : '';
	$wub_shop_items .= '<li>' . ProductVideo::facade(
		$wub_shop_video,
		/* translators: %s: video title. */
		$wub_shop_label ? sprintf( __( 'Play %s', 'wub-shop' ), $wub_shop_label ) : __( 'Play video', 'wub-shop' ),
		$wub_shop_poster ? (string) wp_get_attachment_image_url( $wub_shop_poster, 'medium_large' ) : ''
	);
	if ( $wub_shop_product ) {
		$wub_shop_items .= sprintf( '<a href="%s">%s</a>', esc_url( $wub_shop_product->get_permalink() ), esc_html( $wub_shop_product->get_name() ) );
		if ( $wub_shop_product->is_type( 'simple' ) && $wub_shop_product->is_purchasable() && $wub_shop_product->is_in_stock() ) {
			$wub_shop_items .= sprintf( '<a class="wp-element-button" rel="nofollow" href="%s" aria-label="%s">%s</a>', esc_url( $wub_shop_product->add_to_cart_url() ), esc_attr( wp_strip_all_tags( $wub_shop_product->add_to_cart_description() ) ), esc_html( $wub_shop_product->add_to_cart_text() ) );
		}
	}
	$wub_shop_items .= '</li>';
}
if ( '' === $wub_shop_items ) {
	return;
}
Storefront::enqueue_video();
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'wub-scroller' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
	<ul class="wub-scroller__track" tabindex="0"><?php echo $wub_shop_items; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?></ul>
	<?php echo Scroller::controls( __( 'Videos', 'wub-shop' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by Scroller. ?>
</div>
