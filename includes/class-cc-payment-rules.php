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
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'restore_cod' ), 20 );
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

	/**
	 * COD (thanh toán khi nhận hàng) bị WooCommerce ẩn khi site chưa cài phương thức giao hàng nào:
	 * khi đó WooCommerce coi giỏ hàng "không cần giao" và COD mặc định không nhận đơn hàng ảo.
	 * Giỏ có sản phẩm cần giao (không phải hàng ảo) thì vẫn hiện COD.
	 */
	public function restore_cod( $gateways ) {
		if ( ! is_array( $gateways ) || isset( $gateways['cod'] ) || ( is_admin() && ! wp_doing_ajax() ) ) {
			return $gateways;
		}
		if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() || WC()->cart->needs_shipping() ) {
			return $gateways;
		}
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-pay' ) ) {
			return $gateways;
		}

		$has_physical = false;
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( isset( $item['data'] ) && $item['data'] instanceof WC_Product && $item['data']->needs_shipping() ) {
				$has_physical = true;
				break;
			}
		}
		if ( ! $has_physical ) {
			return $gateways;
		}

		$all = WC()->payment_gateways()->payment_gateways();
		$cod = isset( $all['cod'] ) ? $all['cod'] : null;
		// Chỉ khôi phục khi COD đang bật và không giới hạn theo phương thức giao hàng.
		if ( ! $cod || 'yes' !== $cod->enabled || ! empty( $cod->enable_for_methods ) ) {
			return $gateways;
		}

		// Giữ đúng thứ tự sắp xếp trong WooCommerce → Cài đặt → Thanh toán.
		$ordered = array();
		foreach ( $all as $id => $gateway ) {
			if ( isset( $gateways[ $id ] ) ) {
				$ordered[ $id ] = $gateways[ $id ];
			} elseif ( 'cod' === $id ) {
				$ordered[ $id ] = $cod;
			}
		}
		foreach ( $gateways as $id => $gateway ) {
			if ( ! isset( $ordered[ $id ] ) ) {
				$ordered[ $id ] = $gateway;
			}
		}
		return $ordered;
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
