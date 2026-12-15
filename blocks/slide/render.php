<?php
/**
 * Slide block render.
 *
 * A `<picture>` (optional mobile source) plus either a whole-slide link or a
 * text panel. When the slide has text or buttons, the URL is not used, so
 * links are never nested. The parent slider sets the slide's label and the
 * images' loading priority.
 *
 * @package WubShop
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Inner blocks (text panel).
 * @var WP_Block             $block      Block instance.
 */

declare( strict_types=1 );

use WubShop\Layout\Header;
use WubShop\Layout\Slider;

defined( 'ABSPATH' ) || exit;

$wub_shop_image_id = absint( $attributes['imageId'] ?? 0 );
$wub_shop_alt      = is_string( $attributes['alt'] ?? null ) ? trim( $attributes['alt'] ) : '';
if ( $wub_shop_image_id && '' === $wub_shop_alt ) {
	$wub_shop_alt = trim( (string) get_post_meta( $wub_shop_image_id, '_wp_attachment_image_alt', true ) );
}

$wub_shop_sizes  = Slider::sizes( $block->context['wub-shop/sliderAlign'] ?? '' );
$wub_shop_source = '';
if ( $wub_shop_image_id && wp_attachment_is_image( $wub_shop_image_id ) ) {
	$wub_shop_image = wp_get_attachment_image(
		$wub_shop_image_id,
		'full',
		false,
		array(
			'class'    => 'wub-slide__image',
			'alt'      => $wub_shop_alt,
			'sizes'    => $wub_shop_sizes,
			'loading'  => 'lazy',
			'decoding' => 'async',
		)
	);
} elseif ( ! $wub_shop_image_id && ! empty( $attributes['imageUrl'] ) ) {
	// Bundled artwork has no Media Library attachment ID; use the shipped copies.
	$wub_shop_art_url = (string) $attributes['imageUrl'];
	$wub_shop_bundled = Slider::bundled_image( $wub_shop_art_url );
	$wub_shop_extra   = '';
	if ( null !== $wub_shop_bundled ) {
		$wub_shop_mobile_ratio = Slider::ratio_value( $block->context['wub-shop/sliderMobileRatio'] ?? '', '4/5' );
		$wub_shop_art_sizes    = Slider::cover_sizes( $wub_shop_sizes, $wub_shop_bundled['width'] / $wub_shop_bundled['height'], $wub_shop_mobile_ratio );
		if ( null !== $wub_shop_bundled['mobile'] && $wub_shop_mobile_ratio <= 1.0 ) {
			// Portrait or square mobile frame: a 4:5 centre crop instead of a wide original scaled up by cover.
			$wub_shop_source    = sprintf(
				'<source media="(max-width: 781px)" srcset="%1$s %2$dw" sizes="100vw" width="%2$d" height="%3$d">',
				esc_url( $wub_shop_bundled['mobile']['url'] ),
				$wub_shop_bundled['mobile']['width'],
				$wub_shop_bundled['mobile']['height']
			);
			$wub_shop_art_sizes = $wub_shop_sizes;
		}
		$wub_shop_extra = sprintf(
			' srcset="%1$s" sizes="%2$s" width="%3$d" height="%4$d"',
			esc_attr( $wub_shop_bundled['srcset'] ),
			esc_attr( $wub_shop_art_sizes ),
			$wub_shop_bundled['width'],
			$wub_shop_bundled['height']
		);
	}
	$wub_shop_image = sprintf(
		'<img class="wub-slide__image" src="%1$s" alt="%2$s"%3$s loading="lazy" decoding="async">',
		esc_url( $wub_shop_art_url ),
		esc_attr( $wub_shop_alt ),
		$wub_shop_extra
	);
} else {
	return;
}

$wub_shop_mobile = absint( $attributes['mobileImageId'] ?? 0 );
if ( 0 !== $wub_shop_mobile && $wub_shop_mobile !== $wub_shop_image_id && wp_attachment_is_image( $wub_shop_mobile ) ) {
	$wub_shop_mobile_src = wp_get_attachment_image_src( $wub_shop_mobile, 'full' );
	$wub_shop_srcset     = wp_get_attachment_image_srcset( $wub_shop_mobile, 'full' );
	if ( is_array( $wub_shop_mobile_src ) ) {
		$wub_shop_source = sprintf(
			'<source media="(max-width: 781px)" srcset="%1$s" sizes="100vw" width="%2$d" height="%3$d">',
			esc_attr( is_string( $wub_shop_srcset ) && '' !== $wub_shop_srcset ? $wub_shop_srcset : $wub_shop_mobile_src[0] ),
			(int) $wub_shop_mobile_src[1],
			(int) $wub_shop_mobile_src[2]
		);
	}
}

$wub_shop_picture  = '<picture class="wub-slide__media">' . $wub_shop_source . $wub_shop_image . '</picture>';
$wub_shop_has_text = ! Header::is_blank( $content );
$wub_shop_url      = is_string( $attributes['url'] ?? null ) ? esc_url( trim( $attributes['url'] ) ) : '';
$wub_shop_position = Slider::content_position( $attributes['contentPosition'] ?? 'left' );

$wub_shop_classes = 'wub-slide is-content-' . $wub_shop_position;
if ( $wub_shop_has_text && false !== ( $attributes['panel'] ?? true ) ) {
	$wub_shop_classes .= ' has-panel';
}

$wub_shop_wrapper = get_block_wrapper_attributes(
	array(
		'class'                => $wub_shop_classes,
		'role'                 => 'group',
		'aria-roledescription' => __( 'slide', 'wub-shop' ),
	)
);
?>
<div <?php echo $wub_shop_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
	<?php if ( ! $wub_shop_has_text && '' !== $wub_shop_url ) : ?>
		<a class="wub-slide__link" href="<?php echo esc_url( $wub_shop_url ); ?>"<?php echo '' === $wub_shop_alt ? ' aria-label="' . esc_attr__( 'View offer', 'wub-shop' ) . '"' : ''; ?>>
			<?php echo $wub_shop_picture; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core image markup; source attributes escaped above. ?>
		</a>
	<?php else : ?>
		<?php echo $wub_shop_picture; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core image markup; source attributes escaped above. ?>
	<?php endif; ?>
	<?php if ( $wub_shop_has_text ) : ?>
		<div class="wub-slide__overlay">
			<div class="wub-slide__content">
				<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered inner blocks. ?>
			</div>
		</div>
	<?php endif; ?>
</div>
