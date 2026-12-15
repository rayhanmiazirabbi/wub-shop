<?php
/**
 * Loads the mini-cart drawer stylesheets on demand.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Performance;

/**
 * The Interactivity API mini-cart renders its drawer up front and enqueues two
 * render-blocking stylesheets for it: `wc-blocks-style-mini-cart-contents`
 * (about 75 KB raw) and `wc-blocks-packages-style` (about 50 KB raw). The
 * drawer stays closed until the shopper reaches for the cart, so both load on
 * intent instead: hover, touch or focus on the mini-cart, an add-to-cart, or
 * the drawer opening.
 *
 * The link tags stay where WordPress prints them, so the cascade order (and
 * the theme's overrides) is unchanged; only `href` moves to a data attribute
 * until the loader restores it. A small inline rule keeps the drawer overlay
 * out of the page flow and invisible until the sheets arrive.
 *
 * Packages style is shared with the cart, checkout and some filter blocks; it
 * is only deferred when nothing else on the page needs it.
 *
 * Return false from the `wub_shop_defer_mini_cart_styles` filter to load both
 * sheets normally.
 */
final class MiniCartStyles {

	/**
	 * Drawer contents stylesheet.
	 */
	public const CONTENTS = 'wc-blocks-style-mini-cart-contents';

	/**
	 * Shared WooCommerce components stylesheet.
	 */
	public const PACKAGES = 'wc-blocks-packages-style';

	/**
	 * Attribute that holds the deferred stylesheet URL.
	 */
	public const DATA_ATTRIBUTE = 'data-wub-defer-href';

	/**
	 * Class set on `<html>` once the deferred sheets have loaded.
	 */
	public const LOADED_CLASS = 'wub-mini-cart-css';

	/**
	 * Block whose styles are deferred.
	 */
	private const CONTENTS_BLOCK = 'woocommerce/mini-cart-contents';

	/**
	 * Whether a block other than the drawer contents needs the packages style.
	 *
	 * @var bool
	 */
	private bool $packages_needed = false;

	/**
	 * Handles whose tags were deferred on this request.
	 *
	 * @var array<string, true>
	 */
	private array $deferred = array();

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_filter( 'render_block', array( $this, 'note_block' ), 10, 3 );
		add_filter( 'style_loader_tag', array( $this, 'filter_tag' ), 10, 2 );
		// Head styles print at wp_head priority 8; the guard only matters when something was deferred.
		add_action( 'wp_head', array( $this, 'print_guard' ), 9 );
		add_action( 'wp_footer', array( $this, 'print_loader' ), 20 );
	}

	/**
	 * Record rendered blocks, other than the drawer contents, that need the packages style.
	 *
	 * @param string $content Block output.
	 * @param mixed  $block   Parsed block.
	 * @param mixed  $instance Block instance.
	 */
	public function note_block( string $content, $block, $instance = null ): string {
		unset( $block );
		if ( $this->packages_needed || ! $instance instanceof \WP_Block || self::CONTENTS_BLOCK === $instance->name ) {
			return $content;
		}
		$type = \WP_Block_Type_Registry::get_instance()->get_registered( $instance->name );
		if ( null !== $type && in_array( self::PACKAGES, (array) $type->style_handles, true ) ) {
			$this->packages_needed = true;
		}
		return $content;
	}

	/**
	 * Move the href of deferrable drawer stylesheets into a data attribute.
	 *
	 * @param string $tag    Link tag markup.
	 * @param string $handle Style handle.
	 */
	public function filter_tag( string $tag, string $handle ): string {
		if ( ! $this->should_defer( $handle ) ) {
			return $tag;
		}

		$link = new \WP_HTML_Tag_Processor( $tag );
		if ( ! $link->next_tag( array( 'tag_name' => 'LINK' ) ) ) {
			return $tag;
		}
		$href = $link->get_attribute( 'href' );
		if ( ! is_string( $href ) || '' === $href ) {
			return $tag;
		}
		$link->set_attribute( self::DATA_ATTRIBUTE, $href );
		$link->remove_attribute( 'href' );

		$this->deferred[ $handle ] = true;
		return $link->get_updated_html();
	}

	/**
	 * Keep the server-rendered drawer overlay fixed and invisible until its styles load.
	 */
	public function print_guard(): void {
		if ( array() === $this->deferred ) {
			return;
		}
		printf(
			'<style id="wub-mini-cart-guard">html:not(.%s) .wc-block-components-drawer__screen-overlay{position:fixed;inset:0;opacity:0;pointer-events:none}</style>' . "\n",
			esc_attr( self::LOADED_CLASS )
		);
	}

	/**
	 * Print the on-intent loader.
	 */
	public function print_loader(): void {
		if ( array() === $this->deferred ) {
			return;
		}
		wp_print_inline_script_tag( self::loader_script() );
	}

	/**
	 * Loader that restores deferred hrefs on first cart intent.
	 */
	public static function loader_script(): string {
		$attribute = wp_json_encode( self::DATA_ATTRIBUTE );
		$loaded    = wp_json_encode( self::LOADED_CLASS );

		return <<<JS
(() => {
	const d = document, attr = {$attribute};
	let started = false;
	const load = () => {
		if (started) return;
		started = true;
		const links = [...d.querySelectorAll('link[' + attr + ']')];
		let left = links.length;
		const done = () => { if (--left <= 0) d.documentElement.classList.add({$loaded}); };
		if (!left) done();
		links.forEach((link) => {
			link.onload = link.onerror = done;
			link.href = link.getAttribute(attr);
			link.removeAttribute(attr);
		});
	};
	const intent = (e) => { if (e.target instanceof Element && e.target.closest('.wp-block-woocommerce-mini-cart')) load(); };
	['pointerover', 'pointerdown', 'focusin'].forEach((t) => d.addEventListener(t, intent, { passive: true }));
	d.addEventListener('wc-blocks_added_to_cart', load);
	const overlay = d.querySelector('.wc-block-components-drawer__screen-overlay');
	if (overlay) {
		new MutationObserver(() => {
			if (!overlay.classList.contains('wc-block-components-drawer__screen-overlay--is-hidden')) load();
		}).observe(overlay, { attributes: true, attributeFilter: ['class'] });
	}
})();
JS;
	}

	/**
	 * Whether a style handle is deferred on this request.
	 *
	 * @param string $handle Style handle.
	 */
	private function should_defer( string $handle ): bool {
		if ( self::CONTENTS !== $handle && self::PACKAGES !== $handle ) {
			return false;
		}
		if ( is_admin() || is_rtl() || true !== apply_filters( 'wub_shop_defer_mini_cart_styles', true ) ) {
			return false;
		}
		if ( self::PACKAGES === $handle ) {
			return ! $this->packages_needed && ! $this->queued_style_depends_on( self::PACKAGES );
		}
		return true;
	}

	/**
	 * Whether a queued style, other than the deferred pair, depends on a handle.
	 *
	 * @param string $handle Style handle.
	 */
	private function queued_style_depends_on( string $handle ): bool {
		$styles = wp_styles();
		$deps   = array();
		foreach ( $styles->registered as $name => $dependency ) {
			$deps[ (string) $name ] = array_map( 'strval', $dependency->deps );
		}
		$queue = array_values( array_diff( array_map( 'strval', $styles->queue ), array( self::CONTENTS, self::PACKAGES ) ) );

		return StorefrontScripts::queue_loads( $queue, $deps, $handle );
	}
}
