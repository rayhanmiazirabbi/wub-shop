<?php
/**
 * Review highlights block render.
 *
 * Shows approved product reviews (newest first) that match the filters. The
 * summary is computed from every approved review in the store, whatever the
 * filters, so "4 stars and up" never inflates the average. Renders nothing
 * when no review matches.
 *
 * @package WubShop
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

declare( strict_types=1 );

use WubShop\Layout\Scroller;
use WubShop\WooCommerce\CommerceBlocks;

defined( 'ABSPATH' ) || exit;

if ( 'yes' !== get_option( 'woocommerce_enable_reviews', 'yes' ) ) {
	return;
}

$wub_shop_reviews = CommerceBlocks::reviews(
	CommerceBlocks::clamp( $attributes['limit'] ?? 6, 1, 24, 6 ),
	CommerceBlocks::clamp( $attributes['minRating'] ?? 4, 1, 5, 4 ),
	true === ( $attributes['verifiedOnly'] ?? false ),
	true === ( $attributes['photosOnly'] ?? false )
);
if ( array() === $wub_shop_reviews ) {
	return;
}

$wub_shop_scroll  = 'scroll' === ( $attributes['layout'] ?? 'scroll' );
$wub_shop_columns = CommerceBlocks::clamp( $attributes['columns'] ?? 3, 1, 4, 3 );

$wub_shop_summary = '';
if ( false !== ( $attributes['showSummary'] ?? true ) ) {
	$wub_shop_totals = CommerceBlocks::review_summary();
	if ( $wub_shop_totals['count'] > 0 ) {
		$wub_shop_average = number_format_i18n( $wub_shop_totals['average'], 1 );
		$wub_shop_summary = sprintf(
			'<div class="wub-review-summary"><p class="wub-review-summary__score"><span class="wub-review-summary__average">%1$s</span> %2$s</p><p class="wub-review-summary__count">%3$s</p></div>',
			esc_html( $wub_shop_average ),
			CommerceBlocks::stars(
				$wub_shop_totals['average'],
				/* translators: %s: average rating, e.g. 4.7. */
				sprintf( __( 'Average rating %s out of 5', 'wub-shop' ), $wub_shop_average )
			),
			esc_html(
				sprintf(
					/* translators: %s: number of reviews. */
					_n( 'Based on %s review', 'Based on %s reviews', $wub_shop_totals['count'], 'wub-shop' ),
					number_format_i18n( $wub_shop_totals['count'] )
				)
			)
		);
	}
}

$wub_shop_items = '';
foreach ( $wub_shop_reviews as $wub_shop_review ) {
	$wub_shop_rating  = (int) get_comment_meta( (int) $wub_shop_review->comment_ID, 'rating', true );
	$wub_shop_product = (int) $wub_shop_review->comment_post_ID;
	$wub_shop_text    = wp_trim_words( wp_strip_all_tags( $wub_shop_review->comment_content ), 40, '…' );
	if ( '' === trim( $wub_shop_text ) ) {
		continue;
	}

	$wub_shop_photo  = '';
	$wub_shop_photos = get_comment_meta( (int) $wub_shop_review->comment_ID, CommerceBlocks::PHOTOS_META, true );
	if ( is_array( $wub_shop_photos ) && isset( $wub_shop_photos[0] ) && wp_attachment_is_image( (int) $wub_shop_photos[0] ) ) {
		$wub_shop_photo = wp_get_attachment_image(
			(int) $wub_shop_photos[0],
			'woocommerce_thumbnail',
			false,
			array(
				'class'    => 'wub-review-card__photo',
				/* translators: %s: reviewer name. */
				'alt'      => sprintf( __( 'Photo from %s', 'wub-shop' ), $wub_shop_review->comment_author ),
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);
	}

	$wub_shop_verified = '1' === (string) get_comment_meta( (int) $wub_shop_review->comment_ID, 'verified', true )
		? '<span class="wub-review-card__verified">' . wub_shop_icon( 'check', array( 'size' => 14 ) ) . esc_html__( 'Verified owner', 'wub-shop' ) . '</span>'
		: '';

	$wub_shop_items .= sprintf(
		'<li class="wub-review-card"><figure class="wub-review-card__body">%1$s%2$s<blockquote class="wub-review-card__text"><p>%3$s</p></blockquote><figcaption class="wub-review-card__meta"><span class="wub-review-card__author">%4$s</span>%5$s<span class="wub-review-card__product">%6$s</span></figcaption></figure></li>',
		$wub_shop_rating > 0 ? CommerceBlocks::stars(
			(float) $wub_shop_rating,
			/* translators: %d: star rating. */
			sprintf( __( 'Rated %d out of 5', 'wub-shop' ), $wub_shop_rating )
		) : '',
		$wub_shop_photo,
		esc_html( $wub_shop_text ),
		esc_html( $wub_shop_review->comment_author ),
		$wub_shop_verified,
		sprintf(
			/* translators: %s: product link. */
			esc_html__( 'on %s', 'wub-shop' ),
			sprintf( '<a href="%1$s">%2$s</a>', esc_url( (string) get_permalink( $wub_shop_product ) ), esc_html( get_the_title( $wub_shop_product ) ) )
		)
	);
}

if ( '' === $wub_shop_items ) {
	return;
}

$wub_shop_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'wub-review-highlights is-layout-' . ( $wub_shop_scroll ? 'scroll wub-scroller' : 'grid' ),
		'style' => '--wub-columns:' . $wub_shop_columns . ';',
	)
);
?>
<div <?php echo $wub_shop_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
	<?php echo $wub_shop_summary; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above. ?>
	<ul class="wub-review-highlights__list<?php echo $wub_shop_scroll ? ' wub-scroller__track' : ''; ?>"<?php echo $wub_shop_scroll ? ' tabindex="0" aria-label="' . esc_attr__( 'Customer reviews', 'wub-shop' ) . '"' : ''; ?>>
		<?php echo $wub_shop_items; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above. ?>
	</ul>
	<?php
	if ( $wub_shop_scroll ) {
		echo Scroller::controls( __( 'reviews', 'wub-shop' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Scroller::controls().
	}
	?>
</div>
