<?php
/**
 * Category cards block render.
 *
 * Chosen categories in the chosen order, or the top-level categories in
 * the store's own order when none are chosen. Counts are the product counts
 * WooCommerce keeps per category (visible products, subcategories
 * included); nothing is rounded up or estimated.
 *
 * @package WubShop
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

declare( strict_types=1 );

use WubShop\Layout\Scroller;
use WubShop\Layout\Slider;
use WubShop\WooCommerce\CommerceBlocks;

defined( 'ABSPATH' ) || exit;

$wub_shop_ids        = CommerceBlocks::ids( $attributes['categories'] ?? array() );
$wub_shop_hide_empty = false !== ( $attributes['hideEmpty'] ?? true );
$wub_shop_args       = array(
	'taxonomy'   => 'product_cat',
	'hide_empty' => $wub_shop_hide_empty,
	'pad_counts' => true,
);

if ( array() !== $wub_shop_ids ) {
	$wub_shop_args['include'] = $wub_shop_ids;
	$wub_shop_args['orderby'] = 'include';
} else {
	$wub_shop_args['parent']     = 0;
	$wub_shop_args['number']     = CommerceBlocks::clamp( $attributes['limit'] ?? 6, 1, 24, 6 );
	$wub_shop_args['menu_order'] = 'ASC';
	$wub_shop_args['exclude']    = array( (int) get_option( 'default_product_cat', 0 ) );
}

$wub_shop_terms = get_terms( $wub_shop_args );
if ( ! is_array( $wub_shop_terms ) || array() === $wub_shop_terms ) {
	return;
}

$wub_shop_scroll  = 'scroll' === ( $attributes['layout'] ?? 'grid' );
$wub_shop_columns = CommerceBlocks::clamp( $attributes['columns'] ?? 3, 2, 6, 3 );
$wub_shop_ratio   = in_array( $attributes['ratio'] ?? '', array( '1/1', '4/5', '3/4', '4/3' ), true ) ? str_replace( '/', ' / ', (string) $attributes['ratio'] ) : '1 / 1';
$wub_shop_count   = false !== ( $attributes['showCount'] ?? true );
$wub_shop_sizes   = sprintf( '(min-width: 782px) %dvw, 50vw', (int) ceil( 100 / $wub_shop_columns ) );

// The first row sits above the fold on mobile and can be the LCP element: keep its images eager. The slider owns the high-priority claim (never lazy-load the LCP image).
$wub_shop_eager = 2;
$wub_shop_index = 0;

$wub_shop_items = '';
foreach ( $wub_shop_terms as $wub_shop_term ) {
	if ( ! $wub_shop_term instanceof WP_Term ) {
		continue;
	}
	$wub_shop_link = get_term_link( $wub_shop_term );
	if ( ! is_string( $wub_shop_link ) ) {
		continue;
	}

	$wub_shop_image_id   = absint( get_term_meta( $wub_shop_term->term_id, 'thumbnail_id', true ) );
	$wub_shop_image_attr = array(
		'class'    => 'wub-category-card__image',
		'alt'      => '',
		'sizes'    => $wub_shop_sizes,
		'decoding' => 'async',
		'loading'  => $wub_shop_index < $wub_shop_eager ? 'eager' : 'lazy',
	);
	$wub_shop_image      = 0 !== $wub_shop_image_id ? wp_get_attachment_image( $wub_shop_image_id, 'woocommerce_thumbnail', false, $wub_shop_image_attr ) : '';
	++$wub_shop_index;

	$wub_shop_meta = '';
	if ( $wub_shop_count ) {
		$wub_shop_meta = sprintf(
			'<span class="wub-category-card__count">%s</span>',
			esc_html(
				sprintf(
					/* translators: %s: number of products in the category. */
					_n( '%s product', '%s products', (int) $wub_shop_term->count, 'wub-shop' ),
					number_format_i18n( (int) $wub_shop_term->count )
				)
			)
		);
	}

	$wub_shop_items .= sprintf(
		'<li class="wub-category-card"><a class="wub-category-card__link" href="%1$s"><span class="wub-category-card__media%2$s">%3$s</span><span class="wub-category-card__name">%4$s</span>%5$s</a></li>',
		esc_url( $wub_shop_link ),
		'' === $wub_shop_image ? ' is-empty' : '',
		$wub_shop_image,
		esc_html( $wub_shop_term->name ),
		$wub_shop_meta
	);
}

if ( '' === $wub_shop_items ) {
	return;
}

$wub_shop_autoplay = $wub_shop_scroll && true === ( $attributes['autoplay'] ?? false );
$wub_shop_wrapper  = get_block_wrapper_attributes(
	array(
		'data-autoplay' => $wub_shop_autoplay ? (string) Slider::interval_ms( $attributes['interval'] ?? 6 ) : '',
		'class'         => 'wub-category-cards is-layout-' . ( $wub_shop_scroll ? 'scroll wub-scroller' : 'grid' ),
		'style'         => sprintf( '--wub-columns:%1$d;--wub-cards-ratio:%2$s;', $wub_shop_columns, $wub_shop_ratio ),
	)
);
?>
<div <?php echo $wub_shop_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
	<ul class="wub-category-cards__list<?php echo $wub_shop_scroll ? ' wub-scroller__track' : ''; ?>"<?php echo $wub_shop_scroll ? ' tabindex="0" aria-label="' . esc_attr__( 'Categories', 'wub-shop' ) . '"' : ''; ?>>
		<?php echo $wub_shop_items; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above. ?>
	</ul>
	<?php
	if ( $wub_shop_scroll ) {
		echo Scroller::controls( __( 'categories', 'wub-shop' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Scroller::controls().
	}
	?>
</div>
