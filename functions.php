<?php
/**
 * WUB Shop theme bootstrap.
 *
 * Registers the PSR-4 autoloader for the WubShop\ namespace and boots the theme.
 *
 * @package WubShop
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

define( 'WUB_SHOP_VERSION', '0.1.1' );
define( 'WUB_SHOP_DIR', __DIR__ );

/*
 * Prefer Composer's autoloader when present (dev installs); fall back to a
 * tiny PSR-4 loader so the theme works from a plain zip without vendor/.
 */
if ( is_readable( __DIR__ . '/vendor/autoload.php' ) ) {
	require_once __DIR__ . '/vendor/autoload.php';
} else {
	spl_autoload_register(
		static function ( string $class_name ): void {
			$prefix = 'WubShop\\';
			if ( ! str_starts_with( $class_name, $prefix ) ) {
				return;
			}
			$relative = substr( $class_name, strlen( $prefix ) );
			$file     = __DIR__ . '/inc/' . str_replace( '\\', '/', $relative ) . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	);
}

require_once __DIR__ . '/inc/helpers.php';

/*
 * Updates from GitHub releases through Dashboard → Updates (wp-admin, cron and
 * WP-CLI only). Matches `Update URI` in style.css. The library ships in vendor/
 * with release zips; checkouts without vendor/ skip it.
 */
if ( ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) && class_exists( WubUpdater\V1\Updater::class ) ) {
	WubUpdater\V1\Updater::boot(
		WubUpdater\V1\Package::theme( 'wub-shop', WUB_SHOP_VERSION, 'rayhanmiazirabbi/wub-shop' )
	);
}

WubShop\Core\Theme::instance()->boot();
