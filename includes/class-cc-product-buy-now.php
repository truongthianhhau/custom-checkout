<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CC_Product_Buy_Now {

    public function __construct() {
        if ( get_option( 'cc_enable_buy_now', 'no' ) !== 'yes' ) {
            return;
        }

        // Display Buy Now button on single product page
        add_action( 'woocommerce_after_add_to_cart_form', array( $this, 'add_buy_now_button' ), 15 );

        // Handle redirect to checkout
        add_filter( 'woocommerce_add_to_cart_redirect', array( $this, 'redirect_to_checkout' ), 99 );
        
        // Enqueue styles/scripts if needed
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ), 20 );
    }

    public function add_buy_now_button() {
        global $product;
        
        if ( ! $product ) return;

        $button_text = __( 'Mua ngay', 'custom-checkout' );
        $primary_color = get_option( 'cc_primary_color', '#4f46e5' );

        echo '<div class="cc-buy-now-wrapper">';
        echo '<button type="button" id="cc-buy-now-btn" class="cc-buy-now-btn button alt" style="background-color: ' . esc_attr( $primary_color ) . ' !important;">' . esc_html( $button_text ) . '</button>';
        echo '</div>';

        // Add JS to submit the form since we are outside of it
        ?>
        <script>
        jQuery(document).ready(function($) {
            $('#cc-buy-now-btn').on('click', function(e) {
                e.preventDefault();
                var $form = $('form.cart');
                if ($form.length) {
                    // Check if hidden input already exists
                    if (!$form.find('input[name="cc_buy_now"]').length) {
                        $form.append('<input type="hidden" name="cc_buy_now" value="1">');
                    }
                    // Trigger the form submit button if possible to handle validation
                    // but standard submit() is more reliable for simple add to cart
                    $form.submit();
                }
            });
        });
        </script>
        <?php
    }

    public function redirect_to_checkout( $url ) {
        if ( isset( $_REQUEST['cc_buy_now'] ) && $_REQUEST['cc_buy_now'] == '1' ) {
            return wc_get_checkout_url();
        }
        return $url;
    }

    public function enqueue_assets() {
        if ( is_product() ) {
            $file_path = CC_PLUGIN_DIR . 'assets/css/checkout-frontend.css';
            $version = file_exists( $file_path ) ? filemtime( $file_path ) : CC_VERSION;
            
            wp_enqueue_style( 'cc-buy-now-style', CC_PLUGIN_URL . 'assets/css/checkout-frontend.css', array(), $version );
        }
    }
}
