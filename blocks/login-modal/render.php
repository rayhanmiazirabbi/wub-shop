<?php
/**
 * Account link and login dialog render.
 *
 * @package WubShop
 */

declare( strict_types=1 );

use WubShop\Layout\LoginModal;

defined( 'ABSPATH' ) || exit;

$wub_shop_url    = LoginModal::account_url();
$wub_shop_in     = is_user_logged_in();
$wub_shop_dialog = LoginModal::uses_dialog( LoginModal::enabled(), $wub_shop_in, '' !== $wub_shop_url );
$wub_shop_label  = $wub_shop_in ? __( 'My account', 'wub-shop' ) : __( 'Sign in', 'wub-shop' );
$wub_shop_id     = wp_unique_id( 'wub-login-dialog-' );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'wub-login' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
	<a class="wub-login__link" href="<?php echo esc_url( $wub_shop_url ); ?>" title="<?php echo esc_attr( $wub_shop_label ); ?>" aria-label="<?php echo esc_attr( $wub_shop_label ); ?>"<?php echo $wub_shop_dialog ? ' data-wub-login-open="' . esc_attr( $wub_shop_id ) . '" aria-haspopup="dialog"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribute escaped above. ?>>
		<?php echo wub_shop_icon( 'user', array( 'size' => 20 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in IconRegistry::render(). ?>
		<span class="screen-reader-text"><?php echo esc_html( $wub_shop_label ); ?></span>
	</a>
	<?php if ( $wub_shop_dialog ) : ?>
		<dialog class="wub-login__dialog" id="<?php echo esc_attr( $wub_shop_id ); ?>" aria-labelledby="<?php echo esc_attr( $wub_shop_id ); ?>-title" data-account-url="<?php echo esc_url( $wub_shop_url ); ?>" data-register-label="<?php esc_attr_e( 'New here? Create an account', 'wub-shop' ); ?>">
			<div class="wub-login__header">
				<h2 id="<?php echo esc_attr( $wub_shop_id ); ?>-title"><?php esc_html_e( 'Sign in', 'wub-shop' ); ?></h2>
				<button type="button" class="wub-login__close" data-wub-login-close aria-label="<?php esc_attr_e( 'Close', 'wub-shop' ); ?>">
					<?php echo wub_shop_icon( 'close', array( 'size' => 20 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in IconRegistry::render(). ?>
				</button>
			</div>
			<div class="wub-login__body" data-wub-login-body aria-live="polite"></div>
		</dialog>
	<?php endif; ?>
</div>
