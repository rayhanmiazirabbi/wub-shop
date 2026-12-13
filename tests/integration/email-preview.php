<?php
/**
 * Generate HTML and plain text locally from a fixture order, without sending mail.
 * Usage: wp eval-file tests/integration/email-preview.php <order-id> <output-dir>
 *
 * @package WubShop
 */

defined( 'WP_CLI' ) && WP_CLI || exit;
if ( 'local' !== wp_get_environment_type() || empty( $args[0] ) || empty( $args[1] ) || ! is_dir( $args[1] ) ) {
	WP_CLI::error( 'Provide a local fixture order and an existing private output directory.' );
}
$order = wc_get_order( absint( $args[0] ) );
if ( ! $order || ! str_ends_with( $order->get_billing_email(), '@example.test' ) ) {
	WP_CLI::error( 'Use a fixture shopper at example.test.' );
}

foreach ( WC()->mailer()->get_emails() as $email ) {
	if ( ! in_array( $email->id, array( 'new_order', 'customer_processing_order', 'customer_completed_order', 'customer_on_hold_order', 'customer_invoice' ), true ) ) {
		continue;
	}
	$email->object    = $order;
	$email->recipient = $order->get_billing_email();
	$html             = $email->style_inline( $email->get_content_html() );
	$plain            = $email->get_content_plain();
	foreach ( array( 'html' => $html, 'txt' => $plain ) as $ext => $body ) {
		if ( ! str_contains( wp_strip_all_tags( $body ), $order->get_order_number() ) || ! file_put_contents( trailingslashit( $args[1] ) . $email->id . '.' . $ext, $body ) ) {
			WP_CLI::error( 'Missing order or failed write for ' . $email->id . '.' . $ext );
		}
	}
	WP_CLI::success( $email->id );
}
