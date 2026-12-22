<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Gửi thông báo đơn hàng mới lên Telegram khi khách đặt hàng thành công.
 */
class CC_Telegram {

    public function __construct() {
        add_action( 'woocommerce_checkout_order_processed', array( $this, 'maybe_notify_new_order' ), 20, 3 );
        add_action( 'wp_ajax_cc_telegram_test', array( $this, 'ajax_test_message' ) );
    }

    public static function is_enabled() {
        return get_option( 'cc_telegram_enable', 'no' ) === 'yes'
            && self::get_bot_token() !== ''
            && self::get_chat_id() !== '';
    }

    public static function get_bot_token() {
        return trim( (string) get_option( 'cc_telegram_bot_token', '' ) );
    }

    public static function get_chat_id() {
        return trim( (string) get_option( 'cc_telegram_chat_id', '' ) );
    }

    public function maybe_notify_new_order( $order_id, $posted_data, $order ) {
        if ( ! self::is_enabled() ) {
            return;
        }

        if ( ! $order instanceof WC_Order ) {
            $order = wc_get_order( $order_id );
        }
        if ( ! $order ) {
            return;
        }

        if ( 'yes' === $order->get_meta( '_cc_telegram_notified' ) ) {
            return;
        }

        $sent = self::send_order_message( $order );
        if ( $sent ) {
            $order->update_meta_data( '_cc_telegram_notified', 'yes' );
            $order->save();
        }
    }

    /**
     * @param WC_Order $order
     * @return bool
     */
    public static function send_order_message( $order ) {
        $text = self::build_order_message( $order );
        return self::send_message( $text );
    }

    /**
     * @param string $text
     * @return bool
     */
    public static function send_message( $text ) {
        return self::send_message_with_credentials( self::get_bot_token(), self::get_chat_id(), $text );
    }

    /**
     * @param string $token
     * @param string $chat_id
     * @param string $text
     * @return bool
     */
    public static function send_message_with_credentials( $token, $chat_id, $text ) {
        $token   = trim( (string) $token );
        $chat_id = trim( (string) $chat_id );

        if ( $token === '' || $chat_id === '' ) {
            return false;
        }

        $url = 'https://api.telegram.org/bot' . $token . '/sendMessage';

        $response = wp_remote_post(
            $url,
            array(
                'timeout' => 15,
                'body'    => array(
                    'chat_id'    => $chat_id,
                    'text'       => $text,
                    'parse_mode' => 'HTML',
                ),
            )
        );

        if ( is_wp_error( $response ) ) {
            return false;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( $code < 200 || $code >= 300 ) {
            return false;
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        return ! empty( $body['ok'] );
    }

    /**
     * Chuẩn hóa giá hiển thị Telegram (bỏ HTML, &nbsp;, thẻ).
     *
     * @param float|string $amount
     * @return string
     */
    public static function format_money( $amount ) {
        $html = wc_price( $amount );
        $text = wp_strip_all_tags( $html );
        $text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $text = str_replace( array( "\xc2\xa0", '&nbsp;', '&#160;' ), ' ', $text );
        return trim( preg_replace( '/\s+/u', ' ', $text ) );
    }

    /**
     * @param WC_Order $order
     * @return string
     */
    private static function build_order_message( $order ) {
        $order_id = $order->get_id();
        $status   = wc_get_order_status_name( $order->get_status() );
        $payment  = $order->get_payment_method_title();
        $name     = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
        $phone    = $order->get_billing_phone();
        $email    = $order->get_billing_email();

        $delivery = $order->get_meta( '_cc_delivery_type' );
        if ( 'nhan_cua_hang' === $delivery ) {
            $delivery_label = __( 'Nhận tại cửa hàng', 'custom-checkout' );
        } elseif ( $delivery ) {
            $delivery_label = __( 'Giao hàng', 'custom-checkout' );
        } else {
            $delivery_label = '—';
        }

        $vat_invoice = ( 'yes' === $order->get_meta( '_cc_vat_enabled' ) );
        $vat_amount  = (float) $order->get_meta( '_cc_vat_calc_amount' );

        $admin_link = admin_url( 'post.php?post=' . $order_id . '&action=edit' );

        $lines = array(
            '🛒 <b>Đơn hàng mới #' . esc_html( (string) $order_id ) . '</b>',
            '',
            '<b>Khách:</b> ' . esc_html( $name ?: '—' ),
            '<b>SĐT:</b> ' . esc_html( $phone ?: '—' ),
        );

        if ( $email ) {
            $lines[] = '<b>Email:</b> <a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>';
        } else {
            $lines[] = '<b>Email:</b> —';
        }

        $lines[] = '<b>Hình thức:</b> ' . esc_html( $delivery_label );
        $lines[] = '';
        $lines[] = '<b>Sản phẩm:</b>';

        $item_count = 0;
        foreach ( $order->get_items() as $item ) {
            if ( $item_count >= 15 ) {
                $lines[] = '…';
                break;
            }
            $lines[]        = self::format_order_item_line( $item );
            $item_count++;
        }

        $lines[] = '';
        $lines[] = '<b>Chi tiết thanh toán:</b>';

        $subtotal = (float) $order->get_subtotal();
        $lines[]  = '• ' . esc_html__( 'Tạm tính', 'custom-checkout' ) . ': ' . esc_html( self::format_money( $subtotal ) );

        $shipping_total = (float) $order->get_shipping_total();
        if ( $shipping_total <= 0 ) {
            $lines[] = '• ' . esc_html__( 'Phí vận chuyển', 'custom-checkout' ) . ': ' . esc_html__( 'Miễn phí', 'custom-checkout' );
        } else {
            $lines[] = '• ' . esc_html__( 'Phí vận chuyển', 'custom-checkout' ) . ': ' . esc_html( self::format_money( $shipping_total ) );
        }

        $discount = (float) $order->get_discount_total();
        if ( $discount > 0 ) {
            $lines[] = '• ' . esc_html__( 'Giảm giá', 'custom-checkout' ) . ': −' . esc_html( self::format_money( $discount ) );
        }

        if ( $vat_amount > 0 ) {
            $lines[] = '• ' . esc_html__( 'VAT', 'custom-checkout' ) . ': ' . esc_html( self::format_money( $vat_amount ) );
        }

        $lines[] = '<b>' . esc_html__( 'Tổng cộng', 'custom-checkout' ) . ':</b> ' . esc_html( self::format_money( $order->get_total() ) );
        $lines[] = '<b>Thanh toán:</b> ' . esc_html( $payment ?: '—' );
        $lines[] = '<b>Trạng thái:</b> ' . esc_html( $status );

        if ( $vat_invoice ) {
            $lines = array_merge( $lines, self::format_vat_invoice_lines( $order ) );
        }

        $address_lines = self::format_delivery_address_lines( $order, $delivery );
        if ( $address_lines ) {
            $lines[] = '';
            $lines[] = '<b>' . esc_html__( 'Địa chỉ giao / nhận', 'custom-checkout' ) . ':</b>';
            $lines   = array_merge( $lines, $address_lines );
        }

        $lines[] = '';
        $lines[] = '<a href="' . esc_url( $admin_link ) . '">' . esc_html__( 'Xem trong WooCommerce', 'custom-checkout' ) . '</a>';

        return implode( "\n", $lines );
    }

    /**
     * @param WC_Order_Item_Product $item
     * @return string
     */
    private static function format_order_item_line( $item ) {
        $qty   = max( 1, (int) $item->get_quantity() );
        $name  = $item->get_name();
        $total = (float) $item->get_total() + (float) $item->get_total_tax();
        $unit  = $total / $qty;

        $product_id = $item->get_variation_id() ? $item->get_variation_id() : $item->get_product_id();
        $url        = $product_id ? get_permalink( $product_id ) : '';

        if ( $qty > 1 ) {
            $price_part = esc_html( self::format_money( $unit ) ) . ' × ' . $qty . ' = ' . esc_html( self::format_money( $total ) );
        } else {
            $price_part = esc_html( self::format_money( $total ) );
        }

        if ( $url ) {
            return '• <a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a> — ' . $price_part;
        }

        return '• ' . esc_html( $name ) . ' — ' . $price_part;
    }

    /**
     * @param WC_Order $order
     * @return string[]
     */
    public static function format_vat_invoice_lines( $order ) {
        $company = $order->get_meta( '_cc_vat_company' );
        $tax_id  = $order->get_meta( '_cc_vat_tax_id' );
        $address = $order->get_meta( '_cc_vat_address' );
        $email   = $order->get_meta( '_cc_vat_email' );

        return array(
            '',
            '<b>' . esc_html__( 'Hóa đơn VAT', 'custom-checkout' ) . ':</b>',
            '• ' . esc_html__( 'Công ty', 'custom-checkout' ) . ': ' . esc_html( $company ?: '—' ),
            '• ' . esc_html__( 'MST', 'custom-checkout' ) . ': ' . esc_html( $tax_id ?: '—' ),
            '• ' . esc_html__( 'Địa chỉ công ty', 'custom-checkout' ) . ': ' . esc_html( $address ?: '—' ),
            '• ' . esc_html__( 'Email công ty', 'custom-checkout' ) . ': ' . esc_html( $email ?: '—' ),
        );
    }

    /**
     * @param WC_Order $order
     * @param string   $delivery
     * @return string[]
     */
    public static function format_delivery_address_lines( $order, $delivery = '' ) {
        if ( '' === $delivery ) {
            $delivery = $order->get_meta( '_cc_delivery_type' );
        }
        if ( 'nhan_cua_hang' === $delivery ) {
            $store = get_option( 'cc_store_address', '' );
            if ( $store ) {
                return array( '• ' . esc_html( $store ) );
            }
        }

        $first = trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() );
        if ( '' === $first ) {
            $first = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
        }
        $first = self::strip_address_label_prefix( $first, 'Họ và tên:' );

        $addr1 = $order->get_shipping_address_1() ?: $order->get_billing_address_1();
        $city  = $order->get_shipping_city() ?: $order->get_billing_city();
        $state = $order->get_shipping_state() ?: $order->get_billing_state();
        $phone = $order->get_billing_phone();
        $email = $order->get_billing_email();

        $addr1 = self::strip_address_label_prefix( $addr1, 'Địa chỉ:' );

        $parts = array_filter(
            array(
                $addr1,
                self::get_ward_name( $city ),
                self::get_city_name( $state ),
            )
        );
        $full_address = implode( ', ', $parts );

        $out = array();
        if ( $first ) {
            $out[] = '• ' . esc_html__( 'Họ tên', 'custom-checkout' ) . ': ' . esc_html( $first );
        }
        if ( $full_address ) {
            $out[] = '• ' . esc_html__( 'Địa chỉ', 'custom-checkout' ) . ': ' . esc_html( $full_address );
        }
        if ( $phone ) {
            $out[] = '• ' . esc_html__( 'SĐT', 'custom-checkout' ) . ': ' . esc_html( $phone );
        }
        if ( $email ) {
            $out[] = '• ' . esc_html__( 'Email', 'custom-checkout' ) . ': ' . esc_html( $email );
        }

        return $out;
    }

    /**
     * @param string $value
     * @param string $prefix
     * @return string
     */
    private static function strip_address_label_prefix( $value, $prefix ) {
        $value = trim( (string) $value );
        if ( 0 === strpos( $value, $prefix ) ) {
            $value = trim( substr( $value, strlen( $prefix ) ) );
        }
        return $value;
    }

    /**
     * @param string $id Province code.
     * @return string
     */
    private static function get_city_name( $id ) {
        if ( ! $id ) {
            return '';
        }
        require CC_PLUGIN_DIR . 'includes/data/cities/tinh_thanhpho.php';
        return isset( $tinh_thanhpho[ $id ] ) ? $tinh_thanhpho[ $id ] : $id;
    }

    /**
     * @param string $id Ward code.
     * @return string
     */
    private static function get_ward_name( $id ) {
        if ( ! $id ) {
            return '';
        }
        require CC_PLUGIN_DIR . 'includes/data/cities/quan_huyen.php';
        foreach ( $quan_huyen as $province_wards ) {
            if ( is_array( $province_wards ) && isset( $province_wards[ $id ] ) ) {
                return $province_wards[ $id ];
            }
        }
        return $id;
    }

    public function ajax_test_message() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Không có quyền.', 'custom-checkout' ) ) );
        }
        check_ajax_referer( 'cc_admin_nonce', 'nonce' );

        $token_override = isset( $_POST['cc_telegram_bot_token'] ) ? sanitize_text_field( wp_unslash( $_POST['cc_telegram_bot_token'] ) ) : '';
        $chat_override  = isset( $_POST['cc_telegram_chat_id'] ) ? sanitize_text_field( wp_unslash( $_POST['cc_telegram_chat_id'] ) ) : '';

        if ( $token_override !== '' && $chat_override !== '' ) {
            $ok = self::send_message_with_credentials(
                $token_override,
                $chat_override,
                "✅ <b>Custom Checkout</b>\n" . esc_html__( 'Kết nối Telegram thành công.', 'custom-checkout' )
            );
        } else {
            $ok = self::send_message(
                "✅ <b>Custom Checkout</b>\n" . esc_html__( 'Kết nối Telegram thành công.', 'custom-checkout' )
            );
        }

        if ( $ok ) {
            wp_send_json_success();
        }
        wp_send_json_error( array( 'message' => __( 'Gửi thất bại. Kiểm tra Bot Token và Chat ID.', 'custom-checkout' ) ) );
    }
}
