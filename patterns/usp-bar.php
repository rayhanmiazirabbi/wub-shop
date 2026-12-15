<?php
/**
 * Title: Benefits bar
 * Slug: wub-shop/usp-bar
 * Categories: wub-shop-ecommerce
 * Description: Three short promises with icons. Replace the text with promises your store keeps.
 *
 * @package WubShop
 */

?>
<!-- wp:group {"align":"full","className":"wub-usp-bar","backgroundColor":"base-2","layout":{"type":"constrained","contentSize":"80rem"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}}} -->
<div class="wp-block-group alignfull wub-usp-bar has-base-2-background-color has-background" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">
	<!-- wp:columns -->
	<div class="wp-block-columns">
		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:group {"className":"wub-usp-item","layout":{"type":"default"}} -->
			<div class="wp-block-group wub-usp-item">
				<!-- wp:html -->
				<span class="wub-usp-item__icon" aria-hidden="true"><?php wub_shop_the_icon( 'truck', array( 'size' => 20 ) ); ?></span>
				<!-- /wp:html -->
				<!-- wp:group {"className":"wub-usp-item__body","layout":{"type":"default"}} -->
				<div class="wp-block-group wub-usp-item__body">
					<!-- wp:heading {"level":3,"fontSize":"medium"} -->
					<h3 class="wp-block-heading has-medium-font-size"><?php esc_html_e( 'Delivery promise', 'wub-shop' ); ?></h3>
					<!-- /wp:heading -->
					<!-- wp:paragraph {"fontSize":"small"} -->
					<p class="has-small-font-size"><?php esc_html_e( 'Describe your delivery times and costs.', 'wub-shop' ); ?></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->
		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:group {"className":"wub-usp-item","layout":{"type":"default"}} -->
			<div class="wp-block-group wub-usp-item">
				<!-- wp:html -->
				<span class="wub-usp-item__icon" aria-hidden="true"><?php wub_shop_the_icon( 'check', array( 'size' => 20 ) ); ?></span>
				<!-- /wp:html -->
				<!-- wp:group {"className":"wub-usp-item__body","layout":{"type":"default"}} -->
				<div class="wp-block-group wub-usp-item__body">
					<!-- wp:heading {"level":3,"fontSize":"medium"} -->
					<h3 class="wp-block-heading has-medium-font-size"><?php esc_html_e( 'Returns policy', 'wub-shop' ); ?></h3>
					<!-- /wp:heading -->
					<!-- wp:paragraph {"fontSize":"small"} -->
					<p class="has-small-font-size"><?php esc_html_e( 'Describe how customers can return an order.', 'wub-shop' ); ?></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->
		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:group {"className":"wub-usp-item","layout":{"type":"default"}} -->
			<div class="wp-block-group wub-usp-item">
				<!-- wp:html -->
				<span class="wub-usp-item__icon" aria-hidden="true"><?php wub_shop_the_icon( 'info', array( 'size' => 20 ) ); ?></span>
				<!-- /wp:html -->
				<!-- wp:group {"className":"wub-usp-item__body","layout":{"type":"default"}} -->
				<div class="wp-block-group wub-usp-item__body">
					<!-- wp:heading {"level":3,"fontSize":"medium"} -->
					<h3 class="wp-block-heading has-medium-font-size"><?php esc_html_e( 'Support', 'wub-shop' ); ?></h3>
					<!-- /wp:heading -->
					<!-- wp:paragraph {"fontSize":"small"} -->
					<p class="has-small-font-size"><?php esc_html_e( 'Say how and when customers can reach you.', 'wub-shop' ); ?></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
