<?php
/**
 * Payment rules: force bank transfer (bacs) for orders above a threshold.
 * Settings: Custom Checkout → Thanh toán → "Bắt buộc chuyển khoản".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Payment_Rules {

	public function __construct() {
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'filter_gateways' ), 100 );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_checkout' ), 10, 2 );
	}

	/**
	 * Threshold in VND, or 0 when the rule is off.
	 */
	private function get_threshold() {
		if ( 'yes' !== get_option( 'cc_force_bacs_enable', '' ) ) {
			return 0;
		}
		return (float) preg_replace( '/[^0-9]/', '', (string) get_option( 'cc_force_bacs_threshold', '' ) );
	}

	/**
	 * Current total: the order on the order-pay page, otherwise the cart.
	 */
	private function get_current_total() {
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-pay' ) ) {
			$order_id = absint( get_query_var( 'order-pay' ) );
			$order    = $order_id ? wc_get_order( $order_id ) : false;
			return $order ? (float) $order->get_total() : null;
		}
		if ( function_exists( 'WC' ) && WC()->cart ) {
			return (float) WC()->cart->get_total( 'edit' );
		}
		return null;
	}

	private function rule_applies() {
		$threshold = $this->get_threshold();
		if ( $threshold <= 0 ) {
			return false;
		}
		$total = $this->get_current_total();
		return null !== $total && $total > $threshold;
	}

	public function filter_gateways( $gateways ) {
		if ( ! is_array( $gateways ) || ( is_admin() && ! wp_doing_ajax() ) ) {
			return $gateways;
		}
		// Never leave the customer with no way to pay.
		if ( ! isset( $gateways['bacs'] ) ) {
			return $gateways;
		}
		if ( $this->rule_applies() ) {
			$gateways = array( 'bacs' => $gateways['bacs'] );
		}
		return $gateways;
	}

	public function validate_checkout( $data, $errors ) {
		if ( empty( $data['payment_method'] ) || 'bacs' === $data['payment_method'] ) {
			return;
		}
		if ( $this->rule_applies() ) {
			$errors->add(
				'cc_force_bacs',
				sprintf(
					'Đơn hàng trên %s chỉ hỗ trợ thanh toán bằng chuyển khoản. Vui lòng chọn "Chuyển khoản ngân hàng".',
					wp_strip_all_tags( wc_price( $this->get_threshold() ) )
				)
			);
		}
	}
}
