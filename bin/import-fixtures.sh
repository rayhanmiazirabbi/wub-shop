#!/usr/bin/env bash
# Import the fixed demo catalogue used for benchmarks and browser tests.
#
# Uses WooCommerce's bundled sample data so every developer and CI run
# benchmarks against the same products. Requires WP-CLI and an active
# WooCommerce install. Run from anywhere inside the WordPress install:
#
#   bin/import-fixtures.sh            # import sample products
#   bin/import-fixtures.sh --reset    # delete existing products first
#
# Destructive with --reset: permanently deletes every product. Local/dev only.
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

WC_DIR="$("$WP" plugin path woocommerce --dir)"
XML="$WC_DIR/sample-data/sample_products.xml"

if [[ ! -f "$XML" ]]; then
	echo "Sample data not found at $XML" >&2
	exit 1
fi

if [[ "${1:-}" == "--reset" ]]; then
	ENV_TYPE="$("$WP" eval 'echo wp_get_environment_type();')"
	if [[ "$ENV_TYPE" == "production" ]]; then
		echo "Refusing --reset on a production environment." >&2
		exit 1
	fi
	IDS="$("$WP" post list --post_type=product,product_variation --post_status=any --format=ids)"
	if [[ -n "$IDS" ]]; then
		# shellcheck disable=SC2086
		"$WP" post delete $IDS --force
	fi
fi

if ! "$WP" plugin is-installed wordpress-importer; then
	"$WP" plugin install wordpress-importer
fi
"$WP" plugin activate wordpress-importer

"$WP" import "$XML" --authors=skip
"$WP" wc tool run regenerate_product_lookup_tables --user=1 >/dev/null 2>&1 || true

echo "Fixture catalogue imported: $("$WP" post list --post_type=product --format=count) products."
