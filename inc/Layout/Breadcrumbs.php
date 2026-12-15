<?php
/**
 * Breadcrumb source: WooCommerce, an SEO plugin, or none.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Layout;

use WubShop\Core\Options;

/**
 * Templates place `woocommerce/breadcrumbs`. This filters that block so the
 * store can hide it, or (in `auto` mode) swap in Yoast SEO or Rank Math
 * breadcrumbs when that plugin's breadcrumbs are switched on, so the visible
 * trail matches the plugin's BreadcrumbList schema.
 */
final class Breadcrumbs {

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_filter( 'render_block_woocommerce/breadcrumbs', array( $this, 'render' ) );
	}

	/**
	 * Which breadcrumb source to use.
	 *
	 * @param string $mode     Option value: `auto`, `woocommerce` or `off`.
	 * @param bool   $yoast    Yoast SEO breadcrumbs are available and enabled.
	 * @param bool   $rankmath Rank Math breadcrumbs are available and enabled.
	 * @return string `yoast`, `rankmath`, `woocommerce` or `off`.
	 */
	public static function provider( string $mode, bool $yoast, bool $rankmath ): string {
		if ( 'off' === $mode ) {
			return 'off';
		}
		if ( 'auto' === $mode ) {
			if ( $yoast ) {
				return 'yoast';
			}
			if ( $rankmath ) {
				return 'rankmath';
			}
		}
		return 'woocommerce';
	}

	/**
	 * Replace or hide the WooCommerce breadcrumbs block.
	 *
	 * @param string $content Block markup.
	 */
	public function render( string $content ): string {
		$provider = self::provider( (string) Options::get( 'general.breadcrumbs' ), self::yoast_enabled(), self::rankmath_enabled() );

		if ( 'off' === $provider ) {
			return '';
		}
		if ( 'yoast' === $provider ) {
			$trail = (string) yoast_breadcrumb( '', '', false );
			return '' === trim( $trail ) ? $content : '<nav class="wub-breadcrumbs wub-breadcrumbs--yoast" aria-label="' . esc_attr__( 'Breadcrumb', 'wub-shop' ) . '">' . $trail . '</nav>';
		}
		if ( 'rankmath' === $provider ) {
			$trail = (string) rank_math_get_breadcrumbs();
			return '' === trim( $trail ) ? $content : '<div class="wub-breadcrumbs wub-breadcrumbs--rankmath">' . $trail . '</div>';
		}
		return $content;
	}

	/**
	 * Yoast SEO is active with breadcrumbs switched on.
	 */
	private static function yoast_enabled(): bool {
		if ( ! function_exists( 'yoast_breadcrumb' ) ) {
			return false;
		}
		if ( current_theme_supports( 'yoast-seo-breadcrumbs' ) ) {
			return true;
		}
		$titles = get_option( 'wpseo_titles' );
		return is_array( $titles ) && ! empty( $titles['breadcrumbs-enable'] );
	}

	/**
	 * Rank Math is active with breadcrumbs switched on.
	 */
	private static function rankmath_enabled(): bool {
		if ( ! function_exists( 'rank_math_get_breadcrumbs' ) ) {
			return false;
		}
		$general = get_option( 'rank-math-options-general' );
		return is_array( $general ) && 'on' === ( $general['breadcrumbs'] ?? '' );
	}
}
