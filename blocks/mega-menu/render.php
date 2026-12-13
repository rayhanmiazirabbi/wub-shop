<?php
/**
 * Mega menu block render.
 *
 * Renders a navigation item with a toggle and a panel holding the chosen
 * "Mega menu" template part. Falls back to a plain link (or nothing) when the
 * part is missing or empty, so the menu never shows a blank panel.
 *
 * @package WubShop
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

declare( strict_types=1 );

use WubShop\Layout\MegaMenu;

defined( 'ABSPATH' ) || exit;

$wub_shop_label = is_string( $attributes['label'] ?? null ) ? trim( wp_strip_all_tags( $attributes['label'] ) ) : '';
$wub_shop_url   = is_string( $attributes['url'] ?? null ) ? esc_url( $attributes['url'] ) : '';
$wub_shop_slug  = MegaMenu::part_slug( $attributes['menuSlug'] ?? '' );

if ( '' === $wub_shop_label ) {
	return;
}

$wub_shop_panel = '' === $wub_shop_slug ? '' : MegaMenu::render_part( $wub_shop_slug );

if ( ! MegaMenu::has_content( $wub_shop_panel ) ) {
	if ( '' !== $wub_shop_url ) {
		printf(
			'<li %1$s><a class="wp-block-navigation-item__content" href="%2$s"><span class="wp-block-navigation-item__label">%3$s</span></a></li>',
			get_block_wrapper_attributes( array( 'class' => 'wp-block-navigation-item' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core.
			esc_url( $wub_shop_url ),
			esc_html( $wub_shop_label )
		);
	}
	return;
}

$wub_shop_id      = wp_unique_id( 'wub-mega-menu-' );
$wub_shop_chevron = wub_shop_icon(
	'chevron-down',
	array(
		'size'  => 16,
		'class' => 'wub-mega-menu__icon',
	)
);
?>
<li <?php echo get_block_wrapper_attributes( array( 'class' => 'wp-block-navigation-item wub-mega-menu' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
	<?php if ( '' !== $wub_shop_url ) : ?>
		<a class="wp-block-navigation-item__content wub-mega-menu__link" href="<?php echo esc_url( $wub_shop_url ); ?>"><span class="wp-block-navigation-item__label"><?php echo esc_html( $wub_shop_label ); ?></span></a>
		<button type="button" class="wub-mega-menu__toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $wub_shop_id ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: menu item label, e.g. Shop. */ __( '%s menu', 'wub-shop' ), $wub_shop_label ) ); ?>">
			<?php echo $wub_shop_chevron; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in IconRegistry::render(). ?>
		</button>
	<?php else : ?>
		<button type="button" class="wp-block-navigation-item__content wub-mega-menu__toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $wub_shop_id ); ?>">
			<span class="wp-block-navigation-item__label"><?php echo esc_html( $wub_shop_label ); ?></span>
			<?php echo $wub_shop_chevron; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in IconRegistry::render(). ?>
		</button>
	<?php endif; ?>
	<div class="wub-mega-menu__panel" id="<?php echo esc_attr( $wub_shop_id ); ?>">
		<?php echo $wub_shop_panel; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered blocks. ?>
	</div>
</li>
