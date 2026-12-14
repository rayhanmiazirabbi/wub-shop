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

$wub_shop_chat_url = 'https://wa.me/' . $wub_shop_phone;
if ( ! empty( $attributes['productInquiry'] ) ) {
	if ( ! function_exists( 'wc_get_product' ) || ! is_singular( 'product' ) ) {
		return;
	}
	$wub_shop_product = wc_get_product( get_queried_object_id() );
	if ( ! $wub_shop_product ) {
		return;
	}
	$wub_shop_message = sprintf(
		/* translators: %s: product name. */
		__( 'Hi! I’d like to know more about %s.', 'wub-shop' ),
		wp_specialchars_decode( $wub_shop_product->get_name(), ENT_QUOTES )
	);
	if ( '' !== $wub_shop_product->get_sku() ) {
		$wub_shop_message .= ' (' . __( 'SKU:', 'wub-shop' ) . ' ' . $wub_shop_product->get_sku() . ')';
	}
	$wub_shop_chat_url .= '?text=' . rawurlencode( $wub_shop_message . ' ' . $wub_shop_product->get_permalink() );
}
?>
<a <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?> href="<?php echo esc_url( $wub_shop_chat_url ); ?>" rel="noreferrer">
	<?php echo block_core_social_link_get_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG from WordPress core. ?>
	<span class="screen-reader-text"><?php esc_html_e( 'Chat on WhatsApp', 'wub-shop' ); ?></span>
</a>
