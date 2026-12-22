<?php
/**
 * Checkout Performance Optimizer
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CC_Performance {

    public function __construct() {
        // 1. Chạy ngầm việc gửi email đơn hàng (Defer Transactional Emails)
        // Việc gửi qua SMTP thường tốn 2-5 giây. Chuyển sang background sẽ giúp nút Đặt hàng chạy nhanh hơn hẳn.
        add_filter( 'woocommerce_defer_transactional_emails', '__return_true' );

        // 2. Tắt wc-cart-fragments ở trang checkout để tránh các request AJAX không cần thiết
        add_action( 'wp_enqueue_scripts', array( $this, 'disable_cart_fragments_on_checkout' ), 999 );
        
        // 3. Tối ưu transients: Không tự động refresh session nếu không có giỏ hàng
        add_action( 'init', array( $this, 'optimize_wc_session' ) );
    }

    public function disable_cart_fragments_on_checkout() {
        if ( function_exists( 'is_checkout' ) && is_checkout() && empty( $_GET['add-to-cart'] ) && ! is_order_received_page() ) {
            wp_dequeue_script( 'wc-cart-fragments' );
        }
    }
    
    public function optimize_wc_session() {
        if ( is_admin() ) {
            return;
        }
        
        // Nếu dùng crawler hoặc quá nhiều request tĩnh có thể gây đầy wp_options, việc này giúp tránh bot tạo wc_session
        if ( isset( $_SERVER['HTTP_USER_AGENT'] ) && preg_match( '/bot|curl|spider|google|bing/i', $_SERVER['HTTP_USER_AGENT'] ) ) {
            remove_action( 'woocommerce_init', 'woocommerce_load_cart_from_session' );
        }
    }
}
