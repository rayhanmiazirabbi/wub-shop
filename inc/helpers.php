<?php
/**
 * Global template helpers.
 *
 * @package WubShop
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wub_shop_icon' ) ) {
	/**
	 * SVG icon markup. Attributes are escaped internally.
	 *
	 * @param string                                            $name Icon name from `assets/icons/`, e.g. `bag`.
	 * @param array{size?: int, class?: string, label?: string} $args `size` px (default 24), extra `class`,
	 *                                                              `label` for a meaningful icon (omit for decorative).
	 * @return string Markup, or '' for an unknown icon.
	 */
	function wub_shop_icon( string $name, array $args = array() ): string {
		return WubShop\Core\Theme::instance()->icons()->render( $name, $args );
	}
}

if ( ! function_exists( 'wub_shop_the_icon' ) ) {
	/**
	 * Echo an SVG icon.
	 *
	 * @param string                                            $name Icon name.
	 * @param array{size?: int, class?: string, label?: string} $args See wub_shop_icon().
	 */
	function wub_shop_the_icon( string $name, array $args = array() ): void {
		echo wub_shop_icon( $name, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in IconRegistry::render().
	}
}
