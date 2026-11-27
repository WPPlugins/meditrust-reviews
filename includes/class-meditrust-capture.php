<?php
/**
 * Send order data to Meditrust so the customer receives the survey.
 *
 * @package Meditrust
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Meditrust_Capture.
 */
class Meditrust_Capture {

	/**
	 * Hook into WooCommerce.
	 */
	public function __construct() {
		add_action( 'woocommerce_order_status_changed', array( $this, 'capture_order' ), 10, 4 );
	}

	/**
	 * Send order data when the new status matches the configured one.
	 *
	 * @param int      $order_id   Order ID.
	 * @param string   $old_status Previous status.
	 * @param string   $new_status New status.
	 * @param WC_Order $order      Order object.
	 *
	 * @return void
	 */
	public function capture_order( $order_id, $old_status, $new_status, $order ) {
		$option_status = (string) get_option( 'meditrust_order_status', '' );
		if ( '' === $option_status || ! is_object( $order ) ) {
			return;
		}

		if ( str_replace( 'wc-', '', $option_status ) !== $new_status ) {
			return;
		}

		$private_key = Meditrust_Helper::private_key();
		if ( '' === $private_key ) {
			return;
		}

		$created = $order->get_date_created();
		$body    = array(
			'privateKey'      => $private_key,
			'name'            => sanitize_text_field( trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) ),
			'email'           => sanitize_email( $order->get_billing_email() ),
			'mobile'          => sanitize_text_field( $order->get_billing_phone() ),
			'customer_id'     => absint( $order->get_customer_id() ),
			'location'        => sanitize_text_field( $order->get_billing_city() ),
			'location_cp'     => sanitize_text_field( $order->get_billing_postcode() ),
			'country'         => sanitize_text_field( $order->get_billing_country() ),
			'language'        => sanitize_text_field( substr( determine_locale(), 0, 2 ) ),
			'sex'             => sanitize_text_field( (string) $order->get_meta( 'billing_sex', true ) ),
			'patient_meeting' => $created ? $created->date( 'Y-m-d' ) : '',
		);

		wp_safe_remote_post(
			MEDITRUST_API_BASE . 'api/woocommerce/capture.php',
			array(
				'body'     => $body,
				'timeout'  => 15,
				'blocking' => false,
			)
		);
	}
}
