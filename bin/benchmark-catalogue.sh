#!/usr/bin/env bash
# Time the queries a large catalogue stresses. Run after bin/generate-large-catalogue.sh.
#
#   bin/benchmark-catalogue.sh            # human-readable table
#   bin/benchmark-catalogue.sh --json     # machine-readable, for CI or diffing between runs
#
# Each case runs 5 times; the median wall time and the database query count of the last run are
# reported. Object cache is whatever the site has, so state it when you publish numbers.
# These are warm-process timings through WP-CLI, not HTTP timings: use Lighthouse CI
# (benchmarks/lighthouserc.json) for page-level numbers.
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
	echo "Refusing to flush the object cache on production." >&2
	exit 1
fi

export WUB_BENCH_JSON=0
[[ "${1:-}" == "--json" ]] && WUB_BENCH_JSON=1

"$WP" eval '
global $wpdb;
$json = "1" === getenv( "WUB_BENCH_JSON" );

$cats = get_terms( array( "taxonomy" => "product_cat", "hide_empty" => true, "number" => 1, "fields" => "slugs" ) );
$cat  = is_array( $cats ) && $cats ? $cats[0] : "";

$cases = array(
	"catalogue page 1 (24, default order)" => static fn() => new WP_Query( array( "post_type" => "product", "posts_per_page" => 24, "paged" => 1, "fields" => "ids", "no_found_rows" => false ) ),
	"catalogue page 200 (deep paging)"      => static fn() => new WP_Query( array( "post_type" => "product", "posts_per_page" => 24, "paged" => 200, "fields" => "ids" ) ),
	"catalogue sorted by price"             => static fn() => new WP_Query( array( "post_type" => "product", "posts_per_page" => 24, "fields" => "ids", "orderby" => "meta_value_num", "meta_key" => "_price", "order" => "ASC" ) ),
	"category archive"                      => static fn() => new WP_Query( array( "post_type" => "product", "posts_per_page" => 24, "fields" => "ids", "tax_query" => array( array( "taxonomy" => "product_cat", "field" => "slug", "terms" => $cat ) ) ) ),
	"in-stock only"                         => static fn() => new WP_Query( array( "post_type" => "product", "posts_per_page" => 24, "fields" => "ids", "meta_query" => array( array( "key" => "_stock_status", "value" => "instock" ) ) ) ),
	"core search (term: fixture)"           => static fn() => new WP_Query( array( "post_type" => "product", "s" => "fixture", "posts_per_page" => 24, "fields" => "ids" ) ),
	"WC product search (instant search)"    => static fn() => WC_Data_Store::load( "product" )->search_products( "fixture product 0042", "", false, false, 6 ),
	"category counts"                       => static fn() => get_terms( array( "taxonomy" => "product_cat", "hide_empty" => true ) ),
);

$out = array();
foreach ( $cases as $label => $run ) {
	$times = array();
	$q     = 0;
	for ( $i = 0; $i < 5; $i++ ) {
		wp_cache_flush(); // Cold object cache each time: worst case.
		$before = $wpdb->num_queries;
		$t      = microtime( true );
		$run();
		$times[] = ( microtime( true ) - $t ) * 1000;
		$q       = $wpdb->num_queries - $before;
	}
	sort( $times );
	$out[] = array( "case" => $label, "median_ms" => round( $times[2], 1 ), "queries" => $q );
}

$total = (int) ( new WP_Query( array( "post_type" => "product", "posts_per_page" => 1, "fields" => "ids" ) ) )->found_posts;

if ( $json ) {
	echo wp_json_encode( array( "products" => $total, "object_cache" => (bool) wp_using_ext_object_cache(), "results" => $out ), JSON_PRETTY_PRINT ) . "\n";
	return;
}
printf( "Products: %d | persistent object cache: %s\n\n", $total, wp_using_ext_object_cache() ? "yes" : "no" );
printf( "%-42s %10s %8s\n", "case", "median ms", "queries" );
foreach ( $out as $r ) {
	printf( "%-42s %10.1f %8d\n", $r["case"], $r["median_ms"], $r["queries"] );
}
'
