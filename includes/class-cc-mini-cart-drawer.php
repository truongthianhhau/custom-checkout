<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CC_Mini_Cart_Drawer {

    public function __construct() {
        // Enqueue scripts globally
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

        // Render drawer & floating icon shell in footer
        add_action( 'wp_footer', array( $this, 'render_drawer_shell' ) );

        // Hook to WooCommerce fragment to update our drawer content and badge counter
        add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'add_drawer_fragments' ) );

        // Shortcode for custom cart icon placement
        add_shortcode( 'cc_cart_icon', array( $this, 'render_shortcode_icon' ) );
    }

    public function enqueue_scripts() {
        $css_path = CC_PLUGIN_DIR . 'assets/css/mini-cart-drawer.css';
        $js_path  = CC_PLUGIN_DIR . 'assets/js/mini-cart-drawer.js';
        
        $css_ver = file_exists( $css_path ) ? filemtime( $css_path ) : CC_VERSION;
        $js_ver  = file_exists( $js_path ) ? filemtime( $js_path ) : CC_VERSION;
        
        wp_enqueue_style( 'cc-mini-cart-drawer', CC_PLUGIN_URL . 'assets/css/mini-cart-drawer.css', array(), $css_ver );
        wp_enqueue_script( 'cc-mini-cart-drawer', CC_PLUGIN_URL . 'assets/js/mini-cart-drawer.js', array( 'jquery', 'wc-cart-fragments' ), $js_ver, true );
        
        wp_localize_script( 'cc-mini-cart-drawer', 'cc_drawer_params', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'cc-cart-nonce' ),
        ) );
    }

    public static function get_builtin_icons() {
        return array(
            'cart_solid' => '<svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.58-6.49c.08-.14.12-.31.12-.48 0-.55-.45-1-1-1H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z"/></svg>',
            'cart_outline' => '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>',
            'bag_solid' => '<svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor"><path d="M19 6h-2c0-2.76-2.24-5-5-5S7 3.24 7 6H5c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-7-3c1.66 0 3 1.34 3 3H9c0-1.66 1.34-3 3-3zm7 17H5V8h14v12zm-7-8c-1.66 0-3-1.34-3-3H7c0 2.76 2.24 5 5 5s5-2.24 5-5h-2c0 1.66-1.34 3-3 3z"/></svg>',
            'bag_outline' => '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>'
        );
    }

    public function render_drawer_shell() {
        if ( is_checkout() && ! is_wc_endpoint_url( 'order-pay' ) ) {
            // Ideally don't show floating cart on standard checkout to avoid confusion,
            // but we can let CSS handle it or just not render it on the checkout page.
            // return; // Let's allow it so user always has access to the drawer if they navigate.
        }

        // Fetch settings
        $icon_pos = get_option( 'cc_cart_icon_pos', 'right' );
        $icon_side_dist = get_option( 'cc_cart_icon_side_dist', '30' );
        $icon_bottom = get_option( 'cc_cart_icon_bottom', '30' );
        $icon_bg = get_option( 'cc_cart_icon_bg', '#4f46e5' );
        $icon_color = get_option( 'cc_cart_icon_color', '#ffffff' );
        $badge_bg = get_option( 'cc_cart_badge_bg', '#ef4444' );
        $icon_size = get_option( 'cc_cart_icon_size', '60' );
        
        $primary_color = get_option( 'cc_primary_color', '#4f46e5' );
        $button_color  = get_option( 'cc_button_color', '' );
        $active_color  = $button_color ? $button_color : $primary_color;
        
        $icon_type = get_option( 'cc_cart_icon_type', 'cart_solid' );
        $icon_image_id = get_option( 'cc_cart_icon_image', '' );
        $custom_icon_url = $icon_image_id ? wp_get_attachment_url( $icon_image_id ) : '';
        
        $icons = self::get_builtin_icons();
        $builtin_svg = isset($icons[$icon_type]) ? $icons[$icon_type] : $icons['cart_solid'];
        
        $side_css = ($icon_pos === 'left') ? "left: {$icon_side_dist}px; right: auto;" : "right: {$icon_side_dist}px; left: auto;";

        ?>
        <style>
            #cc-floating-cart {
                <?php echo $side_css; ?>
                bottom: <?php echo esc_attr( $icon_bottom ); ?>px;
            }
            #cc-floating-cart .cc-floating-icon {
                background: <?php echo esc_attr( $icon_bg ); ?>;
                color: <?php echo esc_attr( $icon_color ); ?>;
                width: <?php echo esc_attr( $icon_size ); ?>px;
                height: <?php echo esc_attr( $icon_size ); ?>px;
                box-shadow: 0 10px 25px -5px <?php echo esc_attr( $icon_bg ); ?>80;
            }
            #cc-floating-cart .cc-floating-icon svg {
                width: 50%;
                height: 50%;
            }
            #cc-floating-cart .cc-floating-badge {
                background: <?php echo esc_attr( $badge_bg ); ?>;
            }
            .cc-shortcode-badge {
                background: <?php echo esc_attr( $badge_bg ); ?> !important;
            }
            /* 🧩 Branding Buttons & Meter */
            .cc-btn-checkout, 
            .cc-btn-shop,
            .cc-btn-view-cart:hover,
            .cc-cs-add:hover,
            .cc-drawer-qty-btn:hover,
            .cc-floating-icon {
                background: <?php echo esc_attr( $active_color ); ?> !important;
                background-color: <?php echo esc_attr( $active_color ); ?> !important;
                border-color: <?php echo esc_attr( $active_color ); ?> !important;
                color: #fff !important;
            }
            .cc-btn-checkout:hover,
            .cc-btn-shop:hover {
                filter: brightness(1.1);
            }
            .cc-btn-view-cart {
                color: <?php echo esc_attr( $active_color ); ?> !important;
                border-color: <?php echo esc_attr( $active_color ); ?> !important;
            }
            .cc-meter-bar {
                background: linear-gradient(90deg, <?php echo esc_attr( $active_color ); ?> 0%, <?php echo esc_attr( $active_color ); ?>aa 100%) !important;
            }
            .cc-meter-text strong,
            .cc-drawer-total-amount,
            .cc-store-hotline,
            .cc-qr-details strong {
                color: <?php echo esc_attr( $active_color ); ?> !important;
            }
            #cc-floating-cart .cc-floating-icon {
                box-shadow: 0 10px 25px -5px <?php echo esc_attr( $active_color ); ?>80 !important;
            }
        </style>

        <!-- Màn chắn mờ -->
        <div id="cc-drawer-overlay" class="cc-drawer-overlay"></div>

        <!-- Bảng trượt Giỏ Hàng -->
        <div id="cc-cart-drawer" class="cc-cart-drawer">
            <div class="cc-drawer-header">
                <h3>Giỏ hàng của bạn</h3>
                <button class="cc-drawer-close">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M19,6.41L17.59,5,12,10.59,6.41,5,5,6.41,10.59,12,5,17.59,6.41,19,12,13.41,17.59,19,19,17.59,13.41,12Z"/></svg>
                </button>
            </div>
            
            <div class="cc-drawer-content cc-drawer-fragments-container">
                <!-- Fragments will be injected here via AJAX -->
                <?php echo $this->get_drawer_inner_html(); ?>
            </div>
        </div>

        <?php
        $enable_floating = get_option( 'cc_cart_enable_floating_icon', 'yes' );
        if ( $enable_floating === 'yes' ) :
        ?>
        <!-- Icon Giỏ Hàng Nổi -->
        <div id="cc-floating-cart" class="cc-floating-cart cc-drawer-trigger">
            <div class="cc-floating-icon">
                <?php if ( $icon_type === 'custom' && $custom_icon_url ) : ?>
                    <img src="<?php echo esc_url( $custom_icon_url ); ?>" alt="Cart" style="max-width: 60%; max-height: 60%; object-fit: contain;">
                <?php else : ?>
                    <?php echo $builtin_svg; ?>
                <?php endif; ?>
                <span class="cc-floating-badge cc-drawer-badge-fragment"><?php echo WC()->cart->get_cart_contents_count(); ?></span>
            </div>
        </div>
        <?php endif; ?>
        <?php
    }

    public function add_drawer_fragments( $fragments ) {
        $count = WC()->cart->get_cart_contents_count();
        // Update the inner content of the drawer
        $fragments['div.cc-drawer-fragments-container'] = '<div class="cc-drawer-content cc-drawer-fragments-container">' . $this->get_drawer_inner_html() . '</div>';
        
        // Update the floating cart badge count dynamically
        $fragments['span.cc-drawer-badge-fragment'] = '<span class="cc-floating-badge cc-drawer-badge-fragment">' . $count . '</span>';

        // Update shortcode badge count dynamically
        $fragments['span.cc-shortcode-badge-fragment'] = '<span class="cc-shortcode-badge cc-shortcode-badge-fragment">' . $count . '</span>';
        
        return $fragments;
    }

    public function render_shortcode_icon( $atts ) {
        // [cc_cart_icon color="#333" size="24" custom_svg="false"]
        $atts = shortcode_atts( array(
            'color' => 'currentColor',
            'size'  => '24',
            'custom_svg' => 'true'
        ), $atts, 'cc_cart_icon' );

        $count = ( WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
        
        $icon_type = get_option( 'cc_cart_icon_type', 'cart_solid' );
        $icon_image_id = get_option( 'cc_cart_icon_image', '' );
        $custom_icon_url = $icon_image_id ? wp_get_attachment_url( $icon_image_id ) : '';
        
        $icons = self::get_builtin_icons();
        // Replace width=28 to size dynamically
        $raw_svg = isset($icons[$icon_type]) ? $icons[$icon_type] : $icons['cart_solid'];
        $raw_svg = str_replace(array('width="28"', 'height="28"'), array('width="'.esc_attr($atts['size']).'"', 'height="'.esc_attr($atts['size']).'"'), $raw_svg);

        $badge_bg = get_option( 'cc_cart_badge_bg', '#ef4444' );

        ob_start();
        ?>
        <a href="#" class="cc-shortcode-cart cc-drawer-trigger" style="color: <?php echo esc_attr($atts['color']); ?>;">
            <?php if ( $icon_type === 'custom' && $atts['custom_svg'] === 'true' && $custom_icon_url ) : ?>
                <div style="width: <?php echo esc_attr($atts['size']); ?>px; height: <?php echo esc_attr($atts['size']); ?>px; display:flex; align-items:center; justify-content:center;">
                    <img src="<?php echo esc_url( $custom_icon_url ); ?>" alt="Cart" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                </div>
            <?php else: ?>
                <?php echo $raw_svg; ?>
            <?php endif; ?>
            <span class="cc-shortcode-badge cc-shortcode-badge-fragment"><?php echo $count; ?></span>
        </a>
        <?php
        return ob_get_clean();
    }

    private function get_drawer_inner_html() {
        if ( WC()->cart->is_empty() ) {
            return '<div class="cc-drawer-empty">
                        <svg viewBox="0 0 24 24" width="64" height="64" fill="#d1d5db"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.58-6.49c.08-.14.12-.31.12-.48 0-.55-.45-1-1-1H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z"/></svg>
                        <p>Giỏ hàng của bạn đang trống</p>
                        <a href="' . esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ) . '" class="cc-drawer-btn cc-btn-shop">Tiếp tục mua sắm</a>
                    </div>';
        }

        ob_start();
        ?>
        <div class="cc-drawer-items">
            <?php foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) : 
                $_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
                if ( $_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters( 'woocommerce_widget_cart_item_visible', true, $cart_item, $cart_item_key ) ) :
                    $thumbnail = $_product->get_image( array(72, 72) );
                    $product_name = $_product->get_name();
                    $product_price = WC()->cart->get_product_price( $_product );
            ?>
                <div class="cc-drawer-item">
                    <div class="cc-drawer-item-img">
                        <?php echo $thumbnail; ?>
                    </div>
                    <div class="cc-drawer-item-info">
                        <div class="cc-drawer-item-title"><?php echo wp_kses_post( $product_name ); ?></div>
                        <?php echo wc_get_formatted_cart_item_data( $cart_item ); ?>
                        <div class="cc-drawer-item-price"><?php echo $product_price; ?></div>
                        
                        <div class="cc-drawer-item-actions">
                            <div class="cc-drawer-qty" data-key="<?php echo esc_attr( $cart_item_key ); ?>">
                                <button type="button" class="cc-drawer-qty-btn cc-drawer-minus">-</button>
                                <input type="number" class="cc-drawer-qty-val" value="<?php echo esc_attr( $cart_item['quantity'] ); ?>" min="1" step="1" readonly>
                                <button type="button" class="cc-drawer-qty-btn cc-drawer-plus">+</button>
                            </div>
                            <button class="cc-drawer-remove" data-key="<?php echo esc_attr( $cart_item_key ); ?>">Xóa</button>
                        </div>
                    </div>
                </div>
            <?php 
                endif;
            endforeach; 
            ?>
        </div>

        <?php
        // 🛍️ Free Shipping Meter
        $show_meter = get_option('cc_shipping_enable_free_meter', 'yes');
        if ($show_meter === 'yes') {
            $threshold_raw = get_option( 'cc_shipping_free_threshold', 0 );
            $threshold = (float) str_replace('.', '', $threshold_raw);
            if ($threshold > 0) {
                $cart_subtotal = (float) WC()->cart->subtotal;
                $percent  = min(100, ($cart_subtotal / $threshold) * 100);
                $remaining = $threshold - $cart_subtotal;
                ?>
                <div class="cc-free-ship-meter">
                    <div class="cc-meter-text">
                        <?php if ($percent >= 100) : ?>
                            🎉 Chúc mừng! Đơn hàng của bạn đã được <strong>Miễn phí vận chuyển</strong>
                        <?php else : ?>
                            Mua thêm <strong><?php echo wc_price($remaining); ?></strong> để được <strong>Miễn phí ship</strong>
                        <?php endif; ?>
                    </div>
                    <div class="cc-meter-bar-wrap">
                        <div class="cc-meter-bar" style="width: <?php echo $percent; ?>%;"></div>
                    </div>
                </div>
                <?php
            }
        }
        ?>

        <div class="cc-drawer-footer">
            <div class="cc-drawer-totals">
                <span>Tổng cộng:</span>
                <span class="cc-drawer-total-amount"><?php echo WC()->cart->get_cart_subtotal(); ?></span>
            </div>
            <a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="cc-drawer-btn cc-btn-view-cart">Xem giỏ hàng</a>
            <a href="<?php echo esc_url( wc_get_checkout_url() ); ?>" class="cc-drawer-btn cc-btn-checkout">Thanh toán ngay</a>
        </div>

        <?php
        return ob_get_clean();
    }
}
