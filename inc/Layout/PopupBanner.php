<?php
/**
 * Site-wide promotional popup banner.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Layout;

use WubShop\Core\Options;
use WubShop\Core\Theme;

/**
 * Renders an admin-configured `<dialog>` (image, heading, text, button) in the
 * footer. The `@wub-shop/popup` module opens it after a delay or on exit intent,
 * and remembers a dismissal for `popup.frequency` days. The dialog is never
 * shown on cart, checkout or account pages. Editing the content changes its
 * version, so a new campaign shows again to visitors who closed the old one.
 */
final class PopupBanner {

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		if ( ! Options::get( 'popup.enabled' ) ) {
			return;
		}
		add_action( 'wp_footer', array( $this, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_style' ) );
		Theme::instance()->assets()->add_module( '@wub-shop/popup', 'popup', array( $this, 'is_due' ) );
		add_filter( 'script_module_data_@wub-shop/popup', array( $this, 'module_data' ) );
	}

	/**
	 * Popup content from options.
	 *
	 * @return array{image: int, heading: string, text: string, button: string, link: string}
	 */
	public static function content(): array {
		return array(
			'image'   => (int) Options::get( 'popup.image' ),
			'heading' => (string) Options::get( 'popup.heading' ),
			'text'    => (string) Options::get( 'popup.text' ),
			'button'  => (string) Options::get( 'popup.button' ),
			'link'    => (string) Options::get( 'popup.link' ),
		);
	}

	/**
	 * Whether the content has anything to show.
	 *
	 * @param array{image: int, heading: string, text: string, button: string, link: string} $content Content.
	 */
	public static function has_content( array $content ): bool {
		return $content['image'] > 0 || '' !== $content['heading'] || '' !== $content['text'];
	}

	/**
	 * Short version string; changes whenever the content changes.
	 *
	 * @param array{image: int, heading: string, text: string, button: string, link: string} $content Content.
	 */
	public static function version( array $content ): string {
		return substr( md5( implode( "\x1f", $content ) ), 0, 10 );
	}

	/**
	 * Whether the popup may show for a page context.
	 *
	 * @param string $pages     `popup.pages` option: all, front or shop.
	 * @param bool   $is_front  Front page.
	 * @param bool   $is_shop   Catalogue or product page.
	 * @param bool   $is_commerce Cart, checkout or account page.
	 */
	public static function allowed_on( string $pages, bool $is_front, bool $is_shop, bool $is_commerce ): bool {
		if ( $is_commerce ) {
			return false;
		}
		return match ( $pages ) {
			'front' => $is_front,
			'shop'  => $is_shop,
			default => true,
		};
	}

	/**
	 * Whether this request renders the popup.
	 */
	public function is_due(): bool {
		if ( is_admin() || is_customize_preview() || ! self::has_content( self::content() ) ) {
			return false;
		}
		$woo      = function_exists( 'is_woocommerce' );
		$commerce = $woo && ( is_cart() || is_checkout() || is_account_page() );
		$shop     = $woo && ( is_woocommerce() || is_product() );
		return self::allowed_on( (string) Options::get( 'popup.pages' ), is_front_page(), $shop, $commerce );
	}

	/**
	 * Popup styles, only when it renders.
	 */
	public function enqueue_style(): void {
		if ( ! $this->is_due() ) {
			return;
		}
		$file = 'assets/css/popup.css';
		wp_enqueue_style( 'wub-shop-popup', get_theme_file_uri( $file ), array(), (string) filemtime( get_theme_file_path( $file ) ) );
	}

	/**
	 * Settings for the module.
	 *
	 * @return array{trigger: string, delay: int, frequency: int, version: string}
	 */
	public function module_data(): array {
		return array(
			'trigger'   => (string) Options::get( 'popup.trigger' ),
			'delay'     => (int) Options::get( 'popup.delay' ),
			'frequency' => (int) Options::get( 'popup.frequency' ),
			'version'   => self::version( self::content() ),
		);
	}

	/**
	 * Print the dialog.
	 */
	public function render(): void {
		if ( ! $this->is_due() ) {
			return;
		}
		$content = self::content();
		$image   = $content['image'] > 0
			? wp_get_attachment_image(
				$content['image'],
				'large',
				false,
				array(
					'class'    => 'wub-popup__image',
					'loading'  => 'lazy',
					'decoding' => 'async',
					'sizes'    => '(max-width: 40rem) 100vw, 40rem',
				)
			)
			: '';
		$heading = '' !== $content['heading'] ? sprintf( '<h2 class="wub-popup__heading" id="wub-popup-heading">%s</h2>', esc_html( $content['heading'] ) ) : '';
		$text    = '' !== $content['text'] ? sprintf( '<p class="wub-popup__text">%s</p>', esc_html( $content['text'] ) ) : '';
		$button  = '' !== $content['button'] && '' !== $content['link']
			? sprintf( '<a class="wub-popup__button wp-element-button" href="%s" data-wub-popup-cta>%s</a>', esc_url( $content['link'] ), esc_html( $content['button'] ) )
			: '';
		$image   = '' !== $image && '' !== $content['link'] && '' === $button
			? sprintf( '<a href="%s" data-wub-popup-cta>%s</a>', esc_url( $content['link'] ), $image )
			: $image;
		$label   = '' !== $heading ? 'aria-labelledby="wub-popup-heading"' : sprintf( 'aria-label="%s"', esc_attr__( 'Promotion', 'wub-shop' ) );

		printf(
			'<dialog class="wub-popup%1$s" %2$s data-wub-popup><form method="dialog" class="wub-popup__close-form"><button class="wub-popup__close" type="submit" aria-label="%3$s"><span aria-hidden="true">&times;</span></button></form>%4$s%5$s</dialog>',
			'' !== $image ? ' wub-popup--has-image' : '',
			$label, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			esc_attr__( 'Close', 'wub-shop' ),
			$image, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core image markup.
			( '' !== $heading . $text . $button ) ? '<div class="wub-popup__body">' . $heading . $text . $button . '</div>' : '' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		);
	}
}
