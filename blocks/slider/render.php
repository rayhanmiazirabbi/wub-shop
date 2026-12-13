<?php
/**
 * Slider block render.
 *
 * Wraps the rendered slides in a scroll-snap track, labels each slide
 * "n of N", sets image loading priority and adds controls (hidden until the
 * `@wub-shop/slider` module enhances them).
 *
 * @package WubShop
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Rendered slides.
 */

declare( strict_types=1 );

use WubShop\Layout\Slider;

defined( 'ABSPATH' ) || exit;

$wub_shop_tags  = new WP_HTML_Tag_Processor( $content );
$wub_shop_count = 0;
while ( $wub_shop_tags->next_tag( array( 'class_name' => 'wub-slide' ) ) ) {
	++$wub_shop_count;
}

if ( 0 === $wub_shop_count ) {
	return;
}

$wub_shop_priority = false !== ( $attributes['priority'] ?? true ) && Slider::claim_priority();
$wub_shop_tags     = new WP_HTML_Tag_Processor( $content );
$wub_shop_index    = 0;
$wub_shop_first    = true;
$wub_shop_mobile   = '';

while ( $wub_shop_tags->next_tag() ) {
	if ( $wub_shop_tags->has_class( 'wub-slide' ) ) {
		++$wub_shop_index;
		/* translators: 1: slide number, 2: number of slides. */
		$wub_shop_tags->set_attribute( 'aria-label', sprintf( __( '%1$d of %2$d', 'wub-shop' ), $wub_shop_index, $wub_shop_count ) );
		continue;
	}
	if ( $wub_shop_priority && $wub_shop_first && 'SOURCE' === $wub_shop_tags->get_tag() ) {
		$wub_shop_mobile = (string) $wub_shop_tags->get_attribute( 'srcset' );
	}
	if ( 'IMG' !== $wub_shop_tags->get_tag() || ! $wub_shop_tags->has_class( 'wub-slide__image' ) ) {
		continue;
	}
	if ( $wub_shop_priority && $wub_shop_first ) {
		$wub_shop_tags->remove_attribute( 'loading' );
		$wub_shop_tags->set_attribute( 'fetchpriority', 'high' );
		$wub_shop_sizes = preg_replace( '/^auto,\s*/', '', (string) $wub_shop_tags->get_attribute( 'sizes' ) );
		$wub_shop_tags->set_attribute( 'sizes', $wub_shop_sizes );
		Slider::preload( (string) $wub_shop_tags->get_attribute( 'src' ), (string) $wub_shop_tags->get_attribute( 'srcset' ), (string) $wub_shop_sizes, $wub_shop_mobile );
	} else {
		$wub_shop_tags->set_attribute( 'loading', 'lazy' );
		$wub_shop_tags->remove_attribute( 'fetchpriority' );
	}
	$wub_shop_first = false;
}

$wub_shop_slides   = $wub_shop_tags->get_updated_html();
$wub_shop_autoplay = $wub_shop_count > 1 && true === ( $attributes['autoplay'] ?? false );
$wub_shop_label    = is_string( $attributes['label'] ?? null ) ? trim( wp_strip_all_tags( $attributes['label'] ) ) : '';

$wub_shop_wrapper = array(
	'class'                => 'wub-slider',
	'style'                => sprintf(
		'--wub-slider-ratio:%1$s;--wub-slider-ratio-mobile:%2$s;',
		Slider::ratio( $attributes['ratio'] ?? '', '21/9' ),
		Slider::ratio( $attributes['mobileRatio'] ?? '', '4/5' )
	),
	'aria-roledescription' => __( 'carousel', 'wub-shop' ),
	'aria-label'           => '' !== $wub_shop_label ? $wub_shop_label : __( 'Featured', 'wub-shop' ),
);
if ( $wub_shop_autoplay ) {
	$wub_shop_wrapper['data-autoplay'] = (string) Slider::interval_ms( $attributes['interval'] ?? 6 );
}
?>
<section <?php echo get_block_wrapper_attributes( $wub_shop_wrapper ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
	<div class="wub-slider__track" tabindex="0" aria-live="<?php echo $wub_shop_autoplay ? 'off' : 'polite'; ?>">
		<?php echo $wub_shop_slides; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered slide blocks. ?>
	</div>
	<?php if ( $wub_shop_count > 1 ) : ?>
		<div class="wub-slider__controls" hidden>
			<button type="button" class="wub-slider__arrow wub-slider__prev" aria-label="<?php esc_attr_e( 'Previous slide', 'wub-shop' ); ?>">
				<?php wub_shop_the_icon( 'chevron-left', array( 'size' => 20 ) ); ?>
			</button>
			<button type="button" class="wub-slider__arrow wub-slider__next" aria-label="<?php esc_attr_e( 'Next slide', 'wub-shop' ); ?>">
				<?php wub_shop_the_icon( 'chevron-right', array( 'size' => 20 ) ); ?>
			</button>
			<div class="wub-slider__nav">
				<?php if ( $wub_shop_autoplay ) : ?>
					<button type="button" class="wub-slider__pause" data-label-pause="<?php esc_attr_e( 'Pause slideshow', 'wub-shop' ); ?>" data-label-play="<?php esc_attr_e( 'Play slideshow', 'wub-shop' ); ?>" aria-label="<?php esc_attr_e( 'Pause slideshow', 'wub-shop' ); ?>">
						<?php
						wub_shop_the_icon(
							'pause',
							array(
								'size'  => 16,
								'class' => 'wub-slider__icon-pause',
							)
						);
						?>
						<?php
						wub_shop_the_icon(
							'play',
							array(
								'size'  => 16,
								'class' => 'wub-slider__icon-play',
							)
						);
						?>
					</button>
				<?php endif; ?>
				<div class="wub-slider__dots" role="group" aria-label="<?php esc_attr_e( 'Choose slide', 'wub-shop' ); ?>">
					<?php for ( $wub_shop_i = 1; $wub_shop_i <= $wub_shop_count; $wub_shop_i++ ) : ?>
						<button type="button" class="wub-slider__dot" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: slide number, 2: number of slides. */ __( 'Slide %1$d of %2$d', 'wub-shop' ), $wub_shop_i, $wub_shop_count ) ); ?>"<?php echo 1 === $wub_shop_i ? ' aria-current="true"' : ''; ?>></button>
					<?php endfor; ?>
				</div>
			</div>
		</div>
	<?php endif; ?>
</section>
