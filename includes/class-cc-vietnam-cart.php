<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CC_Vietnam_Cart {

    public function __construct() {
        // Enqueue assets
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ), 20 );

        // AJAX handlers
        add_action( 'wp_ajax_cc_update_cart_quantity', array( $this, 'ajax_update_cart_quantity' ) );
        add_action( 'wp_ajax_nopriv_cc_update_cart_quantity', array( $this, 'ajax_update_cart_quantity' ) );

        // Cart Header
        add_action( 'woocommerce_before_cart', array( $this, 'render_cart_header' ), 5 );

        // Remove default totals; re-render inside our totals card
        remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cart_totals', 10 );
        add_action( 'woocommerce_cart_collaterals', array( $this, 'render_totals_card' ), 10 );

        // Item filters - added dynamically to avoid affecting mini-cart
        add_action( 'woocommerce_before_cart_table', array( $this, 'add_item_filters' ) );
        add_action( 'woocommerce_after_cart_table', array( $this, 'remove_item_filters' ) );

        // Template overrides
        add_filter( 'woocommerce_locate_template', array( $this, 'override_cart_template' ), 10, 3 );

        // Add class to body for stronger CSS specificity
        add_filter( 'body_class', array( $this, 'add_cart_body_class' ) );

        // Inject dynamic color CSS variable
        add_action( 'wp_head', array( $this, 'inject_dynamic_colors' ) );
    }

    public function enqueue_scripts() {
        if ( is_cart() ) {
            $css_path = CC_PLUGIN_DIR . 'assets/css/cart-frontend.css';
            $js_path  = CC_PLUGIN_DIR . 'assets/js/cart-frontend.js';
            
            $css_ver = file_exists( $css_path ) ? filemtime( $css_path ) : CC_VERSION;
            $js_ver  = file_exists( $js_path ) ? filemtime( $js_path ) : CC_VERSION;

            wp_enqueue_style( 'cc-cart-style', CC_PLUGIN_URL . 'assets/css/cart-frontend.css', array(), $css_ver );
            wp_enqueue_script( 'cc-cart-script', CC_PLUGIN_URL . 'assets/js/cart-frontend.js', array( 'jquery' ), $js_ver, true );
            wp_localize_script( 'cc-cart-script', 'cc_cart_params', array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'cc-cart-nonce' ),
            ) );
        }
    }

    // ── Template Overrides ───────────────────────────────────────────
    public function override_cart_template( $template, $template_name, $template_path ) {
        if ( 'cart/cart.php' === $template_name ) {
            $plugin_template = CC_PLUGIN_DIR . 'templates/cart/cart.php';
            if ( file_exists( $plugin_template ) ) {
                return $plugin_template;
            }
        }
        return $template;
    }

    public function inject_dynamic_colors() {
        $primary_color = get_option( 'cc_primary_color', '#4f46e5' );
        ?>
        <style id="cc-dynamic-colors">
            :root {
                --cc-primary-color: <?php echo esc_attr( $primary_color ); ?>;
                --cc-primary-hover: <?php echo esc_attr( $this->adjust_brightness($primary_color, -10) ); ?>;
                --cc-primary-alpha: <?php echo esc_attr( $primary_color ); ?>1a; /* 10% opacity for backgrounds */
            }
        </style>
        <?php
    }

    private function adjust_brightness($hex, $steps) {
        $steps = max(-255, min(255, $steps));
        $hex = str_replace('#', '', $hex);
        if (strlen($hex) == 3) {
            $hex = str_repeat(substr($hex, 0, 1), 2) . str_repeat(substr($hex, 1, 1), 2) . str_repeat(substr($hex, 2, 1), 2);
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $r = max(0, min(255, $r + $steps));
        $g = max(0, min(255, $g + $steps));
        $b = max(0, min(255, $b + $steps));
        return '#' . str_pad(dechex($r), 2, '0', STR_PAD_LEFT) . str_pad(dechex($g), 2, '0', STR_PAD_LEFT) . str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
    }

    // ── Layout Wrappers ──────────────────────────────────────────────
    public function render_cart_header() {
        $shop_url = esc_url( wc_get_page_permalink( 'shop' ) );
        echo '<div class="cc-cart-header">';
        echo '<h1 class="cc-cart-title">Giỏ hàng</h1>';
        echo '<a href="' . $shop_url . '" class="cc-cart-btn-buy-more">+ Mua thêm</a>';
        echo '</div>';
    }

    public function add_cart_body_class( $classes ) {
        if ( is_cart() ) {
            $classes[] = 'cc-custom-cart';
        }
        return $classes;
    }


    // Right-column: totals card
    public function render_totals_card() {
        echo '<div class="cc-cart-sidebar-card cc-totals-card">';
        woocommerce_cart_totals();
        echo '</div>';
    }

    // ── Item Filters ─────────────────────────────────────────────────
    public function add_item_filters() {
        add_filter( 'woocommerce_cart_item_name',        array( $this, 'modify_cart_item_name' ), 99, 3 );
        add_filter( 'woocommerce_cart_item_price',       array( $this, 'modify_cart_item_price' ), 99, 3 );
        add_filter( 'woocommerce_cart_item_quantity',    array( $this, 'modify_cart_item_quantity' ), 99, 3 );
        add_filter( 'woocommerce_cart_item_remove_link', array( $this, 'modify_cart_item_remove_link' ), 99, 2 );
    }

    public function remove_item_filters() {
        remove_filter( 'woocommerce_cart_item_name',        array( $this, 'modify_cart_item_name' ), 99 );
        remove_filter( 'woocommerce_cart_item_price',       array( $this, 'modify_cart_item_price' ), 99 );
        remove_filter( 'woocommerce_cart_item_quantity',    array( $this, 'modify_cart_item_quantity' ), 99 );
        remove_filter( 'woocommerce_cart_item_remove_link', array( $this, 'modify_cart_item_remove_link' ), 99 );
    }

    public function modify_cart_item_name( $name, $cart_item, $cart_item_key ) {
        if ( ! is_cart() ) return $name;
        $_product  = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
        $thumbnail = $_product->get_image( array( 72, 72 ) );
        return '<div class="cc-cart-item-info-wrap">'
             .   '<div class="cc-cart-item-thumb">' . $thumbnail . '</div>'
             .   '<div class="cc-cart-item-details"><span class="cc-cart-item-name">' . $name . '</span></div>'
             . '</div>';
    }

    public function modify_cart_item_price( $price, $cart_item, $cart_item_key ) {
        if ( ! is_cart() ) return $price;
        return '<div class="cc-cart-item-unit-price">' . $price . '</div>';
    }

    public function modify_cart_item_quantity( $product_quantity, $cart_item_key, $cart_item ) {
        if ( ! is_cart() ) return $product_quantity;
        $val = (int) $cart_item['quantity'];
        return '<div class="cc-cart-qty-picker" data-key="' . esc_attr( $cart_item_key ) . '">'
             .   '<button type="button" class="cc-qty-btn cc-qty-minus">&#8722;</button>'
             .   '<input type="number" name="cart[' . esc_attr( $cart_item_key ) . '][qty]" class="cc-qty-input qty" value="' . esc_attr( $val ) . '" min="0" step="1">'
             .   '<button type="button" class="cc-qty-btn cc-qty-plus">+</button>'
             . '</div>';
    }

    public function modify_cart_item_remove_link( $link, $cart_item_key ) {
        if ( ! is_cart() ) return $link;
        $trash = '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M6,19c0,1.1.9,2,2,2h8c1.1,0,2-.9,2-2V7H6V19zM19,4h-3.5l-1-1h-5l-1,1H5v2h14V4z"/></svg>';
        return str_replace( '&times;', $trash, $link );
    }

    // ── AJAX ─────────────────────────────────────────────────────────
    public function ajax_update_cart_quantity() {
        check_ajax_referer( 'cc-cart-nonce', 'nonce' );
        $cart_item_key = sanitize_text_field( $_POST['cart_item_key'] );
        $quantity      = floatval( $_POST['quantity'] );
        if ( $cart_item_key && $quantity >= 0 ) {
            WC()->cart->set_quantity( $cart_item_key, $quantity );
            WC()->cart->calculate_totals();
            wp_send_json_success( array(
                'cart_count' => WC()->cart->get_cart_contents_count(),
                'cart_total' => WC()->cart->get_total(),
            ) );
        }
        wp_send_json_error();
    }
}
