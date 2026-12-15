<?php
/**
 * Title: FAQ page
 * Slug: wub-shop/page-faq
 * Categories: wub-shop-pages
 * Description: Questions and answers as an accessible accordion.
 *
 * @package WubShop
 */

?>
<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group">
	<!-- wp:heading {"level":1} -->
	<h1 class="wp-block-heading"><?php esc_html_e( 'Frequently asked questions', 'wub-shop' ); ?></h1>
	<!-- /wp:heading -->
	<!-- wp:details {"summary":"<?php echo esc_attr( __( 'How long does delivery take?', 'wub-shop' ) ); ?>"} -->
	<details class="wp-block-details"><summary><?php esc_html_e( 'How long does delivery take?', 'wub-shop' ); ?></summary><!-- wp:paragraph {"placeholder":"Write the answer"} -->
		<p><?php esc_html_e( 'Write your answer here.', 'wub-shop' ); ?></p>
		<!-- /wp:paragraph --></details>
	<!-- /wp:details -->
	<!-- wp:details {"summary":"<?php echo esc_attr( __( 'How do I return an item?', 'wub-shop' ) ); ?>"} -->
	<details class="wp-block-details"><summary><?php esc_html_e( 'How do I return an item?', 'wub-shop' ); ?></summary><!-- wp:paragraph {"placeholder":"Write the answer"} -->
		<p><?php esc_html_e( 'Write your answer here.', 'wub-shop' ); ?></p>
		<!-- /wp:paragraph --></details>
	<!-- /wp:details -->
	<!-- wp:details {"summary":"<?php echo esc_attr( __( 'Which payment methods do you accept?', 'wub-shop' ) ); ?>"} -->
	<details class="wp-block-details"><summary><?php esc_html_e( 'Which payment methods do you accept?', 'wub-shop' ); ?></summary><!-- wp:paragraph {"placeholder":"Write the answer"} -->
		<p><?php esc_html_e( 'Write your answer here.', 'wub-shop' ); ?></p>
		<!-- /wp:paragraph --></details>
	<!-- /wp:details -->
</div>
<!-- /wp:group -->
