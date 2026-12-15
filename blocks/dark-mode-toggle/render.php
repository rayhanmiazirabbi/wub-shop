<?php
/**
 * Dark mode toggle render. Prints nothing unless dark mode is set to manual.
 *
 * @package WubShop
 */

declare( strict_types=1 );

use WubShop\Core\Options;

defined( 'ABSPATH' ) || exit;

if ( 'manual' !== Options::get( 'general.dark_mode' ) ) {
	return;
}
?>
<button type="button" <?php echo get_block_wrapper_attributes( array( 'class' => 'wub-dark-toggle' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?> aria-pressed="false" title="<?php esc_attr_e( 'Dark mode', 'wub-shop' ); ?>" data-wub-dark-toggle>
	<?php echo wub_shop_icon( 'eye', array( 'size' => 20 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in IconRegistry::render(). ?>
	<span class="screen-reader-text"><?php esc_html_e( 'Dark mode', 'wub-shop' ); ?></span>
</button>
