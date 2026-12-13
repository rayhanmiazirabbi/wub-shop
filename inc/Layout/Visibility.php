<?php
/**
 * Conditional visibility: a block extension.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Layout;

use WubShop\Assets\Manifest;

/**
 * Adds a `wubVisibility` attribute to every block. The editor panel
 * (`visibility-editor`) writes it; this class enforces it on the server so
 * hidden content is never sent to the browser:
 *
 * - `login`: show to everyone, signed-in visitors only, or guests only.
 * - `pages`: show only on the listed page types (empty = everywhere).
 * - `devices`: hide on mobile, tablet or desktop with CSS classes. This is the
 *   only rule decided in the browser; the markup is still sent.
 *
 * Login and page rules vary by visitor, so pages using them must not be served
 * from a shared full-page cache to both audiences (standard for stores, which
 * bypass caches for signed-in visitors).
 */
final class Visibility {

	/**
	 * Block attribute name.
	 */
	public const ATTRIBUTE = 'wubVisibility';

	/**
	 * Device keys that can be hidden.
	 */
	public const DEVICES = array( 'mobile', 'tablet', 'desktop' );

	/**
	 * Allowed login rules.
	 */
	public const LOGIN = array( 'all', 'in', 'out' );

	/**
	 * Page types a rule can target.
	 */
	public const PAGES = array( 'front', 'blog', 'shop', 'product', 'cart', 'checkout', 'account', 'other' );

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_filter( 'register_block_type_args', array( $this, 'add_attribute' ) );
		add_filter( 'render_block', array( $this, 'filter_block' ), 10, 2 );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor' ) );
	}

	/**
	 * Declare the attribute on every block type.
	 *
	 * @param mixed $args Block type arguments.
	 * @return mixed
	 */
	public function add_attribute( mixed $args ): mixed {
		if ( ! is_array( $args ) ) {
			return $args;
		}
		$attributes = isset( $args['attributes'] ) && is_array( $args['attributes'] ) ? $args['attributes'] : array();
		if ( ! isset( $attributes[ self::ATTRIBUTE ] ) ) {
			$attributes[ self::ATTRIBUTE ] = array( 'type' => 'object' );
			$args['attributes']            = $attributes;
		}
		return $args;
	}

	/**
	 * Load the editor panel.
	 */
	public function enqueue_editor(): void {
		$asset = ( new Manifest( WUB_SHOP_DIR . '/assets/build', WUB_SHOP_VERSION ) )->get( 'visibility-editor' );
		wp_enqueue_script(
			'wub-shop-visibility-editor',
			get_theme_file_uri( 'assets/build/visibility-editor.js' ),
			array_values( array_filter( $asset['dependencies'], 'is_string' ) ),
			$asset['version'],
			true
		);
		wp_set_script_translations( 'wub-shop-visibility-editor', 'wub-shop' );
	}

	/**
	 * Apply the rule to rendered output.
	 *
	 * @param mixed                $content Rendered block HTML.
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public function filter_block( mixed $content, array $block ): string {
		$content = is_string( $content ) ? $content : '';
		$raw     = $block['attrs'][ self::ATTRIBUTE ] ?? null;

		if ( null === $raw || '' === $content || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $content;
		}

		$rule = self::normalize( $raw );
		if ( ! self::is_visible( $rule, is_user_logged_in(), self::current_page() ) ) {
			return '';
		}
		return self::add_classes( $content, self::device_classes( $rule ) );
	}

	/**
	 * Clean a stored rule: unknown keys and values are dropped.
	 *
	 * @param mixed $raw Attribute value.
	 * @return array{devices: list<string>, login: string, pages: list<string>}
	 */
	public static function normalize( mixed $raw ): array {
		$raw  = is_array( $raw ) ? $raw : array();
		$rule = array(
			'devices' => array(),
			'login'   => 'all',
			'pages'   => array(),
		);

		foreach ( array(
			'devices' => self::DEVICES,
			'pages'   => self::PAGES,
		) as $key => $allowed ) {
			$values = isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ? $raw[ $key ] : array();
			foreach ( $allowed as $value ) {
				if ( in_array( $value, $values, true ) ) {
					$rule[ $key ][] = $value;
				}
			}
		}

		if ( isset( $raw['login'] ) && is_string( $raw['login'] ) && in_array( $raw['login'], self::LOGIN, true ) ) {
			$rule['login'] = $raw['login'];
		}
		return $rule;
	}

	/**
	 * Whether a rule lets the block render for this visitor and page.
	 *
	 * @param array{devices: list<string>, login: string, pages: list<string>} $rule      Normalised rule.
	 * @param bool                                                             $logged_in Visitor is signed in.
	 * @param string                                                           $page      Page type from `classify()`.
	 */
	public static function is_visible( array $rule, bool $logged_in, string $page ): bool {
		if ( 'in' === $rule['login'] && ! $logged_in ) {
			return false;
		}
		if ( 'out' === $rule['login'] && $logged_in ) {
			return false;
		}
		return array() === $rule['pages'] || in_array( $page, $rule['pages'], true );
	}

	/**
	 * CSS classes that hide the block on the chosen devices.
	 *
	 * @param array{devices: list<string>, login: string, pages: list<string>} $rule Normalised rule.
	 * @return list<string>
	 */
	public static function device_classes( array $rule ): array {
		return array_map( static fn( string $device ): string => 'wub-hide-' . $device, $rule['devices'] );
	}

	/**
	 * Add classes to the first tag of rendered markup.
	 *
	 * @param string             $html    Block HTML.
	 * @param array<int, string> $classes Classes to add.
	 */
	public static function add_classes( string $html, array $classes ): string {
		if ( array() === $classes ) {
			return $html;
		}
		$processor = new \WP_HTML_Tag_Processor( $html );
		if ( ! $processor->next_tag() ) {
			return $html;
		}
		foreach ( $classes as $class_name ) {
			$processor->add_class( $class_name );
		}
		return $processor->get_updated_html();
	}

	/**
	 * Map conditional tags to a page type. Order matters: the first true wins.
	 *
	 * @param array<string, bool> $flags Keys: front, cart, checkout, account, product, shop, blog.
	 */
	public static function classify( array $flags ): string {
		foreach ( array( 'front', 'cart', 'checkout', 'account', 'product', 'shop', 'blog' ) as $type ) {
			if ( ! empty( $flags[ $type ] ) ) {
				return $type;
			}
		}
		return 'other';
	}

	/**
	 * Page type of the current request.
	 */
	public static function current_page(): string {
		$woo = static fn( string $tag ): bool => function_exists( $tag ) && (bool) $tag();

		return self::classify(
			array(
				'front'    => is_front_page(),
				'cart'     => $woo( 'is_cart' ),
				'checkout' => $woo( 'is_checkout' ),
				'account'  => $woo( 'is_account_page' ),
				'product'  => $woo( 'is_product' ),
				'shop'     => $woo( 'is_shop' ) || $woo( 'is_product_taxonomy' ),
				'blog'     => is_home() || is_singular( 'post' ) || is_category() || is_tag() || is_author(),
			)
		);
	}
}
