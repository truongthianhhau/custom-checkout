<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Tính thuế VAT trên giỏ hàng / đơn hàng (hiển thị dòng phí riêng tại checkout).
 */
class CC_VAT_Calculator {

    public function __construct() {
        add_action( 'woocommerce_cart_calculate_fees', array( $this, 'add_vat_fee' ), 20 );
        add_action( 'woocommerce_checkout_create_order', array( $this, 'save_vat_to_order' ), 15, 2 );
        add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'display_vat_amount_admin' ), 15, 1 );
    }

    public static function is_enabled() {
        return get_option( 'cc_vat_calc_enable', 'no' ) === 'yes';
    }

    public static function get_rate() {
        $rate = (float) get_option( 'cc_vat_calc_rate', 10 );
        if ( $rate < 0 ) {
            $rate = 0;
        }
        if ( $rate > 100 ) {
            $rate = 100;
        }
        return $rate;
    }

    /**
     * @return bool
     */
    private function should_apply_vat() {
        if ( ! self::is_enabled() ) {
            return false;
        }

        if ( get_option( 'cc_vat_calc_only_invoice', 'no' ) !== 'yes' ) {
            return true;
        }

        return $this->is_vat_invoice_requested();
    }

    private function is_vat_invoice_requested() {
        if ( ! empty( $_POST['cc_vat_checkbox'] ) ) {
            return true;
        }

        if ( ! empty( $_POST['post_data'] ) ) {
            parse_str( wp_unslash( $_POST['post_data'] ), $post_data );
            if ( ! empty( $post_data['cc_vat_checkbox'] ) ) {
                return true;
            }
        }

        if ( WC()->session && WC()->session->get( 'cc_vat_invoice_requested' ) ) {
            return true;
        }

        return false;
    }

    public function add_vat_fee( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
            return;
        }
        if ( ! $cart || $cart->is_empty() ) {
            return;
        }

        if ( WC()->session ) {
            WC()->session->set( 'cc_vat_invoice_requested', $this->is_vat_invoice_requested() ? 'yes' : 'no' );
        }

        if ( ! $this->should_apply_vat() ) {
            return;
        }

        $rate = self::get_rate();
        if ( $rate <= 0 ) {
            return;
        }

        $base = $this->get_taxable_base( $cart );
        if ( $base <= 0 ) {
            return;
        }

        $vat_amount = round( $base * ( $rate / 100 ), wc_get_price_decimals() );

        if ( $vat_amount <= 0 ) {
            return;
        }

        $label = sprintf(
            /* translators: %s: VAT percentage */
            __( 'Thuế VAT (%s%%)', 'custom-checkout' ),
            wc_format_decimal( $rate, 1 )
        );

        $cart->add_fee( $label, $vat_amount, true );

        if ( WC()->session ) {
            WC()->session->set( 'cc_vat_calc_amount', $vat_amount );
            WC()->session->set( 'cc_vat_calc_rate', $rate );
            WC()->session->set( 'cc_vat_calc_base', $base );
        }
    }

    private function get_taxable_base( $cart ) {
        $base_mode = get_option( 'cc_vat_calc_base', 'subtotal' );
        $subtotal  = (float) $cart->get_subtotal();

        if ( 'subtotal_shipping' === $base_mode ) {
            $subtotal += (float) $cart->get_shipping_total();
        }

        $fees_total = 0;
        foreach ( $cart->get_fees() as $fee ) {
            if ( $fee->name && strpos( $fee->name, 'VAT' ) !== false ) {
                continue;
            }
            if ( $fee->total < 0 ) {
                $fees_total += abs( (float) $fee->total );
            }
        }

        return max( 0, $subtotal - $fees_total );
    }

    public function save_vat_to_order( $order, $data ) {
        if ( ! self::is_enabled() ) {
            return;
        }

        $amount = 0;
        foreach ( $order->get_fees() as $fee ) {
            if ( strpos( $fee->get_name(), 'VAT' ) !== false ) {
                $amount += (float) $fee->get_total();
            }
        }

        if ( $amount <= 0 && WC()->session ) {
            $amount = (float) WC()->session->get( 'cc_vat_calc_amount', 0 );
        }

        if ( $amount <= 0 ) {
            return;
        }

        $rate = self::get_rate();
        $order->update_meta_data( '_cc_vat_calc_amount', $amount );
        $order->update_meta_data( '_cc_vat_calc_rate', $rate );
        $order->save();
    }

    public function display_vat_amount_admin( $order ) {
        $amount = (float) $order->get_meta( '_cc_vat_calc_amount' );
        if ( $amount <= 0 ) {
            return;
        }
        $rate = $order->get_meta( '_cc_vat_calc_rate' );
        echo '<p><strong>' . esc_html__( 'Thuế VAT đã tính:', 'custom-checkout' ) . '</strong> ';
        echo esc_html( wc_price( $amount ) );
        if ( $rate !== '' ) {
            echo ' <span style="color:#64748b;">(' . esc_html( $rate ) . '%)</span>';
        }
        echo '</p>';
    }
}
