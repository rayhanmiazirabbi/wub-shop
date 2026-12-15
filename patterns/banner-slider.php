<?php
/**
 * Title: Store banner slider
 * Slug: wub-shop/banner-slider
 * Categories: wub-shop-ecommerce
 *
 * @package WubShop
 */

if ( ! function_exists( 'wc_get_page_permalink' ) ) {
	return;
}

$wub_shop_shop   = wc_get_page_permalink( 'shop' );
$wub_shop_slides = array(
	array(
		'image'   => 'beauty',
		'alt'     => __( 'Skin care bottles and a pink flower on rose stone', 'wub-shop' ),
		'label'   => __( 'Daily essentials', 'wub-shop' ),
		'heading' => __( 'The beauty edit', 'wub-shop' ),
		'button'  => __( 'Shop now', 'wub-shop' ),
		'url'     => $wub_shop_shop,
	),
	array(
		'image'   => 'gifts',
		'alt'     => __( 'Ivory and sage gift boxes wrapped in gold ribbon', 'wub-shop' ),
		'label'   => __( 'New arrivals', 'wub-shop' ),
		'heading' => __( 'Fresh gift ideas', 'wub-shop' ),
		'button'  => __( 'Explore', 'wub-shop' ),
		'url'     => add_query_arg( 'orderby', 'date', $wub_shop_shop ),
	),
);
?>
<!-- wp:wub-shop/slider {"align":"wide","autoplay":true,"mobileRatio":"21/9","className":"wub-hero"} -->
<?php foreach ( $wub_shop_slides as $wub_shop_slide ) : ?>
	<?php
	$wub_shop_attrs = array(
		'imageUrl' => get_theme_file_uri( 'assets/images/' . $wub_shop_slide['image'] . '.webp' ),
		'alt'      => $wub_shop_slide['alt'],
		'panel'    => false,
	);
	?>
	<!-- wp:wub-shop/slide <?php echo serialize_block_attributes( $wub_shop_attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?> -->
		<!-- wp:paragraph {"className":"is-style-eyebrow"} -->
		<p class="is-style-eyebrow"><?php echo esc_html( $wub_shop_slide['label'] ); ?></p>
		<!-- /wp:paragraph -->
		<!-- wp:heading -->
		<h2 class="wp-block-heading"><?php echo esc_html( $wub_shop_slide['heading'] ); ?></h2>
		<!-- /wp:heading -->
		<!-- wp:buttons -->
		<div class="wp-block-buttons">
			<!-- wp:button -->
			<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $wub_shop_slide['url'] ); ?>"><?php echo esc_html( $wub_shop_slide['button'] ); ?></a></div>
			<!-- /wp:button -->
		</div>
		<!-- /wp:buttons -->
	<!-- /wp:wub-shop/slide -->
<?php endforeach; ?>
<!-- /wp:wub-shop/slider -->
