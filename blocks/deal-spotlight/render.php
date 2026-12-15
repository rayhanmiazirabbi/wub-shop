<?php
/**
 * Deal spotlight block render.
 *
 * One product that is on sale right now, read through the product CRUD
 * API. The saving is computed from its real regular and sale prices. The
 * countdown only appears when the sale has a scheduled end date, counts to
 * that date and then says the offer ended; it never restarts. The stock
 * line is the product's own stock quantity, only when it manages stock.
 *
 * @package WubShop
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

declare( strict_types=1 );

use WubShop\WooCommerce\CommerceBlocks;
use WubShop\WooCommerce\Promotions;

defined( 'ABSPATH' ) || exit;

$wub_shop_product = Promotions::deal_product(
	is_numeric( $attributes['productId'] ?? null ) ? (int) $attributes['productId'] : 0,
	false !== ( $attributes['inStockOnly'] ?? true )
);
if ( null === $wub_shop_product ) {
	return;
}

$wub_shop_url     = $wub_shop_product->get_permalink();
$wub_shop_name    = $wub_shop_product->get_name();
$wub_shop_saving  = Promotions::saving( $wub_shop_product );
$wub_shop_end     = false !== ( $attributes['showCountdown'] ?? true ) ? Promotions::sale_end( $wub_shop_product ) : null;
$wub_shop_eyebrow = is_string( $attributes['eyebrow'] ?? null ) ? trim( wp_strip_all_tags( $attributes['eyebrow'] ) ) : '';

$wub_shop_image = $wub_shop_product->get_image(
	'woocommerce_single',
	array(
		'class'    => 'wub-deal__image',
		'sizes'    => '(min-width: 782px) 40vw, 100vw',
		'decoding' => 'async',
		'loading'  => 'lazy',
	)
);

// Countdown to the real sale end.
$wub_shop_countdown = '';
if ( null !== $wub_shop_end ) {
	$wub_shop_left  = Promotions::time_left( $wub_shop_end, time() );
	$wub_shop_units = array(
		'd' => __( 'Days', 'wub-shop' ),
		'h' => __( 'Hours', 'wub-shop' ),
		'm' => __( 'Minutes', 'wub-shop' ),
		's' => __( 'Seconds', 'wub-shop' ),
	);
	$wub_shop_boxes = '';
	foreach ( $wub_shop_units as $wub_shop_key => $wub_shop_unit ) {
		$wub_shop_boxes .= sprintf(
			'<span class="wub-countdown__unit"><span class="wub-countdown__value" data-unit="%1$s">%2$s</span><span class="wub-countdown__label">%3$s</span></span>',
			esc_attr( $wub_shop_key ),
			esc_html( str_pad( (string) $wub_shop_left[ $wub_shop_key ], 2, '0', STR_PAD_LEFT ) ),
			esc_html( $wub_shop_unit )
		);
	}
	$wub_shop_countdown = sprintf(
		'<div class="wub-countdown" data-wub-countdown="%1$d" data-ended="%2$s"><p class="wub-countdown__caption">%3$s</p><div class="wub-countdown__units" aria-hidden="true">%4$s</div></div>',
		$wub_shop_end * 1000,
		esc_attr__( 'This offer has ended.', 'wub-shop' ),
		sprintf(
			/* translators: %s: date and time the sale ends. */
			esc_html__( 'Sale ends %s', 'wub-shop' ),
			sprintf(
				'<time datetime="%1$s">%2$s</time>',
				esc_attr( gmdate( 'c', $wub_shop_end ) ),
				esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $wub_shop_end ) )
			)
		),
		$wub_shop_boxes
	);
}

// Real stock count, only when the product tracks it.
$wub_shop_stock = '';
if ( false !== ( $attributes['showStock'] ?? true ) && $wub_shop_product->managing_stock() && (int) $wub_shop_product->get_stock_quantity() > 0 ) {
	$wub_shop_stock = sprintf(
		'<p class="wub-deal__stock">%s</p>',
		esc_html(
			sprintf(
				/* translators: %s: number of items in stock. */
				_n( '%s in stock', '%s in stock', (int) $wub_shop_product->get_stock_quantity(), 'wub-shop' ),
				number_format_i18n( (int) $wub_shop_product->get_stock_quantity() )
			)
		)
	);
}

$wub_shop_description = '';
if ( false !== ( $attributes['showDescription'] ?? true ) ) {
	$wub_shop_short = wp_strip_all_tags( (string) $wub_shop_product->get_short_description() );
	if ( '' !== trim( $wub_shop_short ) ) {
		$wub_shop_description = '<p class="wub-deal__description">' . esc_html( wp_trim_words( $wub_shop_short, 30 ) ) . '</p>';
	}
}

// Same purchase action as the product cards (quick add or options dialog).
$wub_shop_action = ( new CommerceBlocks() )->card_action_attributes( array(), $wub_shop_product );
$wub_shop_button = sprintf(
	'<a class="wp-element-button wub-deal__button" href="%1$s"%2$s>%3$s</a>',
	esc_url( isset( $wub_shop_action['data-wub-card-cart'] ) && 'simple' === $wub_shop_action['data-wub-card-cart'] ? $wub_shop_product->add_to_cart_url() : $wub_shop_url ),
	implode(
		'',
		array_map(
			static fn( string $name, $value ): string => sprintf( ' %1$s="%2$s"', esc_attr( $name ), esc_attr( (string) $value ) ),
			array_keys( $wub_shop_action ),
			$wub_shop_action
		)
	) . ( isset( $wub_shop_action['data-wub-card-cart'] ) ? ' rel="nofollow"' : '' ),
	esc_html( wp_strip_all_tags( $wub_shop_product->add_to_cart_text() ) )
);

$wub_shop_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'wub-deal is-image-' . ( 'right' === ( $attributes['imagePosition'] ?? 'left' ) ? 'right' : 'left' ),
	)
);
?>
<section <?php echo $wub_shop_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
	<a class="wub-deal__media" href="<?php echo esc_url( $wub_shop_url ); ?>" tabindex="-1" aria-hidden="true">
		<?php echo $wub_shop_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core image markup. ?>
		<?php if ( null !== $wub_shop_saving['percent'] ) : ?>
			<span class="wub-deal__badge"><?php echo esc_html( CommerceBlocks::badge_label( $wub_shop_saving['percent'], $wub_shop_saving['range'] ) ); ?></span>
		<?php endif; ?>
	</a>
	<div class="wub-deal__content">
		<?php if ( '' !== $wub_shop_eyebrow ) : ?>
			<p class="wub-deal__eyebrow"><?php echo esc_html( $wub_shop_eyebrow ); ?></p>
		<?php endif; ?>
		<h2 class="wub-deal__title"><a href="<?php echo esc_url( $wub_shop_url ); ?>"><?php echo esc_html( $wub_shop_name ); ?></a></h2>
		<div class="wub-deal__price"><?php echo wp_kses_post( $wub_shop_product->get_price_html() ); ?></div>
		<?php
		echo $wub_shop_description . $wub_shop_countdown . $wub_shop_stock; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above.
		echo $wub_shop_button; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above.
		?>
	</div>
</section>
