<?php
/**
 * Constants defined at runtime that PHPStan cannot see.
 *
 * @package WubShop
 */

define( 'WUB_SHOP_VERSION', '0.0.0' );
define( 'WUB_SHOP_DIR', dirname( __DIR__, 2 ) );

if ( ! function_exists( 'pll_the_languages' ) ) {
	/**
	 * Polylang language list; stubbed so static analysis can resolve the optional integration.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return string|array<int, mixed>|false
	 */
	function pll_the_languages( array $args = array() ) { // phpcs:ignore
		return false;
	}
}

if ( ! function_exists( 'yoast_breadcrumb' ) ) {
	/**
	 * Yoast SEO breadcrumbs; stubbed for the optional breadcrumb integration.
	 *
	 * @param string $before  Markup before the trail.
	 * @param string $after   Markup after the trail.
	 * @param bool   $display Echo instead of return.
	 * @return string|void
	 */
	function yoast_breadcrumb( $before = '', $after = '', $display = true ) { // phpcs:ignore
		return '';
	}
}

if ( ! function_exists( 'rank_math_get_breadcrumbs' ) ) {
	/**
	 * Rank Math breadcrumbs; stubbed for the optional breadcrumb integration.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return string
	 */
	function rank_math_get_breadcrumbs( $args = array() ) { // phpcs:ignore
		return '';
	}
}
