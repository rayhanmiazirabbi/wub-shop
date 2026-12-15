<?php
/**
 * Coupon banner block render.
 *
 * Reads the coupon through WC_Coupon. The offer line, minimum spend and end
 * date all come from the coupon's own settings, and the banner renders
 * nothing once WooCommerce would refuse the code (draft, expired, used up or
 * limited to named customers).
 *
 * @package WubShop
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

declare( strict_types=1 );

use WubShop\WooCommerce\Promotions;

defined( 'ABSPATH' ) || exit;

$wub_shop_coupon = Promotions::public_coupon( is_string( $attributes['code'] ?? null ) ? $attributes['code'] : '' );
if ( null === $wub_shop_coupon ) {
	return;
}

$wub_shop_code    = $wub_shop_coupon->get_code();
$wub_shop_offer   = Promotions::coupon_offer( $wub_shop_coupon );
$wub_shop_terms   = false !== ( $attributes['showTerms'] ?? true ) ? Promotions::coupon_terms( $wub_shop_coupon ) : array();
$wub_shop_heading = is_string( $attributes['heading'] ?? null ) ? trim( wp_strip_all_tags( $attributes['heading'] ) ) : '';
$wub_shop_text    = is_string( $attributes['text'] ?? null ) ? trim( wp_strip_all_tags( $attributes['text'] ) ) : '';
$wub_shop_tone    = in_array( $attributes['tone'] ?? '', array( 'soft', 'accent', 'dark' ), true ) ? $attributes['tone'] : 'accent';
$wub_shop_image   = is_numeric( $attributes['imageId'] ?? null ) && (int) $attributes['imageId'] > 0
	? wp_get_attachment_image(
		(int) $attributes['imageId'],
		'large',
		false,
		array(
			'class'    => 'wub-coupon__image',
			'alt'      => '',
			'sizes'    => '(min-width: 782px) 30vw, 100vw',
			'decoding' => 'async',
			'loading'  => 'lazy',
		)
	)
	: '';

$wub_shop_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'wub-coupon is-tone-' . $wub_shop_tone . ( '' !== $wub_shop_image ? ' has-image' : '' ),
	)
);
?>
<section <?php echo $wub_shop_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
	<?php if ( '' !== $wub_shop_image ) : ?>
		<div class="wub-coupon__media"><?php echo $wub_shop_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core image markup. ?></div>
	<?php endif; ?>
	<div class="wub-coupon__content">
		<?php if ( '' !== $wub_shop_offer ) : ?>
			<p class="wub-coupon__offer"><?php echo esc_html( $wub_shop_offer ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $wub_shop_heading ) : ?>
			<h2 class="wub-coupon__heading"><?php echo esc_html( $wub_shop_heading ); ?></h2>
		<?php endif; ?>
		<?php if ( '' !== $wub_shop_text ) : ?>
			<p class="wub-coupon__text"><?php echo esc_html( $wub_shop_text ); ?></p>
		<?php endif; ?>
		<?php if ( array() !== $wub_shop_terms ) : ?>
			<p class="wub-coupon__terms"><?php echo esc_html( implode( ' · ', $wub_shop_terms ) ); ?></p>
		<?php endif; ?>
	</div>
	<div class="wub-coupon__code-box">
		<span class="wub-coupon__label"><?php esc_html_e( 'Use code at checkout', 'wub-shop' ); ?></span>
		<code class="wub-coupon__code"><?php echo esc_html( strtoupper( $wub_shop_code ) ); ?></code>
		<button type="button" class="wub-coupon__copy" data-wub-copy="<?php echo esc_attr( strtoupper( $wub_shop_code ) ); ?>" data-copied="<?php esc_attr_e( 'Copied', 'wub-shop' ); ?>" hidden><?php esc_html_e( 'Copy code', 'wub-shop' ); ?></button>
		<span class="wub-coupon__status screen-reader-text" role="status"></span>
	</div>
</section>
