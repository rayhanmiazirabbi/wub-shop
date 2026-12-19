<?php
/**
 * Theme options: schema, defaults, sanitisation and reading.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Core;

/**
 * One option (`wub_shop_options`) holds every behaviour toggle, grouped:
 * `general`, `header`, `performance`. The schema below is the single source
 * for defaults, validation, sanitisation and the REST/JSON schema used by the
 * admin app. Read values with `Options::get( 'header.sticky' )`.
 */
final class Options {

	/**
	 * Option name in `wp_options`.
	 */
	public const NAME = 'wub_shop_options';

	/**
	 * Schema field keyword to JSON schema keyword.
	 */
	private const JSON_KEYWORDS = array(
		'enum' => 'enum',
		'min'  => 'minimum',
		'max'  => 'maximum',
	);

	/**
	 * Settings schema. Each leaf: type (`boolean`|`string`|`integer`), default,
	 * and optionally `enum`, `min`, `max`. Labels live in the admin app so they can be translated.
	 *
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	public static function schema(): array {
		return array(
			'general'      => array(
				'content_width' => array(
					'type'    => 'integer',
					'default' => 0,
					'min'     => 0,
					'max'     => 2000,
				),
				'dark_mode'     => array(
					'type'    => 'string',
					'default' => 'off',
					'enum'    => array( 'off', 'manual', 'system' ),
				),
				'back_to_top'   => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'breadcrumbs'   => array(
					'type'    => 'string',
					'default' => 'auto',
					'enum'    => array( 'auto', 'woocommerce', 'off' ),
				),
			),
			'header'       => array(
				'sticky'        => array(
					'type'    => 'string',
					'default' => 'always',
					'enum'    => array( 'off', 'always' ),
				),
				'variant'       => array(
					'type'    => 'string',
					'default' => 'default',
					'enum'    => array( 'default', 'centered', 'minimal' ),
				),
				'front_variant' => array(
					'type'    => 'string',
					'default' => 'inherit',
					'enum'    => array( 'inherit', 'default', 'centered', 'minimal' ),
				),
				'login_modal'   => array(
					'type'    => 'boolean',
					'default' => true,
				),
			),
			'footer'       => array(
				'variant'   => array(
					'type'    => 'string',
					'default' => 'default',
					'enum'    => array( 'default', 'minimal' ),
				),
				'facebook'  => array(
					'type'    => 'string',
					'default' => '',
					'pattern' => '^https?:\\/\\/[^\\s]+$',
				),
				'instagram' => array(
					'type'    => 'string',
					'default' => '',
					'pattern' => '^https?:\\/\\/[^\\s]+$',
				),
				'youtube'   => array(
					'type'    => 'string',
					'default' => '',
					'pattern' => '^https?:\\/\\/[^\\s]+$',
				),
				'tiktok'    => array(
					'type'    => 'string',
					'default' => '',
					'pattern' => '^https?:\\/\\/[^\\s]+$',
				),
				'x'         => array(
					'type'    => 'string',
					'default' => '',
					'pattern' => '^https?:\\/\\/[^\\s]+$',
				),
				'email'     => array(
					'type'    => 'string',
					'default' => '',
					'pattern' => '^[^@\\s]+@[^@\\s]+\\.[^@\\s]+$',
				),
				'phone'     => array(
					'type'    => 'string',
					'default' => '',
					'pattern' => '^\\+?[0-9 ()\\-]{5,24}$',
				),
				'address'   => array(
					'type'    => 'string',
					'default' => '',
				),
			),
			'blog'         => array(
				'layout'          => array(
					'type'    => 'string',
					'default' => 'grid',
					'enum'    => array( 'list', 'grid' ),
				),
				'excerpt_length'  => array(
					'type'    => 'integer',
					'default' => 30,
					'min'     => 10,
					'max'     => 200,
				),
				'show_excerpt'    => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'show_date'       => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'show_author'     => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'show_categories' => array(
					'type'    => 'boolean',
					'default' => false,
				),
			),
			'integrations' => array(
				'whatsapp'          => array(
					'type'    => 'string',
					'default' => '',
					'pattern' => '^\\+?[1-9][0-9]{6,14}$',
				),
				'language_position' => array(
					'type'    => 'string',
					'default' => 'header',
					'enum'    => array( 'off', 'header', 'footer' ),
				),
				'currency_position' => array(
					'type'    => 'string',
					'default' => 'header',
					'enum'    => array( 'off', 'header', 'footer' ),
				),
			),
			'shop'         => array(
				'view'           => array(
					'type'    => 'string',
					'default' => 'grid',
					'enum'    => array( 'grid', 'list' ),
				),
				'pagination'     => array(
					'type'    => 'string',
					'default' => 'numbered',
					'enum'    => array( 'numbered', 'load_more', 'infinite' ),
				),
				'card_glass'     => array(
					'type'    => 'string',
					'default' => 'frosted',
					'enum'    => array( 'off', 'subtle', 'frosted' ),
				),
				'hover_image'    => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'columns'        => array(
					'type'    => 'integer',
					'default' => 4,
					'min'     => 2,
					'max'     => 6,
				),
				'columns_mobile' => array(
					'type'    => 'integer',
					'default' => 2,
					'min'     => 1,
					'max'     => 2,
				),
				'per_page'       => array(
					'type'    => 'integer',
					'default' => 12,
					'min'     => 4,
					'max'     => 60,
				),
				'sale_format'    => array(
					'type'    => 'string',
					'default' => 'both',
					'enum'    => array( 'both', 'percent', 'amount', 'off' ),
				),
				'new_badge_days' => array(
					'type'    => 'integer',
					'default' => 0,
					'min'     => 0,
					'max'     => 90,
				),
				'show_rating'    => array(
					'type'    => 'boolean',
					'default' => false,
				),
			),
			'product'      => array(
				'gallery_zoom'    => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'gallery_layout'  => array(
					'type'    => 'string',
					'default' => 'thumbs-below',
					'enum'    => array( 'thumbs-below', 'thumbs-side' ),
				),
				'share'           => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'trust_shipping'  => array(
					'type'    => 'string',
					'default' => '',
					'pattern' => '^[^<>]{0,120}$',
				),
				'trust_returns'   => array(
					'type'    => 'string',
					'default' => '',
					'pattern' => '^[^<>]{0,120}$',
				),
				'trust_guarantee' => array(
					'type'    => 'string',
					'default' => '',
					'pattern' => '^[^<>]{0,120}$',
				),
			),
			'popup'        => array(
				'enabled'   => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'image'     => array(
					'type'    => 'integer',
					'default' => 0,
					'min'     => 0,
					'max'     => PHP_INT_MAX,
				),
				'heading'   => array(
					'type'    => 'string',
					'default' => '',
				),
				'text'      => array(
					'type'    => 'string',
					'default' => '',
				),
				'button'    => array(
					'type'    => 'string',
					'default' => '',
				),
				'link'      => array(
					'type'    => 'string',
					'default' => '',
					'pattern' => '^(https?:\\/\\/|\\/)[^\\s"<>]*$',
				),
				'trigger'   => array(
					'type'    => 'string',
					'default' => 'delay',
					'enum'    => array( 'delay', 'exit' ),
				),
				'delay'     => array(
					'type'    => 'integer',
					'default' => 5,
					'min'     => 0,
					'max'     => 120,
				),
				'frequency' => array(
					'type'    => 'integer',
					'default' => 7,
					'min'     => 0,
					'max'     => 365,
				),
				'pages'     => array(
					'type'    => 'string',
					'default' => 'all',
					'enum'    => array( 'all', 'front', 'shop' ),
				),
			),
			'social_proof' => array(
				'recent_sales' => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'days'         => array(
					'type'    => 'integer',
					'default' => 7,
					'min'     => 1,
					'max'     => 30,
				),
				'limit'        => array(
					'type'    => 'integer',
					'default' => 5,
					'min'     => 1,
					'max'     => 20,
				),
				'location'     => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'delay'        => array(
					'type'    => 'integer',
					'default' => 8,
					'min'     => 0,
					'max'     => 120,
				),
				'interval'     => array(
					'type'    => 'integer',
					'default' => 15,
					'min'     => 5,
					'max'     => 300,
				),
			),
			'checkout'     => array(
				'cart_drawer'         => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'layout'              => array(
					'type'    => 'string',
					'default' => 'two-column',
					'enum'    => array( 'two-column', 'one-column', 'express-first' ),
				),
				'focused'             => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'sticky_place_order'  => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'editable_summary'    => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'cross_sells'         => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'cross_sell_products' => array(
					'type'    => 'string',
					'default' => '',
					'pattern' => '^[0-9,\s]*$',
				),
				'cross_sell_category' => array(
					'type'    => 'string',
					'default' => '',
					'pattern' => '^[^<>"\'&]*$',
				),
				'trust_badges'        => array(
					'type'    => 'boolean',
					'default' => true,
				),
			),
			'performance'  => array(
				'speculation'           => array(
					'type'    => 'string',
					'default' => 'moderate',
					'enum'    => array( 'off', 'conservative', 'moderate' ),
				),
				'view_transitions'      => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'remove_emoji'          => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'remove_oembed'         => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'preload_font'          => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'blur_placeholder'      => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'remove_jquery_migrate' => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'block_remote_fonts'    => array(
					'type'    => 'boolean',
					'default' => false,
				),
			),
		);
	}

	/**
	 * Default values, grouped like the schema.
	 *
	 * @return array<string, array<string, bool|int|string>>
	 */
	public static function defaults(): array {
		$defaults = array();
		foreach ( self::schema() as $group => $fields ) {
			foreach ( $fields as $key => $field ) {
				$defaults[ $group ][ $key ] = $field['default'];
			}
		}
		return $defaults;
	}

	/**
	 * Validate stored or submitted data: unknown keys are dropped, invalid
	 * values fall back to their default, valid ones are coerced to their type.
	 *
	 * @param mixed $value Raw value.
	 * @return array<string, array<string, bool|int|string>>
	 */
	public static function sanitize( mixed $value ): array {
		$input  = is_array( $value ) ? $value : array();
		$result = self::defaults();

		foreach ( self::schema() as $group => $fields ) {
			$group_input = isset( $input[ $group ] ) && is_array( $input[ $group ] ) ? $input[ $group ] : array();

			foreach ( $fields as $key => $field ) {
				if ( array_key_exists( $key, $group_input ) ) {
					$result[ $group ][ $key ] = self::coerce( $group_input[ $key ], $field );
				}
			}
		}
		return $result;
	}

	/**
	 * Coerce one value to its field type, or return the field default.
	 *
	 * @param mixed                $value Raw value.
	 * @param array<string, mixed> $field Field schema.
	 * @return bool|int|string
	 */
	private static function coerce( mixed $value, array $field ): bool|int|string {
		$default = $field['default'];

		switch ( $field['type'] ) {
			case 'boolean':
				$bool = filter_var( $value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
				return is_bool( $bool ) ? $bool : (bool) $default;

			case 'integer':
				$int = filter_var( $value, FILTER_VALIDATE_INT );
				if ( false === $int ) {
					return (int) $default;
				}
				return max( (int) ( $field['min'] ?? PHP_INT_MIN ), min( (int) ( $field['max'] ?? PHP_INT_MAX ), $int ) );

			default:
				if ( ! is_string( $value ) ) {
					return (string) $default;
				}
				$value = trim( $value );
				if ( isset( $field['pattern'] ) && ! preg_match( '/' . $field['pattern'] . '/D', $value ) ) {
					return (string) $default;
				}
				if ( isset( $field['enum'] ) && is_array( $field['enum'] ) && ! in_array( $value, $field['enum'], true ) ) {
					return (string) $default;
				}
				return $value;
		}
	}

	/**
	 * Read a value by dotted path from resolved options.
	 *
	 * @param array<string, array<string, bool|int|string>> $options Resolved options.
	 * @param string                                        $path    `group.key`.
	 * @return bool|int|string|null Null for an unknown path.
	 */
	public static function lookup( array $options, string $path ): bool|int|string|null {
		$parts = explode( '.', $path, 2 );
		return 2 === count( $parts ) ? ( $options[ $parts[0] ][ $parts[1] ] ?? null ) : null;
	}

	/**
	 * Resolved options for this request.
	 *
	 * @var array<string, array<string, bool|int|string>>|null
	 */
	private static ?array $cache = null;

	/**
	 * Get an option value, e.g. `Options::get( 'header.sticky' )`.
	 *
	 * @param string $path `group.key`.
	 * @return bool|int|string|null Null for an unknown path.
	 */
	public static function get( string $path ): bool|int|string|null {
		self::$cache ??= self::sanitize( get_option( self::NAME, array() ) );
		return self::lookup( self::$cache, $path );
	}

	/**
	 * Forget the per-request cache.
	 */
	public static function flush(): void {
		self::$cache = null;
	}

	/**
	 * JSON schema for `register_setting()` / REST.
	 *
	 * @return array<string, mixed>
	 */
	public static function rest_schema(): array {
		$groups = array();
		foreach ( self::schema() as $group => $fields ) {
			$properties = array();
			foreach ( $fields as $key => $field ) {
				$property = array(
					'type'    => $field['type'],
					'default' => $field['default'],
				);
				foreach ( self::JSON_KEYWORDS as $keyword => $json_keyword ) {
					if ( isset( $field[ $keyword ] ) ) {
						$property[ $json_keyword ] = $field[ $keyword ];
					}
				}
				$properties[ $key ] = $property;
			}
			$groups[ $group ] = array(
				'type'       => 'object',
				'properties' => $properties,
			);
		}

		return array(
			'type'       => 'object',
			'properties' => $groups,
		);
	}

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_setting' ) );
		add_action( 'switch_blog', array( self::class, 'flush' ) );
		add_action( 'delete_option_' . self::NAME, array( self::class, 'flush' ) );
		add_action( 'update_option_' . self::NAME, array( $this, 'updated' ) );
		add_action( 'add_option_' . self::NAME, array( $this, 'updated' ) );

		// Priority 5: site code hooking later can still override an option.
		add_filter( 'wub_shop_sticky_header', static fn(): bool => 'off' !== self::get( 'header.sticky' ), 5 );
		add_filter( 'wub_shop_speculation_eagerness', static fn(): string => (string) self::get( 'performance.speculation' ), 5 );
		add_filter(
			'wub_shop_head_cleanup',
			static fn( mixed $toggles ): array => array_merge(
				is_array( $toggles ) ? $toggles : array(),
				array(
					'emoji'            => (bool) self::get( 'performance.remove_emoji' ),
					'oembed_discovery' => (bool) self::get( 'performance.remove_oembed' ),
				)
			),
			5
		);
		add_filter( 'wub_shop_preload_fonts', static fn( mixed $fonts ): mixed => self::get( 'performance.preload_font' ) ? $fonts : array(), 5 );
	}

	/**
	 * Register the setting for REST and the admin app.
	 */
	public function register_setting(): void {
		register_setting(
			'wub_shop',
			self::NAME,
			array(
				'type'              => 'object',
				'default'           => self::defaults(),
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'show_in_rest'      => array( 'schema' => self::rest_schema() ),
			)
		);
	}

	/**
	 * Option saved: reset the cache and tell cache plugins to purge.
	 */
	public function updated(): void {
		self::flush();

		/**
		 * Fires after theme options change. Cache plugin integrations purge here.
		 */
		do_action( 'wub_shop_options_updated' );
	}
}
