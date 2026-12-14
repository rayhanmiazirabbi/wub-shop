<?php
/**
 * Trust row under Add to cart and trust badges under Place order.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

use WubShop\Core\Options;
use WubShop\Core\Theme;
use WubShop\Layout\Footer;

/**
 * Every line comes from the store: shipping, returns and guarantee text the
 * owner types in Theme options (empty lines are not shown, so nothing is
 * invented), the payment methods actually enabled in WooCommerce, and a
 * "Secure checkout" line only when the page is served over HTTPS.
 *
 * The checkout block renders client-side, so its badges are printed after the
 * block and the `@wub-shop/checkout-trust` module moves them under the Place
 * order button once it exists. Without JavaScript they stay below the form.
 */
final class TrustBadges {

	/**
	 * Option key => icon name, in display order.
	 */
	private const LINES = array(
		'trust_shipping'  => 'truck',
		'trust_returns'   => 'refresh',
		'trust_guarantee' => 'shield',
	);

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_filter( 'render_block_woocommerce/add-to-cart-form', array( $this, 'product_row' ) );
		if ( Options::get( 'checkout.trust_badges' ) ) {
			add_filter( 'render_block_woocommerce/checkout', array( $this, 'checkout_badges' ) );
			Theme::instance()->assets()->add_module( '@wub-shop/checkout-trust', 'checkout-trust', static fn(): bool => is_checkout() && ! is_order_received_page() );
		}
	}

	/**
	 * Non-empty trust lines with their icons.
	 *
	 * @param array<string, mixed> $texts Option key => text.
	 * @return list<array{icon: string, text: string}>
	 */
	public static function items( array $texts ): array {
		$items = array();
		foreach ( self::LINES as $key => $icon ) {
			$text = trim( (string) ( $texts[ $key ] ?? '' ) );
			if ( '' !== $text ) {
				$items[] = array(
					'icon' => $icon,
					'text' => $text,
				);
			}
		}
		return $items;
	}

	/**
	 * Trust lines from the saved options.
	 *
	 * @return list<array{icon: string, text: string}>
	 */
	private static function saved_items(): array {
		$texts = array();
		foreach ( array_keys( self::LINES ) as $key ) {
			$texts[ $key ] = Options::get( 'product.' . $key );
		}
		return self::items( $texts );
	}

	/**
	 * List markup for trust lines.
	 *
	 * @param list<array{icon: string, text: string}> $items Lines.
	 * @param string                                  $css_class Wrapper class.
	 * @param string                                  $label Accessible list label.
	 */
	private static function list_markup( array $items, string $css_class, string $label ): string {
		$html = '';
		foreach ( $items as $item ) {
			$html .= '<li>' . wub_shop_icon( $item['icon'], array( 'size' => 18 ) ) . '<span>' . esc_html( $item['text'] ) . '</span></li>';
		}
		return sprintf( '<ul class="%1$s" aria-label="%2$s">%3$s</ul>', esc_attr( $css_class ), esc_attr( $label ), $html );
	}

	/**
	 * Append the trust row after the single product add-to-cart form.
	 *
	 * @param string $content Block markup.
	 */
	public function product_row( string $content ): string {
		$items = self::saved_items();
		if ( '' === trim( $content ) || array() === $items ) {
			return $content;
		}
		self::enqueue_style();
		return $content . self::list_markup( $items, 'wub-trust-row', __( 'Store policies', 'wub-shop' ) );
	}

	/**
	 * Append trust badges after the checkout block.
	 *
	 * @param string $content Block markup.
	 */
	public function checkout_badges( string $content ): string {
		$items = self::saved_items();
		if ( is_ssl() ) {
			array_unshift(
				$items,
				array(
					'icon' => 'lock',
					'text' => __( 'Secure checkout', 'wub-shop' ),
				)
			);
		}
		$payments = Footer::payment_labels();
		if ( '' === trim( $content ) || ( array() === $items && array() === $payments ) ) {
			return $content;
		}
		self::enqueue_style();

		$html = array() === $items ? '' : self::list_markup( $items, 'wub-trust-row wub-trust-row--compact', __( 'Store policies', 'wub-shop' ) );
		if ( array() !== $payments ) {
			$html .= '<ul class="wub-checkout-trust__payments" aria-label="' . esc_attr__( 'Payment methods', 'wub-shop' ) . '">';
			foreach ( $payments as $label ) {
				$html .= '<li>' . esc_html( $label ) . '</li>';
			}
			$html .= '</ul>';
		}
		return $content . '<div class="wub-checkout-trust" data-wub-checkout-trust>' . $html . '</div>';
	}

	/**
	 * Shared trust styles.
	 */
	private static function enqueue_style(): void {
		$file = 'assets/css/trust.css';
		wp_enqueue_style( 'wub-shop-trust', get_theme_file_uri( $file ), array(), (string) filemtime( get_theme_file_path( $file ) ) );
	}
}
