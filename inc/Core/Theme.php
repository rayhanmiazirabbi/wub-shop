<?php
/**
 * Theme bootstrap service.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Core;

use WubShop\Admin\OptionsPage;
use WubShop\Admin\Rest;
use WubShop\Assets\AssetManager;
use WubShop\Assets\BlockStyles;
use WubShop\Assets\Manifest;
use WubShop\Icons\IconRegistry;
use WubShop\Integrations\Switchers;
use WubShop\Layout\Blog;
use WubShop\Layout\Breadcrumbs;
use WubShop\Layout\DarkMode;
use WubShop\Layout\Footer;
use WubShop\Layout\Header;
use WubShop\Layout\LoginModal;
use WubShop\Layout\MegaMenu;
use WubShop\Layout\Patterns;
use WubShop\Layout\PopupBanner;
use WubShop\Layout\Scroller;
use WubShop\Layout\SearchModal;
use WubShop\Layout\Slider;
use WubShop\Layout\Variants;
use WubShop\Layout\Visibility;
use WubShop\Performance\AssetTrim;
use WubShop\Performance\BaseCss;
use WubShop\Performance\BlurPlaceholder;
use WubShop\Performance\FontPreload;
use WubShop\Performance\HeadCleanup;
use WubShop\Performance\ImageSizes;
use WubShop\Performance\InlineStyles;
use WubShop\Performance\LcpImage;
use WubShop\Performance\LegacyWooStyles;
use WubShop\Performance\MiniCartStyles;
use WubShop\Performance\ProductStoreData;
use WubShop\Performance\SpeculationRules;
use WubShop\Performance\StorefrontScripts;
use WubShop\WooCommerce\CardDisplay;
use WubShop\WooCommerce\CartHeader;
use WubShop\WooCommerce\CategoryList;
use WubShop\WooCommerce\CheckoutExtras;
use WubShop\WooCommerce\CommerceBlocks;
use WubShop\WooCommerce\PriceFormat;
use WubShop\WooCommerce\ProductExcerpt;
use WubShop\WooCommerce\ProductShare;
use WubShop\WooCommerce\RecentSales;
use WubShop\WooCommerce\Storefront;
use WubShop\WooCommerce\StoreNotice;
use WubShop\WooCommerce\TrustBadges;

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
	 * Asset manager; feature services declare their assets on it.
	 *
	 * @var AssetManager|null
	 */
	private ?AssetManager $assets = null;

	/**
	 * Icon registry.
	 *
	 * @var IconRegistry|null
	 */
	private ?IconRegistry $icons = null;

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

		// Options first: its filters feed the feature services registered below.
		( new Options() )->register();

		add_action( 'after_setup_theme', array( $this, 'setup' ) );
		add_action( 'after_setup_theme', array( new HeadCleanup(), 'register' ) );
		( new FontPreload() )->register();
		( new BaseCss() )->register();
		( new LcpImage() )->register();
		( new BlurPlaceholder() )->register();
		( new ImageSizes() )->register();
		( new LegacyWooStyles() )->register();
		( new StorefrontScripts() )->register();
		( new MiniCartStyles() )->register();
		( new InlineStyles() )->register();
		( new ProductStoreData() )->register();
		( new SpeculationRules() )->register();
		( new Header() )->register();
		( new MegaMenu() )->register();
		( new Slider() )->register();
		( new Scroller() )->register();
		( new Variants() )->register();
		( new Visibility() )->register();
		( new DarkMode() )->register();
		( new Footer() )->register();
		( new LoginModal() )->register();
		( new SearchModal() )->register();
		( new Blog() )->register();
		( new Patterns() )->register();
		( new Switchers() )->register();
		( new Rest() )->register();
		( new BlockStyles() )->register();
		( new Storefront() )->register();
		( new CategoryList() )->register();
		( new CommerceBlocks() )->register();
		( new PriceFormat() )->register();
		( new CartHeader() )->register();
		( new CheckoutExtras() )->register();
		( new StoreNotice() )->register();
		( new ProductShare() )->register();
		( new ProductExcerpt() )->register();
		( new RecentSales() )->register();
		( new PopupBanner() )->register();
		( new Breadcrumbs() )->register();
		( new AssetTrim() )->register();
		( new TrustBadges() )->register();
		( new CardDisplay() )->register();

		// Load core block CSS only for blocks present on the page.
		add_filter( 'should_load_separate_core_block_assets', '__return_true' );

		( new OptionsPage( new Manifest( WUB_SHOP_DIR . '/assets/build', WUB_SHOP_VERSION ), get_theme_file_uri( 'assets/build' ) ) )->register();

		$this->assets()->register();
		$this->assets()->enqueue_theme_file( 'wub-shop-design-system', 'assets/css/design-system.css' );
		$this->assets()->enqueue_theme_file( 'wub-shop-a11y', 'assets/css/a11y.css' );
		$this->icons()->register();
	}

	/**
	 * Shared icon registry. Child theme icons take priority.
	 */
	public function icons(): IconRegistry {
		return $this->icons ??= new IconRegistry(
			array_values(
				array_unique(
					array(
						get_stylesheet_directory() . '/assets/icons',
						get_template_directory() . '/assets/icons',
					)
				)
			)
		);
	}

	/**
	 * Shared asset manager.
	 */
	public function assets(): AssetManager {
		return $this->assets ??= new AssetManager(
			new Manifest( WUB_SHOP_DIR . '/assets/build', WUB_SHOP_VERSION ),
			get_theme_file_uri( 'assets/build' )
		);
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
