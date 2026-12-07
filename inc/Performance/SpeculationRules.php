<?php
/**
 * Speculation Rules tuning.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Performance;

/**
 * WordPress 6.8+ prints Speculation Rules itself (feature-detected by the
 * browser, ignored elsewhere). This class only tunes core's output: prefetch
 * with moderate eagerness, and no speculation for pages that are personal,
 * stateful or change the cart (cart, checkout, account, logout, add-to-cart).
 *
 * Filters:
 * - `wub_shop_speculation_eagerness`: `conservative`, `moderate` (default) or `off`.
 * - `wub_shop_speculation_exclude_paths`: extra home-relative path patterns.
 */
final class SpeculationRules {

	/**
	 * Eagerness values the theme allows. `eager`/`immediate` over-fetch on a store.
	 */
	private const EAGERNESS = array( 'conservative', 'moderate' );

	/**
	 * Home-relative patterns always excluded, whether or not WooCommerce is active.
	 */
	private const STATIC_EXCLUDES = array(
		'/cart',
		'/cart/*',
		'/checkout',
		'/checkout/*',
		'/my-account',
		'/my-account/*',
		'/wp-login.php',
		'/*logout*',
		'/*add-to-cart*',
		'/*remove_item*',
		'/*wc-api*',
	);

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_filter( 'wp_speculation_rules_configuration', array( $this, 'configuration' ) );
		add_filter( 'wp_speculation_rules_href_exclude_paths', array( $this, 'exclude_paths' ) );
	}

	/**
	 * Set prefetch mode and eagerness, or disable speculation.
	 *
	 * @param mixed $config Core configuration (array or null).
	 * @return array{mode: string, eagerness: string}|null
	 */
	public function configuration( mixed $config ): ?array {
		if ( null === $config ) {
			return null;
		}

		$eagerness = apply_filters( 'wub_shop_speculation_eagerness', 'moderate' );
		if ( 'off' === $eagerness ) {
			return null;
		}

		return array(
			'mode'      => 'prefetch',
			'eagerness' => self::eagerness( $eagerness ),
		);
	}

	/**
	 * Add store exclusions to core's list.
	 *
	 * @param mixed $paths Core exclusions.
	 * @return list<string>
	 */
	public function exclude_paths( mixed $paths ): array {
		$extra = apply_filters( 'wub_shop_speculation_exclude_paths', array() );

		return self::merge(
			is_array( $paths ) ? $paths : array(),
			self::STATIC_EXCLUDES,
			self::woocommerce_paths(),
			is_array( $extra ) ? $extra : array()
		);
	}

	/**
	 * Cart, checkout and account paths as configured in WooCommerce (pages can be renamed).
	 *
	 * @return list<string>
	 */
	private static function woocommerce_paths(): array {
		if ( ! function_exists( 'wc_get_page_permalink' ) ) {
			return array();
		}

		$paths = array();
		foreach ( array( 'cart', 'checkout', 'myaccount' ) as $page ) {
			$path = self::relative_path( (string) wc_get_page_permalink( $page ), home_url() );
			if ( null !== $path ) {
				array_push( $paths, $path, $path . '/*' );
			}
		}
		return $paths;
	}

	/**
	 * Valid eagerness, falling back to moderate.
	 *
	 * @param mixed $value Candidate value.
	 */
	public static function eagerness( mixed $value ): string {
		return is_string( $value ) && in_array( $value, self::EAGERNESS, true ) ? $value : 'moderate';
	}

	/**
	 * Home-relative path of a URL without trailing slash, or null when it is
	 * off-site or the home page itself.
	 *
	 * @param string $url  Absolute URL.
	 * @param string $home Home URL.
	 */
	public static function relative_path( string $url, string $home ): ?string {
		$home = rtrim( $home, '/' );
		if ( '' === $home || ! str_starts_with( $url, $home . '/' ) ) {
			return null;
		}

		$path = (string) strtok( substr( $url, strlen( $home ) ), '?#' );
		$path = '/' . trim( $path, '/' );

		return '/' === $path ? null : $path;
	}

	/**
	 * Merge string lists, keeping unique non-empty values in order.
	 *
	 * @param array<mixed> ...$lists Lists to merge.
	 * @return list<string>
	 */
	public static function merge( array ...$lists ): array {
		$merged = array();
		foreach ( $lists as $list ) {
			foreach ( $list as $path ) {
				if ( is_string( $path ) && '' !== $path ) {
					$merged[ $path ] = true;
				}
			}
		}
		return array_map( 'strval', array_keys( $merged ) );
	}
}
