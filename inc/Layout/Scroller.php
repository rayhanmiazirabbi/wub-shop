<?php
/**
 * Horizontal scroller controls.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Layout;

use WubShop\Core\Theme;

/**
 * Shared "scroll row" used by product carousels, category cards and review
 * highlights in their scrolling layouts.
 *
 * Markup contract: a `.wub-scroller` root holding a `.wub-scroller__track`
 * (CSS scroll-snap, works without JavaScript) and the hidden controls from
 * {@see self::controls()}. The `@wub-shop/scroller` module reveals the
 * buttons only when the row actually overflows.
 */
final class Scroller {

	/**
	 * Module ID.
	 */
	public const MODULE = '@wub-shop/scroller';

	/**
	 * Stylesheet handle.
	 */
	public const STYLE = 'wub-shop-scroller';

	/**
	 * Theme-relative stylesheet path.
	 */
	public const STYLE_FILE = 'assets/css/scroller.css';

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		Theme::instance()->assets()->add_module( self::MODULE, 'scroller' );
		add_action( 'init', array( $this, 'register_style' ) );
	}

	/**
	 * Register the stylesheet; {@see self::controls()} enqueues it.
	 */
	public function register_style(): void {
		$path = get_theme_file_path( self::STYLE_FILE );
		wp_register_style( self::STYLE, get_theme_file_uri( self::STYLE_FILE ), array(), (string) filemtime( $path ) );
		wp_style_add_data( self::STYLE, 'path', $path );
	}

	/**
	 * Previous/next buttons, hidden until the module enhances them. Also
	 * enqueues the module and stylesheet (block templates render before the
	 * head prints, so late enqueues still land in it).
	 *
	 * @param string $label Accessible name of the row, e.g. "Products".
	 */
	public static function controls( string $label ): string {
		wp_enqueue_script_module( self::MODULE );
		wp_enqueue_style( self::STYLE );

		return sprintf(
			'<div class="wub-scroller__controls" hidden><button type="button" class="wub-scroller__button wub-scroller__prev" aria-label="%1$s">%3$s</button><button type="button" class="wub-scroller__button wub-scroller__next" aria-label="%2$s">%4$s</button></div>',
			/* translators: %s: name of the scrolling row, e.g. "Products". */
			esc_attr( sprintf( __( 'Scroll %s back', 'wub-shop' ), $label ) ),
			/* translators: %s: name of the scrolling row, e.g. "Products". */
			esc_attr( sprintf( __( 'Scroll %s forward', 'wub-shop' ), $label ) ),
			wub_shop_icon( 'chevron-left', array( 'size' => 20 ) ),
			wub_shop_icon( 'chevron-right', array( 'size' => 20 ) )
		);
	}
}
