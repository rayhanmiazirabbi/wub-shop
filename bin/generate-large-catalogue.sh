#!/usr/bin/env bash
# Generate a large synthetic catalogue for scale benchmarks (default 10,000 products).
#
#   bin/generate-large-catalogue.sh              # 10000 products, 10 categories
#   bin/generate-large-catalogue.sh 2000 20      # 2000 products, 20 categories
#   bin/generate-large-catalogue.sh --reset      # delete earlier generated products only
#
# Local/dev only. Refuses to run on a production environment. Products are tagged with the
# meta key _wub_fixture so --reset removes only what this script created. Names and prices
# are placeholders; they are for load and query-count tests, never for a live store.
# Requires WP-CLI and an active WooCommerce.
set -euo pipefail

WP="${WP_CLI:-wp}"

if ! command -v "$WP" >/dev/null 2>&1; then
	echo "WP-CLI not found. Install it or set WP_CLI=/path/to/wp." >&2
	exit 1
fi
if ! "$WP" plugin is-active woocommerce; then
	echo "WooCommerce must be active." >&2
	exit 1
fi
if [[ "$("$WP" eval 'echo wp_get_environment_type();')" == "production" ]]; then
	echo "Refusing to run on a production environment." >&2
	exit 1
fi

if [[ "${1:-}" == "--reset" ]]; then
	IDS="$("$WP" post list --post_type=product --post_status=any --meta_key=_wub_fixture --meta_value=1 --format=ids)"
	if [[ -n "$IDS" ]]; then
		# shellcheck disable=SC2086
		"$WP" post delete $IDS --force
	fi
	echo "Generated fixtures removed."
	exit 0
fi

COUNT="${1:-10000}"
CATS="${2:-10}"

if ! [[ "$COUNT" =~ ^[0-9]+$ && "$CATS" =~ ^[0-9]+$ && "$COUNT" -gt 0 && "$CATS" -gt 0 ]]; then
	echo "Usage: $0 [product-count] [category-count] | --reset" >&2
	exit 1
fi

export WUB_FIXTURE_COUNT="$COUNT"
export WUB_FIXTURE_CATS="$CATS"

# One PHP process, WC CRUD only (no direct SQL), with caches flushed between batches to hold memory flat.
"$WP" eval '
$count = (int) getenv( "WUB_FIXTURE_COUNT" );
$cats  = (int) getenv( "WUB_FIXTURE_CATS" );
wp_defer_term_counting( true );
wp_suspend_cache_invalidation( true );

$term_ids = array();
for ( $c = 1; $c <= $cats; $c++ ) {
	$term = term_exists( "Fixture category $c", "product_cat" );
	if ( ! $term ) {
		$term = wp_insert_term( "Fixture category $c", "product_cat" );
	}
	$term_ids[] = (int) ( is_array( $term ) ? $term["term_id"] : $term );
}

for ( $i = 1; $i <= $count; $i++ ) {
	$p = new WC_Product_Simple();
	$p->set_name( sprintf( "Fixture product %05d", $i ) );
	$p->set_sku( sprintf( "FIX-%05d", $i ) );
	$p->set_regular_price( (string) ( 5 + ( $i % 95 ) ) );
	$p->set_manage_stock( true );
	$p->set_stock_quantity( $i % 40 );
	$p->set_stock_status( ( $i % 40 ) > 0 ? "instock" : "outofstock" );
	$p->set_category_ids( array( $term_ids[ $i % $cats ] ) );
	$p->set_status( "publish" );
	$p->update_meta_data( "_wub_fixture", "1" );
	$p->save();

	if ( 0 === $i % 500 ) {
		wp_suspend_cache_invalidation( false );
		wp_cache_flush();
		wp_suspend_cache_invalidation( true );
		WP_CLI::log( "$i / $count" );
	}
}

wp_suspend_cache_invalidation( false );
wp_defer_term_counting( false );
WP_CLI::success( "Created $count products." );
'

"$WP" wc tool run regenerate_product_lookup_tables --user=1 >/dev/null 2>&1 || true
echo "Done: $("$WP" post list --post_type=product --meta_key=_wub_fixture --meta_value=1 --format=count) generated products."
