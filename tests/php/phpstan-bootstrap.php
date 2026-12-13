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
