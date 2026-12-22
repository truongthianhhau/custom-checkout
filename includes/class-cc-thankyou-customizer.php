<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * CC_Thankyou_Customizer
 * Overhauls the Order Received (Thank You) page UI.
 */
class CC_Thankyou_Customizer {

    public function __construct() {
        if ( get_option( 'cc_enable_custom_thankyou', 'yes' ) !== 'yes' ) {
            return;
        }

        // Enqueue styles
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

        // Add product thumbnails to order details
        add_filter( 'woocommerce_order_item_name', array( $this, 'add_thumbnail_to_order_item' ), 10, 3 );

        // Inject custom hero section at the top
        add_action( 'woocommerce_before_thankyou', array( $this, 'render_success_hero' ), 5 );

        // Add container wrap for styling
        add_action( 'woocommerce_before_thankyou', array( $this, 'start_thankyou_wrap' ), 10 );
        add_action( 'woocommerce_thankyou', array( $this, 'end_thankyou_wrap' ), 100 );
    }

    /**
     * Enqueue custom CSS for the Thank You page
     */
    public function enqueue_scripts() {
        if ( is_wc_endpoint_url( 'order-received' ) ) {
            $file_path = CC_PLUGIN_DIR . 'assets/css/thankyou-custom.css';
            $version = file_exists( $file_path ) ? filemtime( $file_path ) : CC_VERSION;
            
            wp_enqueue_style( 'cc-thankyou-custom', CC_PLUGIN_URL . 'assets/css/thankyou-custom.css', array(), $version );
        }
    }

    /**
     * Prepend product thumbnail to the item name in order details table
     */
    public function add_thumbnail_to_order_item( $item_name, $item, $is_visible ) {
        if ( ! is_wc_endpoint_url( 'order-received' ) && ! is_account_page() ) {
            return $item_name;
        }

        $product = $item->get_product();
        if ( ! $product ) {
            return $item_name;
        }

        $thumbnail = $product->get_image( array( 60, 60 ), array( 'class' => 'cc-order-item-thumb' ) );
        
        return '<div class="cc-order-item-content">' . $thumbnail . '<span class="cc-order-item-name">' . $item_name . '</span></div>';
    }

    /**
     * Render a premium success hero section
     */
    public function render_success_hero( $order_id ) {
        if ( ! $order_id ) return;
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        ?>
        <div class="cc-thankyou-hero">
            <div class="cc-hero-icon">
                <svg viewBox="0 0 24 24" width="48" height="48" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </div>
            <h1>Đặt hàng thành công!</h1>
            <p>Cảm ơn <?php echo esc_html( $order->get_billing_first_name() ); ?>, đơn hàng của bạn đã được tiếp nhận và đang được xử lý.</p>
        </div>
        <?php
    }

    /**
     * Wrap the standard content in a custom container for easier styling
     */
    public function start_thankyou_wrap() {
        echo '<div class="cc-thankyou-wrapper">';
    }

    public function end_thankyou_wrap() {
        echo '</div>';
    }
}
