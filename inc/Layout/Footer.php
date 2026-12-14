<?php
/**
 * Footer content: contact, socials, policy links, payment badges, newsletter, copyright.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Layout;

use WubShop\Core\Options;

/**
 * Footer pieces are exposed as shortcodes (used through `core/shortcode`
 * blocks in `parts/footer.html`) so nonces, the copyright year and the policy
 * links are always computed at request time, never baked into a cached pattern.
 *
 * Everything is data-driven: a network, contact line, policy link or payment
 * badge only renders when the underlying URL, page or enabled gateway exists.
 */
final class Footer {

	/**
	 * Option holding newsletter subscribers (not autoloaded).
	 */
	public const SUBSCRIBERS_OPTION = 'wub_shop_newsletter_subscribers';

	/**
	 * Form action / admin-post hook suffix and nonce action.
	 */
	public const ACTION = 'wub_shop_newsletter';

	/**
	 * Hard cap on stored subscribers.
	 */
	private const MAX_SUBSCRIBERS = 10000;

	/**
	 * Social networks: option key => label and icon.
	 */
	public const SOCIALS = array(
		'facebook'  => array( 'Facebook', 'facebook' ),
		'instagram' => array( 'Instagram', 'instagram' ),
		'youtube'   => array( 'YouTube', 'youtube' ),
		'tiktok'    => array( 'TikTok', 'tiktok' ),
		'x'         => array( 'X', 'x' ),
	);

	/**
	 * Policy / information links: key => label and candidate page slugs.
	 */
	private const PAGES = array(
		'shipping' => array( 'Shipping', array( 'shipping-returns', 'shipping', 'shipping-policy', 'delivery' ) ),
		'returns'  => array( 'Returns', array( 'returns', 'return-policy', 'refund-policy', 'refunds', 'shipping-returns' ) ),
		'privacy'  => array( 'Privacy policy', array( 'privacy-policy', 'privacy' ) ),
		'terms'    => array( 'Terms & conditions', array( 'terms-and-conditions', 'terms', 'terms-of-service' ) ),
		'faq'      => array( 'FAQ', array( 'faq', 'faqs' ) ),
		'about'    => array( 'About', array( 'about', 'about-us' ) ),
		'contact'  => array( 'Contact', array( 'contact', 'contact-us' ) ),
	);

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_shortcodes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_style' ) );
		add_action( 'admin_post_nopriv_' . self::ACTION, array( $this, 'handle_newsletter' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_newsletter' ) );
	}

	/**
	 * Register shortcodes.
	 */
	public function register_shortcodes(): void {
		add_shortcode( 'wub_footer_contact', array( $this, 'contact' ) );
		add_shortcode( 'wub_footer_links', array( $this, 'links' ) );
		add_shortcode( 'wub_footer_newsletter', array( $this, 'newsletter' ) );
		add_shortcode( 'wub_footer_bottom', array( $this, 'bottom' ) );
	}

	/**
	 * Enqueue the footer stylesheet.
	 */
	public function enqueue_style(): void {
		$file = 'assets/css/footer.css';
		wp_enqueue_style(
			'wub-shop-footer',
			get_theme_file_uri( $file ),
			array(),
			(string) filemtime( get_theme_file_path( $file ) )
		);
	}

	/**
	 * Contact lines and social links.
	 */
	public function contact(): string {
		$email   = (string) Options::get( 'footer.email' );
		$phone   = (string) Options::get( 'footer.phone' );
		$address = (string) Options::get( 'footer.address' );
		if ( '' === $address && class_exists( 'WooCommerce' ) ) {
			$parts   = array_filter(
				array(
					(string) get_option( 'woocommerce_store_address', '' ),
					(string) get_option( 'woocommerce_store_address_2', '' ),
					(string) get_option( 'woocommerce_store_city', '' ),
				)
			);
			$address = implode( ', ', $parts );
		}

		$rows = '';
		if ( '' !== $address ) {
			$rows .= '<li>' . wub_shop_icon( 'map-pin', array( 'size' => 18 ) ) . '<span>' . esc_html( $address ) . '</span></li>';
		}
		if ( '' !== $phone ) {
			$tel   = preg_replace( '/[^0-9+]/', '', $phone );
			$rows .= '<li>' . wub_shop_icon( 'phone', array( 'size' => 18 ) ) . '<a href="' . esc_url( 'tel:' . $tel ) . '">' . esc_html( $phone ) . '</a></li>';
		}
		if ( '' !== $email ) {
			$rows .= '<li>' . wub_shop_icon( 'mail', array( 'size' => 18 ) ) . '<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a></li>';
		}

		$html = '';
		if ( '' !== $rows ) {
			$html .= '<ul class="wub-footer-contact">' . $rows . '</ul>';
		}
		return $html . $this->socials();
	}

	/**
	 * Social icon links for every network with a URL.
	 */
	private function socials(): string {
		$items = '';
		foreach ( self::SOCIALS as $key => $meta ) {
			$url = (string) Options::get( 'footer.' . $key );
			if ( '' === $url ) {
				continue;
			}
			$items .= $this->social_item( $url, $meta[0], $meta[1] );
		}
		$whatsapp = (string) Options::get( 'integrations.whatsapp' );
		if ( '' !== $whatsapp ) {
			$items .= $this->social_item( 'https://wa.me/' . ltrim( $whatsapp, '+' ), 'WhatsApp', 'whatsapp' );
		}
		if ( '' === $items ) {
			return '';
		}
		return '<ul class="wub-footer-social" aria-label="' . esc_attr__( 'Follow us', 'wub-shop' ) . '">' . $items . '</ul>';
	}

	/**
	 * One social list item.
	 *
	 * @param string $url   Destination.
	 * @param string $label Network name.
	 * @param string $icon  Icon name.
	 */
	private function social_item( string $url, string $label, string $icon ): string {
		return '<li><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( $label ) . '">'
			. wub_shop_icon( $icon, array( 'size' => 20 ) )
			. '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'wub-shop' ) . '</span></a></li>';
	}

	/**
	 * Resolve existing, published page permalinks for policy links.
	 *
	 * @return array<string, string> Label => URL (deduplicated by URL).
	 */
	public static function policy_links(): array {
		$links = array();
		$seen  = array();
		foreach ( self::PAGES as $key => $meta ) {
			$url = self::page_url( $key, $meta[1] );
			if ( '' === $url || isset( $seen[ $url ] ) ) {
				continue;
			}
			$seen[ $url ]  = true;
			$links[ $key ] = $url;
		}
		return $links;
	}

	/**
	 * URL of the first existing published page for a key.
	 *
	 * @param string   $key   Link key.
	 * @param string[] $slugs Candidate slugs.
	 */
	private static function page_url( string $key, array $slugs ): string {
		if ( 'privacy' === $key && function_exists( 'get_privacy_policy_url' ) ) {
			$url = get_privacy_policy_url();
			if ( '' !== $url ) {
				return $url;
			}
		}
		if ( 'terms' === $key && function_exists( 'wc_terms_and_conditions_page_id' ) ) {
			$id = (int) wc_terms_and_conditions_page_id();
			if ( $id > 0 && 'publish' === get_post_status( $id ) ) {
				return (string) get_permalink( $id );
			}
		}
		foreach ( $slugs as $slug ) {
			$page = get_page_by_path( $slug );
			if ( $page instanceof \WP_Post && 'publish' === $page->post_status ) {
				return (string) get_permalink( $page );
			}
		}
		return '';
	}

	/**
	 * Help / policy link list.
	 */
	public function links(): string {
		$items = '';
		foreach ( self::policy_links() as $key => $url ) {
			$items .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( self::PAGES[ $key ][0] ) . '</a></li>';
		}

		if ( function_exists( 'wc_get_page_permalink' ) ) {
			$account = wc_get_page_permalink( 'myaccount' );
			if ( '' !== $account ) {
				$label  = is_user_logged_in() ? __( 'My account', 'wub-shop' ) : __( 'Sign in', 'wub-shop' );
				$items .= '<li><a href="' . esc_url( $account ) . '">' . esc_html( $label ) . '</a></li>';
			}
		}

		return '' === $items ? '' : '<ul class="wub-footer-links">' . $items . '</ul>';
	}

	/**
	 * Newsletter form.
	 */
	public function newsletter(): string {
		$state   = isset( $_GET['wub_newsletter'] ) ? sanitize_key( wp_unslash( (string) $_GET['wub_newsletter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only, whitelisted.
		$notices = array(
			'ok'      => __( 'Thanks, you are subscribed.', 'wub-shop' ),
			'invalid' => __( 'Please enter a valid email address.', 'wub-shop' ),
			'error'   => __( 'Something went wrong. Please try again.', 'wub-shop' ),
		);
		$notice  = $notices[ $state ] ?? '';

		// One line, no newlines: template parts run wpautop() over shortcode output.
		return '<form class="wub-footer-newsletter" id="wub-newsletter" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'
			. '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">'
			. wp_nonce_field( self::ACTION, '_wub_nonce', false, false )
			. '<div class="wub-footer-newsletter__hp" aria-hidden="true"><label>' . esc_html__( 'Leave this field empty', 'wub-shop' ) . '<input type="text" name="wub_website" value="" tabindex="-1" autocomplete="off"></label></div>'
			. '<label class="screen-reader-text" for="wub-newsletter-email">' . esc_html__( 'Email address', 'wub-shop' ) . '</label>'
			. '<div class="wub-footer-newsletter__row"><input id="wub-newsletter-email" type="email" name="wub_email" required autocomplete="email" placeholder="' . esc_attr__( 'Your email address', 'wub-shop' ) . '">'
			. '<button type="submit">' . esc_html__( 'Subscribe', 'wub-shop' ) . '</button></div>'
			. '<div class="wub-footer-newsletter__note">' . esc_html__( 'We use your email only to send store updates.', 'wub-shop' ) . '</div>'
			. '<div class="wub-footer-newsletter__status" role="status">' . esc_html( $notice ) . '</div>'
			. '</form>';
	}

	/**
	 * Handle the newsletter form (admin-post).
	 */
	public function handle_newsletter(): void {
		$back = wp_get_referer();
		$back = $back ? remove_query_arg( 'wub_newsletter', $back ) : home_url( '/' );
		$done = static function ( string $state ) use ( $back ): void {
			wp_safe_redirect( add_query_arg( 'wub_newsletter', $state, $back ) . '#wub-newsletter' );
			exit;
		};

		$nonce = isset( $_POST['_wub_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['_wub_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::ACTION ) ) {
			$done( 'error' );
		}

		// Honeypot: bots fill it; pretend success and store nothing.
		if ( ! empty( $_POST['wub_website'] ) ) {
			$done( 'ok' );
		}

		$email = isset( $_POST['wub_email'] ) ? sanitize_email( wp_unslash( (string) $_POST['wub_email'] ) ) : '';
		if ( '' === $email || ! is_email( $email ) ) {
			$done( 'invalid' );
		}

		// Light rate limit per visitor.
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key   = 'wub_nl_' . md5( $ip );
		$count = (int) get_transient( $key );
		if ( $count >= 5 ) {
			$done( 'error' );
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );

		$subscribers = get_option( self::SUBSCRIBERS_OPTION, array() );
		$subscribers = is_array( $subscribers ) ? $subscribers : array();
		$id          = md5( strtolower( $email ) );
		if ( ! isset( $subscribers[ $id ] ) ) {
			if ( count( $subscribers ) >= self::MAX_SUBSCRIBERS ) {
				$done( 'error' );
			}
			$subscribers[ $id ] = array(
				'email' => $email,
				'time'  => time(),
			);
			update_option( self::SUBSCRIBERS_OPTION, $subscribers, false );
			/**
			 * Fires after a new newsletter subscriber is stored.
			 *
			 * @param string $email Subscriber email.
			 */
			do_action( 'wub_shop_newsletter_subscribed', $email );
		}
		$done( 'ok' );
	}

	/**
	 * Enabled payment methods as plain labels (genuine data only).
	 *
	 * @return list<string>
	 */
	public static function payment_labels(): array {
		$labels = array();
		if ( function_exists( 'WC' ) ) {
			foreach ( WC()->payment_gateways()->payment_gateways() as $gateway ) {
				if ( 'yes' !== $gateway->enabled ) {
					continue;
				}
				$title = trim( wp_strip_all_tags( (string) ( 'cod' === $gateway->id ? __( 'Cash on delivery', 'wub-shop' ) : $gateway->get_title() ) ) );
				if ( '' === $title ) {
					$title = trim( wp_strip_all_tags( (string) $gateway->get_method_title() ) );
				}
				if ( '' !== $title ) {
					$labels[] = $title;
				}
			}
		}
		/**
		 * Filter the footer payment badges.
		 *
		 * @param list<string> $labels Labels of enabled payment methods.
		 */
		$labels = apply_filters( 'wub_shop_footer_payment_methods', $labels );
		return array_slice( array_values( array_unique( array_filter( array_map( 'strval', (array) $labels ) ) ) ), 0, 8 );
	}

	/**
	 * Bottom bar: copyright, payment badges, back to top.
	 *
	 * @param array<string, string>|string $atts Shortcode attributes (`payments="0"` hides badges).
	 */
	public function bottom( $atts = array() ): string {
		$atts = shortcode_atts( array( 'payments' => '1' ), is_array( $atts ) ? $atts : array() );

		$html = '<div class="wub-footer-bottom__inner"><p class="wub-footer-copy">' . esc_html(
			sprintf(
				/* translators: 1: year, 2: site name. */
				__( '© %1$s %2$s. All rights reserved.', 'wub-shop' ),
				wp_date( 'Y' ),
				get_bloginfo( 'name' )
			)
		) . '</p>';

		$badges = '1' === $atts['payments'] ? self::payment_labels() : array();
		if ( array() !== $badges ) {
			$html .= '<ul class="wub-footer-payments" aria-label="' . esc_attr__( 'Payment methods', 'wub-shop' ) . '">';
			foreach ( $badges as $label ) {
				$html .= '<li>' . esc_html( $label ) . '</li>';
			}
			$html .= '</ul>';
		}

		if ( \WubShop\Core\Options::get( 'general.back_to_top' ) ) {
			$html .= '<a class="wub-footer-top" href="#top">' . wub_shop_icon( 'arrow-up', array( 'size' => 16 ) ) . esc_html__( 'Back to top', 'wub-shop' ) . '</a>';
		}
		return $html . '</div>';
	}
}
