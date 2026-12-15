<?php
/**
 * Opt-in front-end trims: jQuery Migrate and remote web fonts.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Performance;

use WubShop\Core\Options;

/**
 * Both are off by default because they can affect plugin output:
 *
 * - `performance.remove_jquery_migrate` drops `jquery-migrate` from the
 *   front-end `jquery` dependency. Old plugins relying on removed jQuery APIs
 *   may break, so stores switch it on after checking.
 * - `performance.block_remote_fonts` dequeues stylesheets loaded from known
 *   web-font hosts and their preconnect hints. The theme's own fonts are
 *   self-hosted, so this only affects plugin-added fonts (and avoids sending
 *   visitor IP addresses to the font host).
 */
final class AssetTrim {

	/**
	 * Hosts that serve web-font stylesheets or files.
	 */
	public const FONT_HOSTS = array(
		'fonts.googleapis.com',
		'fonts.gstatic.com',
		'fonts.bunny.net',
		'use.typekit.net',
		'p.typekit.net',
		'fast.fonts.net',
		'use.fontawesome.com',
	);

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		if ( Options::get( 'performance.remove_jquery_migrate' ) ) {
			// The registry may already exist when the theme loads, so trim it before front-end enqueues.
			add_action( 'wp_enqueue_scripts', static fn() => ( new self() )->drop_migrate( wp_scripts() ), 0 );
		}
		if ( Options::get( 'performance.block_remote_fonts' ) ) {
			add_action( 'wp_print_styles', array( $this, 'dequeue_remote_fonts' ), 100 );
			add_filter( 'wp_resource_hints', array( $this, 'filter_hints' ), 100 );
		}
	}

	/**
	 * Whether a URL points at a known web-font host.
	 *
	 * @param string $url Stylesheet or hint URL (may be protocol-relative).
	 */
	public static function is_remote_font_url( string $url ): bool {
		$url  = str_starts_with( $url, '//' ) ? 'https:' . $url : $url;
		$host = parse_url( $url, PHP_URL_HOST ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Pure helper, unit tested without WordPress.
		return is_string( $host ) && in_array( strtolower( $host ), self::FONT_HOSTS, true );
	}

	/**
	 * Remove jquery-migrate from the jquery bundle on the front end.
	 *
	 * @param \WP_Scripts $scripts Script registry.
	 */
	public function drop_migrate( \WP_Scripts $scripts ): void {
		if ( is_admin() || wp_doing_ajax() || ! isset( $scripts->registered['jquery'] ) ) {
			return;
		}
		$scripts->registered['jquery']->deps = array_values( array_diff( $scripts->registered['jquery']->deps, array( 'jquery-migrate' ) ) );
	}

	/**
	 * Dequeue queued stylesheets served from a web-font host.
	 */
	public function dequeue_remote_fonts(): void {
		if ( is_admin() ) {
			return;
		}
		$styles = wp_styles();
		foreach ( $styles->queue as $handle ) {
			$src = $styles->registered[ $handle ]->src ?? '';
			if ( is_string( $src ) && self::is_remote_font_url( $src ) ) {
				wp_dequeue_style( $handle );
			}
		}
	}

	/**
	 * Drop preconnect / dns-prefetch hints to font hosts.
	 *
	 * @param array<int, string|array<string, string>> $urls Hint URLs or attribute arrays.
	 * @return array<int, string|array<string, string>>
	 */
	public function filter_hints( array $urls ): array {
		return array_values(
			array_filter(
				$urls,
				static function ( $hint ): bool {
					$href = is_array( $hint ) ? (string) ( $hint['href'] ?? '' ) : (string) $hint;
					return ! self::is_remote_font_url( $href );
				}
			)
		);
	}
}
