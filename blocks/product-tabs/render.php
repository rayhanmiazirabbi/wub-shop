<?php
/**
 * Product tabs block render.
 *
 * Without JavaScript the tabs are plain links to each term's archive and the
 * first term's products show below. The `@wub-shop/product-tabs` module turns
 * the links into an ARIA tablist and loads other panels from the Store API
 * URL in each tab's `data-src`, the same query the first panel ran here.
 *
 * @package WubShop
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

declare( strict_types=1 );

use WubShop\WooCommerce\CommerceBlocks;

defined( 'ABSPATH' ) || exit;

$wub_shop_taxonomy = $attributes['taxonomy'] ?? 'product_cat';
if ( ! CommerceBlocks::is_tab_taxonomy( $wub_shop_taxonomy ) || ! taxonomy_exists( $wub_shop_taxonomy ) ) {
	return;
}

$wub_shop_ids  = CommerceBlocks::ids( $attributes['terms'] ?? array() );
$wub_shop_args = array(
	'taxonomy'   => $wub_shop_taxonomy,
	'hide_empty' => true,
);
if ( array() !== $wub_shop_ids ) {
	$wub_shop_args['include'] = $wub_shop_ids;
	$wub_shop_args['orderby'] = 'include';
} else {
	$wub_shop_args['number'] = 6;
	if ( is_taxonomy_hierarchical( $wub_shop_taxonomy ) ) {
		$wub_shop_args['parent']  = 0;
		$wub_shop_args['exclude'] = array( (int) get_option( 'default_product_cat', 0 ) );
	}
}

$wub_shop_terms = array_values(
	array_filter(
		(array) get_terms( $wub_shop_args ),
		static fn( $term ): bool => $term instanceof WP_Term && is_string( get_term_link( $term ) )
	)
);
if ( array() === $wub_shop_terms ) {
	return;
}

$wub_shop_limit    = CommerceBlocks::clamp( $attributes['limit'] ?? 8, 2, 24, 8 );
$wub_shop_columns  = CommerceBlocks::clamp( $attributes['columns'] ?? 4, 2, 6, 4 );
$wub_shop_order    = is_string( $attributes['order'] ?? null ) ? $attributes['order'] : 'popularity';
$wub_shop_in_stock = false !== ( $attributes['inStockOnly'] ?? true );
$wub_shop_endpoint = rest_url( 'wc/store/v1/products' );
$wub_shop_id       = wp_unique_id( 'wub-tabs-' );
$wub_shop_label    = is_string( $attributes['label'] ?? null ) ? trim( wp_strip_all_tags( $attributes['label'] ) ) : '';

$wub_shop_empty = __( 'No products here yet.', 'wub-shop' );
$wub_shop_i18n  = array(
	'loading' => __( 'Loading products…', 'wub-shop' ),
	'error'   => __( 'Products could not be loaded. Use the link below to see them.', 'wub-shop' ),
	'empty'   => $wub_shop_empty,
	/* translators: %d: number of products shown. */
	'loaded'  => __( '%d products shown.', 'wub-shop' ),
	/* translators: %d: percent saved. */
	'save'    => __( 'Save %d%%', 'wub-shop' ),
	'sale'    => __( 'Sale', 'wub-shop' ),
);

$wub_shop_tabs   = '';
$wub_shop_panels = '';
foreach ( $wub_shop_terms as $wub_shop_index => $wub_shop_term ) {
	$wub_shop_first = 0 === $wub_shop_index;
	$wub_shop_query = CommerceBlocks::tab_query( $wub_shop_taxonomy, $wub_shop_term->term_id, $wub_shop_limit, $wub_shop_order, $wub_shop_in_stock );
	$wub_shop_link  = (string) get_term_link( $wub_shop_term );
	$wub_shop_tab   = $wub_shop_id . '-tab-' . ( $wub_shop_index + 1 );
	$wub_shop_panel = $wub_shop_id . '-panel-' . ( $wub_shop_index + 1 );

	$wub_shop_tabs .= sprintf(
		'<a class="wub-product-tabs__tab" id="%1$s" href="%2$s" data-panel="%3$s" data-src="%4$s" data-skeleton="%7$d"%5$s>%6$s</a>',
		esc_attr( $wub_shop_tab ),
		esc_url( $wub_shop_link ),
		esc_attr( $wub_shop_panel ),
		esc_attr( add_query_arg( $wub_shop_query, $wub_shop_endpoint ) ),
		$wub_shop_first ? ' aria-current="true"' : '',
		esc_html( $wub_shop_term->name ),
		// Placeholder cards while the panel loads: the term's product count, capped at the limit.
		max( 1, min( $wub_shop_limit, (int) $wub_shop_term->count ) )
	);

	$wub_shop_grid = '';
	if ( $wub_shop_first ) {
		$wub_shop_products = CommerceBlocks::store_products( $wub_shop_query );
		$wub_shop_grid     = array() === $wub_shop_products
			? '<p class="wub-product-tabs__status">' . esc_html( $wub_shop_empty ) . '</p>'
			: '<ul class="wub-product-tabs__grid">' . implode( '', array_map( array( CommerceBlocks::class, 'card' ), $wub_shop_products ) ) . '</ul>';
	}

	$wub_shop_panels .= sprintf(
		'<div class="wub-product-tabs__panel" id="%1$s" data-tab="%2$s"%3$s>%4$s<p class="wub-product-tabs__more"><a href="%5$s">%6$s</a></p></div>',
		esc_attr( $wub_shop_panel ),
		esc_attr( $wub_shop_tab ),
		$wub_shop_first ? ' data-loaded' : ' hidden',
		$wub_shop_grid, // Escaped in CommerceBlocks::card().
		esc_url( $wub_shop_link ),
		/* translators: %s: category, tag or attribute value name. */
		esc_html( sprintf( __( 'View all %s', 'wub-shop' ), $wub_shop_term->name ) )
	);
}

$wub_shop_wrapper = get_block_wrapper_attributes(
	array(
		'class'     => 'wub-product-tabs',
		'style'     => '--wub-columns:' . $wub_shop_columns . ';',
		'data-i18n' => (string) wp_json_encode( $wub_shop_i18n ),
	)
);
?>
<div <?php echo $wub_shop_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
	<nav class="wub-product-tabs__list" aria-label="<?php echo esc_attr( '' !== $wub_shop_label ? $wub_shop_label : __( 'Product collections', 'wub-shop' ) ); ?>">
		<?php echo $wub_shop_tabs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above. ?>
	</nav>
	<?php echo $wub_shop_panels; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above. ?>
	<template class="wub-product-tabs__card" data-placeholder="<?php echo esc_url( wc_placeholder_img_src( 'woocommerce_thumbnail' ) ); ?>"><?php echo CommerceBlocks::card( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in CommerceBlocks::card(). ?></template>
</div>
