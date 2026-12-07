<?php
/**
 * Title: No products found
 * Slug: wub-shop/no-products
 * Inserter: no
 *
 * Shown when a catalogue, search or filtered view has no products. Suggestions
 * come from real store data (categories, best sellers); nothing is invented.
 *
 * @package WubShop
 */

global $wp;

$wub_shop_query     = (string) wp_parse_url( add_query_arg( array() ), PHP_URL_QUERY );
$wub_shop_filtered  = '' !== $wub_shop_query && ! in_array( $wub_shop_query, array( 'wub_view=grid', 'wub_view=list' ), true );
$wub_shop_search    = get_search_query();
$wub_shop_clear_url = home_url( trailingslashit( $wp->request ) );
?>
<!-- wp:group {"className":"wub-empty-state","layout":{"type":"constrained","contentSize":"40rem"}} -->
<div class="wp-block-group wub-empty-state">
	<!-- wp:heading {"textAlign":"center","level":2} -->
	<h2 class="wp-block-heading has-text-align-center"><?php esc_html_e( 'No products found', 'wub-shop' ); ?></h2>
	<!-- /wp:heading -->
	<!-- wp:paragraph {"align":"center"} -->
	<p class="has-text-align-center">
		<?php
		if ( '' !== $wub_shop_search ) {
			/* translators: %s: the shopper's search terms. */
			echo esc_html( sprintf( __( 'Nothing matched "%s". Check the spelling, try a shorter or more general term, or browse the categories below.', 'wub-shop' ), $wub_shop_search ) );
		} elseif ( $wub_shop_filtered ) {
			esc_html_e( 'No products match the filters you selected. Remove a filter, or clear them all to see everything.', 'wub-shop' );
		} else {
			esc_html_e( 'There are no products here yet. Try another category or head back to the shop.', 'wub-shop' );
		}
		?>
	</p>
	<!-- /wp:paragraph -->
	<?php if ( $wub_shop_filtered ) : ?>
	<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
	<div class="wp-block-buttons">
		<!-- wp:button -->
		<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $wub_shop_clear_url ); ?>"><?php esc_html_e( 'Clear all filters', 'wub-shop' ); ?></a></div>
		<!-- /wp:button -->
	</div>
	<!-- /wp:buttons -->
	<?php endif; ?>
	<!-- wp:heading {"textAlign":"center","level":3,"fontSize":"large"} -->
	<h3 class="wp-block-heading has-text-align-center has-large-font-size"><?php esc_html_e( 'Browse categories', 'wub-shop' ); ?></h3>
	<!-- /wp:heading -->
	<!-- wp:woocommerce/product-categories {"hasCount":false,"hasEmpty":false,"isHierarchical":false} /-->
	<!-- wp:heading {"textAlign":"center","level":3,"fontSize":"large"} -->
	<h3 class="wp-block-heading has-text-align-center has-large-font-size"><?php esc_html_e( 'Best sellers', 'wub-shop' ); ?></h3>
	<!-- /wp:heading -->
	<!-- wp:woocommerce/product-best-sellers {"columns":4,"rows":1} /-->
</div>
<!-- /wp:group -->
