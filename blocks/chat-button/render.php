<?php
/**
 * Render the chat-button block.
 *
 * @package WubShop
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

declare( strict_types=1 );

use WubShop\Core\Options;

defined( 'ABSPATH' ) || exit;

$wub_shop_phone = ltrim( (string) Options::get( 'integrations.whatsapp' ), '+' );
if ( '' === $wub_shop_phone ) {
	return;
}
?>
<a <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?> href="<?php echo esc_url( 'https://wa.me/' . $wub_shop_phone ); ?>" rel="noreferrer">
	<?php esc_html_e( 'Chat on WhatsApp', 'wub-shop' ); ?>
</a>
