<?php
/**
 * Language switcher render.
 *
 * @package WubShop
 */

declare( strict_types=1 );

use WubShop\Integrations\Switchers;

defined( 'ABSPATH' ) || exit;

$wub_shop_html = Switchers::render( 'language' );
if ( '' === $wub_shop_html ) {
	return;
}

echo $wub_shop_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plugin-rendered switcher; wrapper escaped in Switchers::render().
