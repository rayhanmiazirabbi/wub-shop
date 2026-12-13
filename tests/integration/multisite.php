<?php
/**
 * Run with wp eval-file on both sites of an isolated two-site network.
 *
 * @package WubShop
 */

use WubShop\Core\Options;
use WubShop\Core\Starters;

defined( 'WP_CLI' ) && WP_CLI || exit;
if ( ! is_multisite() || 'local' !== wp_get_environment_type() || ! class_exists( 'WooCommerce' ) || ! class_exists( Options::class ) ) {
	WP_CLI::error( 'Requires a local multisite with the theme and WooCommerce active.' );
}
$here  = get_current_blog_id();
$other = get_sites( array( 'site__not_in' => array( $here ), 'fields' => 'ids', 'number' => 1 ) );
if ( ! $other || ! isset( Starters::all()['beauty'] ) || ! WP_Block_Type_Registry::get_instance()->is_registered( 'wub-shop/slider' ) ) {
	WP_CLI::error( 'Missing second site, starter or block.' );
}
$original = get_option( Options::NAME, null );
try {
	switch_to_blog( (int) $other[0] );
	$before = Options::get( 'checkout.layout' );
	restore_current_blog();
	$choice = 'one-column' === $before ? 'two-column' : 'one-column';
	update_option( Options::NAME, array( 'checkout' => array( 'layout' => $choice ) ) );
	$local = Options::get( 'checkout.layout' );
	switch_to_blog( (int) $other[0] );
	$remote = Options::get( 'checkout.layout' );
	restore_current_blog();
	$ok = $local === $choice && $remote === $before && Options::get( 'checkout.layout' ) === $choice;
} finally {
	if ( null === $original ) {
		delete_option( Options::NAME );
	} else {
		update_option( Options::NAME, $original );
	}
}
if ( ! $ok ) {
	WP_CLI::error( 'Options leaked across sites.' );
}
WP_CLI::success( 'Registration and option isolation passed on blog ' . $here );
