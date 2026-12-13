<?php
/**
 * Dark mode: follows the system or a manual toggle.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Layout;

use WubShop\Core\Options;
use WubShop\Core\Theme;

/**
 * Dark colours come from the `styles/dark.json` style variation, so there is one
 * source for the dark palette. This class prints them as overrides of the
 * palette custom properties, so no block CSS needs a dark variant.
 *
 * - `system`: applies inside `prefers-color-scheme: dark`.
 * - `manual`: applies when `<html data-wub-theme="dark">`, set by the
 *   `wub-shop/dark-mode-toggle` block and remembered in localStorage. A tiny
 *   inline script restores the choice before first paint to avoid a flash.
 */
final class DarkMode {

	/**
	 * Theme-relative path of the dark palette.
	 */
	public const FILE = 'styles/dark.json';

	/**
	 * Local storage key holding `dark` or `light`.
	 */
	public const STORAGE_KEY = 'wub-theme';

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'wp_head', array( $this, 'print_head' ), 3 );
		Theme::instance()->assets()->add_module( '@wub-shop/dark-mode', 'dark-mode' );
	}

	/**
	 * Register the toggle block.
	 */
	public function register_block(): void {
		register_block_type( WUB_SHOP_DIR . '/blocks/dark-mode-toggle' );
	}

	/**
	 * Print the override CSS (and restore script in manual mode).
	 */
	public function print_head(): void {
		$mode = (string) Options::get( 'general.dark_mode' );
		if ( 'off' === $mode ) {
			return;
		}

		$css = self::css( $mode, self::palette( WUB_SHOP_DIR . '/' . self::FILE ) );
		if ( '' === $css ) {
			return;
		}

		printf( "<style id=\"wub-shop-dark\">%s</style>\n", $css ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from validated hex colours and slugs only.

		if ( 'manual' === $mode ) {
			wp_print_inline_script_tag( self::restore_script() );
		}
	}

	/**
	 * Read the palette (slug => hex) from a style variation file.
	 *
	 * @param string $path Absolute path.
	 * @return array<string, string>
	 */
	public static function palette( string $path ): array {
		$json = is_readable( $path ) ? file_get_contents( $path ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$data = false === $json ? null : json_decode( $json, true );
		$list = is_array( $data ) ? ( $data['settings']['color']['palette'] ?? array() ) : array();

		$palette = array();
		foreach ( is_array( $list ) ? $list : array() as $entry ) {
			if ( is_array( $entry ) && isset( $entry['slug'], $entry['color'] ) && is_string( $entry['slug'] ) && is_string( $entry['color'] )
				&& 1 === preg_match( '/^[a-z0-9-]+$/', $entry['slug'] ) && 1 === preg_match( '/^#[0-9a-fA-F]{6}$/', $entry['color'] ) ) {
				$palette[ $entry['slug'] ] = $entry['color'];
			}
		}
		return $palette;
	}

	/**
	 * Override CSS for a mode.
	 *
	 * @param string                $mode    `system` or `manual`.
	 * @param array<string, string> $palette Slug => hex.
	 */
	public static function css( string $mode, array $palette ): string {
		if ( array() === $palette || ! in_array( $mode, array( 'system', 'manual' ), true ) ) {
			return '';
		}

		$declarations = 'color-scheme:dark;';
		foreach ( $palette as $slug => $color ) {
			$declarations .= sprintf( '--wp--preset--color--%s:%s;', $slug, $color );
		}

		if ( 'manual' === $mode ) {
			return ':root[data-wub-theme="dark"]{' . $declarations . '}';
		}
		return '@media (prefers-color-scheme:dark){:root:not([data-wub-theme="light"]){' . $declarations . '}}';
	}

	/**
	 * Inline script that applies the saved choice before first paint.
	 */
	public static function restore_script(): string {
		return "try{var t=localStorage.getItem('" . self::STORAGE_KEY . "');if(t==='dark'||t==='light'){document.documentElement.setAttribute('data-wub-theme',t)}}catch(e){}";
	}
}
