<?php
/**
 * Theme bootstrap service.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Core;

/**
 * Central entry point. Registers core theme supports; feature services are
 * added here as they are built, each registering its own hooks so a disabled
 * feature registers nothing.
 */
final class Theme {

	/**
	 * Shared instance.
	 *
	 * @var Theme|null
	 */
	private static ?Theme $instance = null;

	/**
	 * Whether hooks have been registered.
	 *
	 * @var bool
	 */
	private bool $booted = false;

	/**
	 * Get the shared instance.
	 */
	public static function instance(): Theme {
		return self::$instance ??= new self();
	}

	/**
	 * Register hooks. Safe to call more than once.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		add_action( 'after_setup_theme', array( $this, 'setup' ) );
	}

	/**
	 * Theme supports and translations.
	 */
	public function setup(): void {
		load_theme_textdomain( 'wub-shop', WUB_SHOP_DIR . '/languages' );

		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	}
}
