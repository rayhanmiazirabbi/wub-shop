<?php
/**
 * Linked logos from WooCommerce brands with visible products.
 *
 * @package WubShop
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

if ( ! taxonomy_exists( 'product_brand' ) ) {
	return;
}
$wub_shop_brands = get_terms(
	array(
		'taxonomy'   => 'product_brand',
		'hide_empty' => true,
		'number'     => 24,
	)
);
if ( ! is_array( $wub_shop_brands ) ) {
	return;
}
$wub_shop_logos = array();
foreach ( $wub_shop_brands as $wub_shop_brand ) {
	$wub_shop_link = get_term_link( $wub_shop_brand );
	$wub_shop_id   = absint( get_term_meta( $wub_shop_brand->term_id, 'thumbnail_id', true ) );
	if ( ! $wub_shop_id || ! is_string( $wub_shop_link ) ) {
		continue;
	}
	$wub_shop_logo = wp_get_attachment_image(
		$wub_shop_id,
		'medium',
		false,
		array(
			'alt'     => $wub_shop_brand->name,
			'loading' => 'lazy',
		)
	);
	if ( $wub_shop_logo ) {
		$wub_shop_logos[] = sprintf( '<li><a href="%s">%s</a></li>', esc_url( $wub_shop_link ), $wub_shop_logo );
	}
}
if ( ! $wub_shop_logos ) {
	return;
}
$wub_shop_moving = ! empty( $attributes['marquee'] ) && count( $wub_shop_logos ) > 1;
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => $wub_shop_moving ? 'has-marquee' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
	<?php if ( $wub_shop_moving ) : ?>
		<label><input type="checkbox"> <?php esc_html_e( 'Show all brands without motion', 'wub-shop' ); ?></label>
	<?php endif; ?>
	<ul><?php echo implode( '', $wub_shop_logos ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?></ul>
</div>
