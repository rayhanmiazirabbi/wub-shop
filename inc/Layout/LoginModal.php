<?php
/**
 * Header login modal.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Layout;

use WubShop\Core\Options;
use WubShop\Core\Theme;

/**
 * `wub-shop/login-modal` renders an account link in the header. For guests with
 * the `header.login_modal` option on, a `<dialog>` is rendered next to it and
 * the `@wub-shop/login-modal` module opens it instead of following the link.
 *
 * The dialog holds no form markup: the sign-in form (with a fresh nonce) is
 * fetched from the My Account page on first open, so a cached page never ships
 * a stale nonce. Without JavaScript the link goes to the My Account page.
 */
final class LoginModal {

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_block' ) );
		add_filter( 'authenticate', array( $this, 'generic_login_error' ), 100 );
		add_filter( 'option_woocommerce_enable_myaccount_registration', array( $this, 'allow_registration' ) );
		Theme::instance()->assets()->add_module( '@wub-shop/login-modal', 'login-modal' );
	}

	/**
	 * Register the block.
	 */
	public function register_block(): void {
		register_block_type( WUB_SHOP_DIR . '/blocks/login-modal' );
	}

	/**
	 * Whether the dialog is rendered for this request.
	 *
	 * @param bool $enabled   `header.login_modal` option.
	 * @param bool $logged_in Visitor is signed in.
	 * @param bool $has_page  A My Account page exists to fetch the form from.
	 */
	public static function uses_dialog( bool $enabled, bool $logged_in, bool $has_page ): bool {
		return $enabled && ! $logged_in && $has_page;
	}

	/**
	 * Option value for the template.
	 */
	public static function enabled(): bool {
		return (bool) Options::get( 'header.login_modal' );
	}

	/**
	 * Account page URL: My Account with WooCommerce, the login screen without.
	 */
	public static function account_url(): string {
		return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
	}

	/**
	 * Same message for an unknown account and a wrong password, so the form
	 * does not reveal which accounts exist.
	 *
	 * @param mixed $user User, error or null from earlier `authenticate` filters.
	 * @return mixed
	 */
	public function generic_login_error( $user ) {
		if ( $user instanceof \WP_Error && array_intersect( array( 'invalid_username', 'invalid_email', 'incorrect_password' ), $user->get_error_codes() ) ) {
			return new \WP_Error( 'wub_invalid_login', __( 'Incorrect username or password.', 'wub-shop' ) );
		}
		return $user;
	}

	/**
	 * Give shoppers a way to create an account from the sign-in and My Account screens.
	 *
	 * @param mixed $value Stored option value.
	 */
	public function allow_registration( $value ): string {
		unset( $value );
		return 'yes';
	}
}
