<?php
/**
 * Product share button.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

use WubShop\Core\Options;
use WubShop\Core\Theme;

/**
 * Adds a Share control beside the WhatsApp chat button in the single product
 * actions row (`.wub-product-actions`). Without a chat button (no WhatsApp
 * number set, or the block removed) it goes at the end of that row.
 * Server markup is a `<details>` menu of plain share links (works without
 * JavaScript). The `@wub-shop/product-share` module opens the device's native
 * share sheet where the Web Share API exists and adds a "Copy link" button.
 * No third-party scripts load: every network is a plain link.
 */
final class ProductShare {

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		if ( ! class_exists( 'WooCommerce' ) || ! Options::get( 'product.share' ) ) {
			return;
		}
		add_filter( 'render_block_wub-shop/chat-button', array( $this, 'after_chat' ), 10, 2 );
		add_filter( 'render_block_core/group', array( $this, 'end_of_actions' ), 10, 2 );
		Theme::instance()->assets()->add_module( '@wub-shop/product-share', 'product-share', static fn(): bool => is_product() );
		add_filter(
			'script_module_data_@wub-shop/product-share',
			static fn(): array => array(
				'i18n' => array(
					'copy'   => __( 'Copy link', 'wub-shop' ),
					'copied' => __( 'Link copied', 'wub-shop' ),
					'failed' => __( 'Could not copy the link', 'wub-shop' ),
				),
			)
		);
	}

	/**
	 * Share targets for a page.
	 *
	 * @param string $url   Page URL.
	 * @param string $title Page title.
	 * @param string $image Image URL (Pinterest), may be empty.
	 * @return array<string, string> Network slug => share URL.
	 */
	public static function links( string $url, string $title, string $image = '' ): array {
		$u = rawurlencode( $url );
		$t = rawurlencode( $title );

		$links = array(
			'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $u,
			'x'        => 'https://x.com/intent/post?url=' . $u . '&text=' . $t,
			'whatsapp' => 'https://wa.me/?text=' . rawurlencode( $title . ' ' . $url ),
		);
		if ( '' !== $image ) {
			$links['pinterest'] = 'https://www.pinterest.com/pin/create/button/?url=' . $u . '&media=' . rawurlencode( $image ) . '&description=' . $t;
		}
		$links['email'] = 'mailto:?subject=' . $t . '&body=' . $u;
		return $links;
	}

	/**
	 * Whether the share menu has been rendered this request.
	 *
	 * @var bool
	 */
	private bool $done = false;

	/**
	 * Place the share menu right after the product inquiry chat button.
	 *
	 * @param string               $content Chat button markup (empty without a WhatsApp number).
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public function after_chat( string $content, array $block ): string {
		return empty( $block['attrs']['productInquiry'] ) ? $content : $content . $this->markup();
	}

	/**
	 * Fallback: end of the product actions row when no chat button rendered it.
	 *
	 * @param string               $content Group markup.
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public function end_of_actions( string $content, array $block ): string {
		$classes = explode( ' ', (string) ( $block['attrs']['className'] ?? '' ) );
		$end     = strrpos( $content, '</div>' );
		if ( $this->done || ! in_array( 'wub-product-actions', $classes, true ) || false === $end ) {
			return $content;
		}
		return substr_replace( $content, $this->markup(), $end, 0 );
	}

	/**
	 * Share menu markup, once per request, on the single product page only.
	 */
	private function markup(): string {
		$product = is_product() ? wc_get_product( get_queried_object_id() ) : null;
		if ( $this->done || ! $product instanceof \WC_Product ) {
			return '';
		}
		$this->done = true;

		$url   = (string) get_permalink( $product->get_id() );
		$title = wp_strip_all_tags( $product->get_name() );
		$image = wp_get_attachment_image_url( (int) $product->get_image_id(), 'large' );

		$labels = array(
			'facebook'  => array( 'facebook', __( 'Facebook', 'wub-shop' ) ),
			'x'         => array( 'x', __( 'X', 'wub-shop' ) ),
			'whatsapp'  => array( 'whatsapp', __( 'WhatsApp', 'wub-shop' ) ),
			'pinterest' => array( 'share', __( 'Pinterest', 'wub-shop' ) ),
			'email'     => array( 'mail', __( 'Email', 'wub-shop' ) ),
		);

		$items = '';
		foreach ( self::links( $url, $title, is_string( $image ) ? $image : '' ) as $network => $href ) {
			$external = 'email' !== $network;
			$items   .= sprintf(
				'<li><a class="wub-share__link" href="%1$s"%2$s>%3$s<span>%4$s</span></a></li>',
				esc_url( $href, array( 'https', 'mailto' ) ),
				$external ? ' target="_blank" rel="noopener noreferrer"' : '',
				wub_shop_icon( $labels[ $network ][0], array( 'size' => 18 ) ),
				esc_html( $labels[ $network ][1] )
			);
		}
		$items .= sprintf(
			'<li hidden data-wub-share-copy-item><button type="button" class="wub-share__link" data-wub-share-copy>%1$s<span>%2$s</span></button></li>',
			wub_shop_icon( 'check', array( 'size' => 18 ) ),
			esc_html__( 'Copy link', 'wub-shop' )
		);

		$this->enqueue_style();

		return sprintf(
			'<div class="wub-share" data-wub-share data-url="%1$s" data-title="%2$s"><details class="wub-share__menu"><summary class="wub-share__toggle">%3$s<span>%4$s</span></summary><ul class="wub-share__list">%5$s</ul></details><span class="screen-reader-text" role="status" data-wub-share-status></span></div>',
			esc_url( $url ),
			esc_attr( $title ),
			wub_shop_icon( 'share', array( 'size' => 18 ) ),
			esc_html__( 'Share', 'wub-shop' ),
			$items
		);
	}

	/**
	 * Share menu styles.
	 */
	private function enqueue_style(): void {
		$file = 'assets/css/product-share.css';
		wp_enqueue_style( 'wub-shop-product-share', get_theme_file_uri( $file ), array(), (string) filemtime( get_theme_file_path( $file ) ) );
	}
}
