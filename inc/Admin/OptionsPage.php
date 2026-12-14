<?php
/**
 * Appearance → WUB Shop options screen.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Admin;

use WubShop\Assets\Manifest;
use WubShop\Core\Options;

/**
 * Adds the options page and loads its React app only on that screen.
 * Settings are read and saved through core's `/wp/v2/settings` endpoint.
 */
final class OptionsPage {

	/**
	 * Menu slug and mount point.
	 */
	public const SLUG = 'wub-shop';

	/**
	 * Script handle.
	 */
	private const HANDLE = 'wub-shop-admin-options';

	/**
	 * Admin screen hook suffix from add_theme_page().
	 *
	 * @var string|false
	 */
	private string|false $hook = false;

	/**
	 * Constructor.
	 *
	 * @param Manifest $manifest  Build manifest reader.
	 * @param string   $build_url Public URL of the build output directory.
	 */
	public function __construct(
		private readonly Manifest $manifest,
		private readonly string $build_url
	) {}

	/**
	 * Hook into WordPress. Admin only, so the front end registers nothing.
	 */
	public function register(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Add the page under Appearance.
	 */
	public function add_page(): void {
		$this->hook = add_theme_page(
			__( 'WUB Shop', 'wub-shop' ),
			__( 'WUB Shop', 'wub-shop' ),
			'edit_theme_options',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Render the React mount point.
	 */
	public function render(): void {
		echo '<div class="wrap"><div id="wub-shop-options"></div></div>';
	}

	/**
	 * Load the app on this screen only.
	 *
	 * @param string $hook_suffix Current admin screen.
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( false === $this->hook || $hook_suffix !== $this->hook ) {
			return;
		}

		// Media modal for image options (popup banner).
		wp_enqueue_media();

		$asset = $this->manifest->get( 'admin-options' );
		$base  = rtrim( $this->build_url, '/' );

		wp_enqueue_script( self::HANDLE, $base . '/admin-options.js', $this->script_dependencies( $asset['dependencies'] ), $asset['version'], true );
		wp_set_script_translations( self::HANDLE, 'wub-shop' );
		wp_enqueue_style( self::HANDLE, $base . '/style-admin-options.css', array( 'wp-components' ), $asset['version'] );
		wp_style_add_data( self::HANDLE, 'rtl', 'replace' );

		wp_add_inline_script(
			self::HANDLE,
			'window.wubShopOptions = ' . wp_json_encode( array( 'defaults' => Options::defaults() ) ) . ';',
			'before'
		);
	}

	/**
	 * Keep string script handles only (module dependencies are arrays).
	 *
	 * @param array<int, string|array<string, string>> $dependencies Raw dependencies.
	 * @return list<string>
	 */
	private function script_dependencies( array $dependencies ): array {
		return array_values( array_filter( $dependencies, 'is_string' ) );
	}
}
