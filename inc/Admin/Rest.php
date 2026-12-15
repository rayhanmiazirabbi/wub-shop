<?php
/**
 * REST routes for the options Tools tab.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Admin;

use WubShop\Core\Options;
use WubShop\Core\Starters;
use WubShop\Core\Tools;
use WubShop\Integrations\Switchers;

/**
 * `wub-shop/v1`: export, import, reset, system status and starter sites. Every
 * route needs `manage_options`; the options data itself is still validated by
 * `Options::sanitize()`.
 */
final class Rest {

	/**
	 * Route namespace.
	 */
	public const NAMESPACE = 'wub-shop/v1';

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/**
	 * Capability gate.
	 */
	public function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Register routes.
	 */
	public function routes(): void {
		$permission = array( $this, 'can_manage' );

		register_rest_route(
			self::NAMESPACE,
			'/tools/export',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'export' ),
				'permission_callback' => $permission,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/tools/import',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'import' ),
				'permission_callback' => $permission,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/tools/reset',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'reset' ),
				'permission_callback' => $permission,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/tools/status',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'status' ),
				'permission_callback' => $permission,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/starters',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'starters' ),
				'permission_callback' => $permission,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/starters/(?P<slug>[a-z0-9-]+)/import',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'import_starter' ),
				'permission_callback' => $permission,
				'args'                => array(
					'slug' => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					),
				),
			)
		);
	}

	/**
	 * Options as a downloadable export.
	 *
	 * @return array<string, mixed>
	 */
	public function export(): array {
		return Tools::export( Options::sanitize( get_option( Options::NAME, array() ) ), WUB_SHOP_VERSION );
	}

	/**
	 * Replace options from an export.
	 *
	 * @param \WP_REST_Request $request Request with the export as JSON body.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function import( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$options = Tools::parse_import( $request->get_json_params() );
		if ( null === $options ) {
			return new \WP_Error( 'wub_shop_bad_import', __( 'This file is not a WUB Shop options export.', 'wub-shop' ), array( 'status' => 400 ) );
		}
		update_option( Options::NAME, $options );
		return new \WP_REST_Response( $options );
	}

	/**
	 * Restore every option to its default.
	 */
	public function reset(): \WP_REST_Response {
		delete_option( Options::NAME );
		Options::flush();
		do_action( 'wub_shop_options_updated' );
		return new \WP_REST_Response( Options::defaults() );
	}

	/**
	 * System status rows.
	 *
	 * @return list<array{key: string, value: string}>
	 */
	public function status(): array {
		global $wp_version;

		$active = Switchers::active();
		return Tools::status_rows(
			array(
				'theme'        => WUB_SHOP_VERSION,
				'wordpress'    => (string) $wp_version,
				'woocommerce'  => defined( 'WC_VERSION' ) ? (string) WC_VERSION : '',
				'php'          => PHP_VERSION,
				'language'     => $active['language'] ?? '',
				'currency'     => $active['currency'] ?? '',
				'child_theme'  => is_child_theme() ? wp_get_theme()->get( 'Name' ) : '',
				'block_themes' => wp_is_block_theme() ? 'yes' : 'no',
			)
		);
	}

	/**
	 * Available starter sites.
	 *
	 * @return list<array{slug: string, title: string, description: string, pages: int}>
	 */
	public function starters(): array {
		$list = array();
		foreach ( Starters::all() as $starter ) {
			$list[] = array(
				'slug'        => $starter['slug'],
				'title'       => $starter['title'],
				'description' => $starter['description'],
				'pages'       => count( $starter['pages'] ),
			);
		}
		return $list;
	}

	/**
	 * Import a starter.
	 *
	 * @param \WP_REST_Request $request Request with `slug`.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function import_starter( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$result = Starters::import( (string) $request->get_param( 'slug' ) );
		if ( null === $result ) {
			return new \WP_Error( 'wub_shop_unknown_starter', __( 'Unknown starter site.', 'wub-shop' ), array( 'status' => 404 ) );
		}
		return new \WP_REST_Response( $result );
	}
}
