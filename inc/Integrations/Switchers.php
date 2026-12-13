<?php
/**
 * Language and currency switcher integrations.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Integrations;

use WubShop\Core\Options;

/**
 * The theme builds no translation or multi-currency logic. It detects the
 * common plugins, renders their own switcher through the plugin's public API
 * or shortcode inside the `wub-shop/language-switcher` and
 * `wub-shop/currency-switcher` blocks, and places those blocks in the header or
 * footer according to the Integrations options. A block renders nothing when
 * no supported plugin is active.
 */
final class Switchers {

	/**
	 * Supported plugins. `check` is `function:<name>`, `class:<name>` or `constant:<name>`;
	 * `render` is `shortcode:<tag>`, or a handler id used in `render_plugin()`.
	 */
	public const PLUGINS = array(
		'language' => array(
			'polylang'       => array(
				'label'  => 'Polylang',
				'check'  => 'function:pll_the_languages',
				'render' => 'polylang',
			),
			'wpml'           => array(
				'label'  => 'WPML',
				'check'  => 'constant:ICL_SITEPRESS_VERSION',
				'render' => 'wpml',
			),
			'translatepress' => array(
				'label'  => 'TranslatePress',
				'check'  => 'class:TRP_Translate_Press',
				'render' => 'shortcode:language-switcher',
			),
		),
		'currency' => array(
			'wcml'  => array(
				'label'  => 'WPML WooCommerce Multilingual',
				'check'  => 'constant:WCML_VERSION',
				'render' => 'shortcode:currency_switcher',
			),
			'curcy' => array(
				'label'  => 'CURCY / WooCommerce Multi Currency',
				'check'  => 'class:WOOMULTI_CURRENCY_F',
				'render' => 'shortcode:woo_multi_currency',
			),
			'aelia' => array(
				'label'  => 'Aelia Currency Switcher',
				'check'  => 'class:WC_Aelia_CurrencySwitcher',
				'render' => 'shortcode:aelia_currency_selector_widget',
			),
			'woocs' => array(
				'label'  => 'FOX - Currency Switcher',
				'check'  => 'class:WOOCS',
				'render' => 'shortcode:woocs',
			),
		),
	);

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_blocks' ) );
	}

	/**
	 * Register both blocks.
	 */
	public function register_blocks(): void {
		register_block_type( WUB_SHOP_DIR . '/blocks/language-switcher' );
		register_block_type( WUB_SHOP_DIR . '/blocks/currency-switcher' );
	}

	/**
	 * Whether a `check` expression passes.
	 *
	 * @param string                                $check  E.g. `class:WOOCS`.
	 * @param (callable(string, string): bool)|null $exists Test double: (kind, name) => bool.
	 */
	public static function check_passes( string $check, ?callable $exists = null ): bool {
		$exists ??= static fn( string $kind, string $name ): bool => match ( $kind ) {
			'function' => function_exists( $name ),
			'class'    => class_exists( $name, false ),
			'constant' => defined( $name ),
			default    => false,
		};

		$parts = explode( ':', $check, 2 );
		return 2 === count( $parts ) && $exists( $parts[0], $parts[1] );
	}

	/**
	 * First active plugin of a kind.
	 *
	 * @param string                                $kind   `language` or `currency`.
	 * @param (callable(string, string): bool)|null $exists Test double.
	 * @return array{id: string, label: string, render: string}|null
	 */
	public static function detect( string $kind, ?callable $exists = null ): ?array {
		foreach ( self::PLUGINS[ $kind ] ?? array() as $id => $plugin ) {
			if ( self::check_passes( $plugin['check'], $exists ) ) {
				return array(
					'id'     => $id,
					'label'  => $plugin['label'],
					'render' => $plugin['render'],
				);
			}
		}
		return null;
	}

	/**
	 * Active integrations, for the system status screen.
	 *
	 * @return array<string, string> Kind => plugin label.
	 */
	public static function active(): array {
		$active = array();
		foreach ( array_keys( self::PLUGINS ) as $kind ) {
			$plugin = self::detect( $kind );
			if ( null !== $plugin ) {
				$active[ $kind ] = $plugin['label'];
			}
		}
		return $active;
	}

	/**
	 * Whether the switcher belongs in a location.
	 *
	 * @param string $kind     `language` or `currency`.
	 * @param string $location `header` or `footer`.
	 */
	public static function placed_in( string $kind, string $location ): bool {
		return Options::get( 'integrations.' . $kind . '_position' ) === $location;
	}

	/**
	 * Markup of the detected plugin's switcher, wrapped in a labelled landmark.
	 *
	 * @param string $kind `language` or `currency`.
	 */
	public static function render( string $kind ): string {
		$plugin = self::detect( $kind );
		if ( null === $plugin ) {
			return '';
		}

		$html = self::render_plugin( $plugin['render'] );
		if ( '' === trim( $html ) ) {
			return '';
		}

		$label = 'language' === $kind ? __( 'Language', 'wub-shop' ) : __( 'Currency', 'wub-shop' );
		// The markup is the switcher plugin's own output and may contain form controls, so it is not run through wp_kses.
		return sprintf( '<div class="wub-switcher wub-switcher--%1$s" role="group" aria-label="%2$s">%3$s</div>', esc_attr( $kind ), esc_attr( $label ), $html );
	}

	/**
	 * Call the plugin's public API.
	 *
	 * @param string $handler `polylang`, `wpml` or `shortcode:<tag>`.
	 */
	private static function render_plugin( string $handler ): string {
		if ( 'polylang' === $handler ) {
			$list = function_exists( 'pll_the_languages' ) ? pll_the_languages(
				array(
					'echo'          => 0,
					'hide_if_empty' => 0,
				)
			) : '';
			return is_string( $list ) && '' !== $list ? '<ul class="wub-switcher__list">' . $list . '</ul>' : '';
		}

		if ( 'wpml' === $handler ) {
			ob_start();
			do_action( 'wpml_add_language_selector' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's public API action.
			return (string) ob_get_clean();
		}

		if ( str_starts_with( $handler, 'shortcode:' ) ) {
			$tag = substr( $handler, 10 );
			return shortcode_exists( $tag ) ? do_shortcode( '[' . $tag . ']' ) : '';
		}
		return '';
	}
}
