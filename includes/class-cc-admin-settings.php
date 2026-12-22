<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CC_Admin_Settings {

    private $settings_key = 'cc_hidden_fields';

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_plugin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
    }

    public function enqueue_admin_scripts( $hook ) {
        if ( 'woocommerce_page_custom-checkout-settings' !== $hook ) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_style( 'cc-admin-settings', CC_PLUGIN_URL . 'assets/css/admin-settings.css', array(), filemtime(CC_PLUGIN_DIR . 'assets/css/admin-settings.css') );
        wp_enqueue_script( 'cc-admin-settings', CC_PLUGIN_URL . 'assets/js/admin-settings.js', array( 'jquery', 'jquery-ui-sortable' ), filemtime(CC_PLUGIN_DIR . 'assets/js/admin-settings.js'), true );

        // Localize for JS
        wp_localize_script( 'cc-admin-settings', 'ccAdminParams', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'cc_admin_nonce' ),
            'i18n'     => array(
                'confirm_delete' => __( 'Bạn có chắc chắn muốn xóa mục này?', 'custom-checkout' ),
                'select_image'   => __( 'Chọn ảnh', 'custom-checkout' ),
                'use_image'      => __( 'Sử dụng ảnh này', 'custom-checkout' ),
            )
        ) );
    }

    public function add_plugin_menu() {
        add_submenu_page(
            'woocommerce',
            'Custom Checkout Settings',
            'Custom Checkout',
            'manage_woocommerce',
            'custom-checkout-settings',
            array( $this, 'render_settings_page' )
        );
    }

    public function register_settings() {
        // General Group
        register_setting( 'cc_settings_group', $this->settings_key );
        register_setting( 'cc_settings_group', 'cc_optional_email' );
        register_setting( 'cc_settings_group', 'cc_primary_color' );
        register_setting( 'cc_settings_group', 'cc_button_color' );
        register_setting( 'cc_settings_group', 'cc_enable_buy_now' );
        register_setting( 'cc_settings_group', 'cc_vat_calc_enable' );
        register_setting( 'cc_settings_group', 'cc_vat_calc_rate' );
        register_setting( 'cc_settings_group', 'cc_vat_calc_base' );
        register_setting( 'cc_settings_group', 'cc_vat_calc_only_invoice' );
        // Reviews Group
        register_setting( 'cc_reviews_settings_group', 'cc_reviews_enable' );
        register_setting( 'cc_reviews_settings_group', 'cc_reviews_show_discussion' );
        register_setting( 'cc_reviews_settings_group', 'cc_reviews_min_length' );
        register_setting( 'cc_reviews_settings_group', 'cc_reviews_disable_upload' );
        register_setting( 'cc_reviews_settings_group', 'cc_reviews_max_images' );
        register_setting( 'cc_reviews_settings_group', 'cc_reviews_img_size' );
        register_setting( 'cc_reviews_settings_group', 'cc_reviews_verified_label' );
        register_setting( 'cc_reviews_settings_group', 'cc_reviews_hook' );
        register_setting( 'cc_reviews_settings_group', 'cc_reviews_hook_priority' );
        register_setting( 'cc_reviews_settings_group', 'cc_reviews_layout' );
        register_setting( 'cc_reviews_settings_group', 'cc_reviews_cols' );
        register_setting( 'cc_reviews_settings_group', 'cc_discussion_layout' );
        register_setting( 'cc_reviews_settings_group', 'cc_discussion_cols' );
        register_setting( 'cc_reviews_settings_group', 'cc_reviews_layout_switcher' );
        
        // Store Group
        register_setting( 'cc_store_settings_group', 'cc_store_list' );
        
        // Shipping Group
        register_setting( 'cc_shipping_settings_group', 'cc_shipping_zones' );
        register_setting( 'cc_shipping_settings_group', 'cc_shipping_default_fee' );
        register_setting( 'cc_shipping_settings_group', 'cc_shipping_free_threshold' );
        register_setting( 'cc_shipping_settings_group', 'cc_shipping_enable_free_meter' );

        // Layout Group
        register_setting( 'cc_layout_settings_group', 'cc_checkout_layout' );
        register_setting( 'cc_layout_settings_group', 'cc_enable_custom_thankyou' );
        register_setting( 'cc_layout_settings_group', 'cc_col_left_width' );
        register_setting( 'cc_layout_settings_group', 'cc_col_right_width' );
        register_setting( 'cc_layout_settings_group', 'cc_checkout_product_img_size' );
        register_setting( 'cc_layout_settings_group', 'cc_checkout_product_font_size' );
        
        // Payment Group
        register_setting( 'cc_payment_settings_group', 'cc_bacs_qr_code' );
        register_setting( 'cc_payment_settings_group', 'cc_bacs_description' );
        register_setting( 'cc_payment_settings_group', 'cc_bacs_bank_id' );
        register_setting( 'cc_payment_settings_group', 'cc_bacs_account_number' );
        register_setting( 'cc_payment_settings_group', 'cc_bacs_account_name' );
        register_setting( 'cc_payment_settings_group', 'cc_force_bacs_enable' );
        register_setting( 'cc_payment_settings_group', 'cc_force_bacs_threshold' );

        // Cart Group
        register_setting( 'cc_cart_settings_group', 'cc_cart_enable_floating_icon' );
        register_setting( 'cc_cart_settings_group', 'cc_cart_icon_type' );
        register_setting( 'cc_cart_settings_group', 'cc_cart_icon_pos' );
        register_setting( 'cc_cart_settings_group', 'cc_cart_icon_side_dist' );
        register_setting( 'cc_cart_settings_group', 'cc_cart_icon_bottom' );
        register_setting( 'cc_cart_settings_group', 'cc_cart_icon_bg' );
        register_setting( 'cc_cart_settings_group', 'cc_cart_icon_color' );
        register_setting( 'cc_cart_settings_group', 'cc_cart_badge_bg' );
        register_setting( 'cc_cart_settings_group', 'cc_cart_icon_image' );
        register_setting( 'cc_cart_settings_group', 'cc_cart_icon_size' );

        // Email Group
        register_setting( 'cc_email_settings_group', 'cc_email_base_color' );
        register_setting( 'cc_email_settings_group', 'cc_email_bg_color' );
        register_setting( 'cc_email_settings_group', 'cc_email_text_color' );
        register_setting( 'cc_email_settings_group', 'cc_email_logo' );
        register_setting( 'cc_email_settings_group', 'cc_email_footer_text' );
        register_setting( 'cc_email_settings_group', 'cc_email_custom_css' );
        register_setting( 'cc_email_settings_group', 'cc_email_social_fb' );
        register_setting( 'cc_email_settings_group', 'cc_email_social_zl' );
        register_setting( 'cc_email_settings_group', 'cc_email_social_yt' );

        // Account & Notifications Group (Migrated)
        register_setting( 'cc_account_settings_group', 'antigravity_enable_phone_auth' );
        register_setting( 'cc_account_settings_group', 'antigravity_enable_points' );
        register_setting( 'cc_account_settings_group', 'antigravity_point_rate' );
        register_setting( 'cc_account_settings_group', 'antigravity_point_redeem_value' );
        register_setting( 'cc_account_settings_group', 'antigravity_custom_price_text' );

        // Integrations: Telegram
        register_setting( 'cc_integrations_settings_group', 'cc_telegram_enable' );
        register_setting( 'cc_integrations_settings_group', 'cc_telegram_bot_token' );
        register_setting( 'cc_integrations_settings_group', 'cc_telegram_chat_id' );
    }

    private function get_all_provinces() {
        require CC_PLUGIN_DIR . 'includes/data/cities/tinh_thanhpho.php';
        return $tinh_thanhpho;
    }

    private function get_store_list() {
        $store_list_raw = get_option( 'cc_store_list', array() );
        $store_list = array();

        if ( is_array( $store_list_raw ) ) {
            $store_list = $store_list_raw;
        } elseif ( is_string( $store_list_raw ) && ! empty( $store_list_raw ) ) {
            $lines = explode( "\n", $store_list_raw );
            foreach ( $lines as $line ) {
                $parts = explode( '|', $line );
                if ( count( $parts ) >= 2 ) {
                    $store_list[] = array(
                        'name'    => trim( $parts[0] ),
                        'address' => trim( $parts[1] ),
                        'hotline' => isset( $parts[2] ) ? trim( $parts[2] ) : ''
                    );
                }
            }
        }

        if ( empty( $store_list ) ) {
            $old = get_option( 'cc_store_address', '' );
            if ( ! empty( $old ) ) {
                $store_list[] = array( 'name' => 'Showroom', 'address' => $old, 'hotline' => '' );
            }
        }

        if ( empty( $store_list ) ) {
            $store_list[] = array( 'name' => '', 'address' => '', 'hotline' => '' );
        }

        return $store_list;
    }

    public function render_settings_page() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) return;

        $active_tab     = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'general';
        $hidden_fields  = get_option( $this->settings_key, array() );
        if ( ! is_array( $hidden_fields ) ) $hidden_fields = array();
        $optional_email  = get_option( 'cc_optional_email', 'no' );
        $enable_buy_now  = get_option( 'cc_enable_buy_now', 'no' );
        $vat_calc_enable = get_option( 'cc_vat_calc_enable', 'no' );
        $vat_calc_rate   = get_option( 'cc_vat_calc_rate', '10' );
        $vat_calc_base   = get_option( 'cc_vat_calc_base', 'subtotal' );
        $vat_calc_only_invoice = get_option( 'cc_vat_calc_only_invoice', 'no' );
        $primary_color   = get_option( 'cc_primary_color', '#22c55e' );
        $button_color    = get_option( 'cc_button_color', '' );
        $store_list      = $this->get_store_list();
        $all_provinces   = $this->get_all_provinces();

        $available_fields = array(
            'billing_company'   => 'Công ty (Company)',
            'billing_address_2' => 'Địa chỉ 2 (Address Line 2)',
            'billing_postcode'  => 'Mã bưu điện (Postcode)',
            'billing_state'     => 'Bang/Huyện (State/County)',
            'billing_phone'     => 'Số điện thoại (Phone)',
            'billing_email'     => 'Địa chỉ Email',
            'order_comments'    => 'Ghi chú đơn hàng (Order Notes)',
        );

        $color_presets = array(
            array( 'name' => 'Emerald Bloom', 'color' => '#22c55e' ),
            array( 'name' => 'Ocean Blue', 'color' => '#0ea5e9' ),
            array( 'name' => 'Deep Emerald', 'color' => '#059669' ),
            array( 'name' => 'Sunset Gold', 'color' => '#f59e0b' ),
            array( 'name' => 'Modern Dark', 'color' => '#1e293b' ),
            array( 'name' => 'Rose Red', 'color' => '#e11d48' ),
        );
        ?>
        <div class="cc-admin-dashboard" style="--cc-primary: <?php echo esc_attr($primary_color); ?>;">
            <!-- Sidebar Navigation -->
            <div class="cc-admin-sidebar">
                <div class="cc-admin-logo">
                    <span class="cc-logo-icon">🚀</span>
                    <h1>Custom Checkout</h1>
                    <span class="cc-version">v<?php echo CC_VERSION; ?></span>
                </div>
                <div class="cc-admin-nav">
                    <a href="?page=custom-checkout-settings&tab=general" class="cc-admin-nav-item <?php echo $active_tab === 'general' ? 'cc-active' : ''; ?>">
                        <span class="cc-nav-icon">⚙️</span>
                        <span class="cc-nav-text">Cài đặt chung</span>
                    </a>
                    <a href="?page=custom-checkout-settings&tab=stores" class="cc-admin-nav-item <?php echo $active_tab === 'stores' ? 'cc-active' : ''; ?>">
                        <span class="cc-nav-icon">🏪</span>
                        <span class="cc-nav-text">Cửa hàng (Pickup)</span>
                    </a>
                    <a href="?page=custom-checkout-settings&tab=shipping" class="cc-admin-nav-item <?php echo $active_tab === 'shipping' ? 'cc-active' : ''; ?>">
                        <span class="cc-nav-icon">🚚</span>
                        <span class="cc-nav-text">Phí vận chuyển</span>
                    </a>
                    <a href="?page=custom-checkout-settings&tab=payment" class="cc-admin-nav-item <?php echo $active_tab === 'payment' ? 'cc-active' : ''; ?>">
                        <span class="cc-nav-icon">💳</span>
                        <span>Thanh toán</span>
                    </a>
                    <a href="?page=custom-checkout-settings&tab=layout" class="cc-admin-nav-item <?php echo $active_tab === 'layout' ? 'cc-active' : ''; ?>">
                        <span class="cc-nav-icon">🏗️</span>
                        <span>Bố cục (Layout)</span>
                    </a>
                    <a href="?page=custom-checkout-settings&tab=cart" class="cc-admin-nav-item <?php echo $active_tab === 'cart' ? 'cc-active' : ''; ?>">
                        <span class="cc-nav-icon">🛒</span>
                        <span class="cc-nav-text">Giỏ hàng nổi</span>
                    </a>
                    <a href="?page=custom-checkout-settings&tab=email" class="cc-admin-nav-item <?php echo $active_tab === 'email' ? 'cc-active' : ''; ?>">
                        <span class="cc-nav-icon">📧</span>
                        <span class="cc-nav-text">Email Layout</span>
                    </a>
                    <a href="?page=custom-checkout-settings&tab=reviews" class="cc-admin-nav-item <?php echo $active_tab === 'reviews' ? 'cc-active' : ''; ?>">
                        <span class="cc-nav-icon">⭐</span>
                        <span class="cc-nav-text">Đánh giá SP</span>
                    </a>
                    <a href="?page=custom-checkout-settings&tab=account" class="cc-admin-nav-item <?php echo $active_tab === 'account' ? 'cc-active' : ''; ?>">
                        <span class="cc-nav-icon">👤</span>
                        <span class="cc-nav-text">Tài khoản</span>
                    </a>
                    <a href="?page=custom-checkout-settings&tab=notifications" class="cc-admin-nav-item <?php echo $active_tab === 'notifications' ? 'cc-active' : ''; ?>">
                        <span class="cc-nav-icon">🔔</span>
                        <span class="cc-nav-text">Thông báo</span>
                    </a>
                    <a href="?page=custom-checkout-settings&tab=integrations" class="cc-admin-nav-item <?php echo $active_tab === 'integrations' ? 'cc-active' : ''; ?>">
                        <span class="cc-nav-icon">🔗</span>
                        <span class="cc-nav-text">Tích hợp</span>
                    </a>
                </div>
                <div class="cc-sidebar-footer">
                    <p>Thiết kế bởi Hoàng Bin</p>
                </div>
            </div>

            <!-- Content Area -->
            <div class="cc-admin-content">
                
                <!-- Tab: General -->
                <div id="cc-tab-general" class="cc-tab-content <?php echo $active_tab === 'general' ? 'cc-active' : ''; ?>">
                    <div class="cc-section-header">
                        <h2>⚙️ Cài đặt chung</h2>
                        <p>Tùy chỉnh giao diện và các trường thông tin trên trang thanh toán.</p>
                    </div>

                    <form method="post" action="options.php">
                        <?php settings_fields( 'cc_settings_group' ); ?>
                        
                        <div class="cc-card">
                            <div class="cc-card-header">
                                <h3>🎨 Giao diện & Màu sắc</h3>
                            </div>
                            <div class="cc-card-body">
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Bộ màu mẫu</strong>
                                        <span>Chọn nhanh tông màu chuyên nghiệp</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <div class="cc-presets-grid">
                                            <?php foreach ( $color_presets as $preset ) : ?>
                                                <div class="cc-preset-item" data-color="<?php echo esc_attr($preset['color']); ?>" title="<?php echo esc_attr($preset['name']); ?>">
                                                    <div class="cc-preset-color" style="background:<?php echo esc_attr($preset['color']); ?>;"></div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Màu chủ đạo</strong>
                                        <span>Mã màu HEX cho nút bấm và icon</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <div class="cc-color-picker-wrapper">
                                            <div class="cc-color-swatch-btn">
                                                <div class="cc-color-swatch" style="background: <?php echo esc_attr($primary_color); ?>;"></div>
                                                <span>Chọn màu</span>
                                                <input type="color" class="cc-color-input-hidden" value="<?php echo esc_attr($primary_color); ?>">
                                            </div>
                                            <input type="text" name="cc_primary_color" id="cc_primary_color" value="<?php echo esc_attr($primary_color); ?>" class="cc-input cc-color-hex-input" style="width: 100px;">
                                            <button type="button" class="cc-button cc-button-secondary cc-color-reset" data-default="#22c55e">Xóa</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Màu sắc Nút bấm</strong>
                                        <span>Dùng cho nút Mua ngay, Thanh toán... (Để trống để lấy theo màu chủ đạo)</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <div class="cc-color-picker-wrapper">
                                            <div class="cc-color-swatch-btn">
                                                <div class="cc-color-swatch" style="background: <?php echo esc_attr($button_color ? $button_color : $primary_color); ?>;"></div>
                                                <span>Chọn màu</span>
                                                <input type="color" class="cc-color-input-hidden" value="<?php echo esc_attr($button_color ? $button_color : $primary_color); ?>">
                                            </div>
                                            <input type="text" name="cc_button_color" id="cc_button_color" value="<?php echo esc_attr($button_color); ?>" class="cc-input cc-color-hex-input" style="width: 100px;" placeholder="<?php echo esc_attr($primary_color); ?>">
                                            <button type="button" class="cc-button cc-button-secondary cc-color-reset" data-default="">Xóa</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="cc-card">
                            <div class="cc-card-header">
                                <h3>📋 Cấu hình Checkout</h3>
                            </div>
                            <div class="cc-card-body">
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Ẩn các trường không dùng</strong>
                                        <span>Giảm tải cho khách hàng</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <div class="cc-checkbox-grid">
                                            <?php foreach ( $available_fields as $key => $label ) : ?>
                                                <div class="cc-checkbox-item">
                                                    <label class="cc-toggle">
                                                        <input type="checkbox" name="<?php echo esc_attr( $this->settings_key ); ?>[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, (array) $hidden_fields ), true ); ?>>
                                                        <span class="cc-toggle-slider"></span>
                                                    </label>
                                                    <span class="cc-toggle-label"><?php echo esc_html($label); ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Email không bắt buộc</strong>
                                        <span>Cho phép đặt hàng không cần nhập email</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <label class="cc-toggle">
                                            <input type="checkbox" name="cc_optional_email" value="yes" <?php checked( $optional_email, 'yes' ); ?>>
                                            <span class="cc-toggle-slider"></span>
                                        </label>
                                    </div>
                                </div>

                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Bật nút Mua ngay</strong>
                                        <span>Thêm nút mua nhanh trên trang sản phẩm</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <label class="cc-toggle">
                                            <input type="checkbox" name="cc_enable_buy_now" value="yes" <?php checked( $enable_buy_now, 'yes' ); ?>>
                                            <span class="cc-toggle-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="cc-card">
                            <div class="cc-card-header">
                                <h3>🧾 Tính thuế VAT</h3>
                            </div>
                            <div class="cc-card-body">
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Bật tính VAT</strong>
                                        <span>Thêm dòng &quot;Thuế VAT&quot; vào tổng đơn tại checkout</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <label class="cc-toggle">
                                            <input type="checkbox" name="cc_vat_calc_enable" value="yes" <?php checked( $vat_calc_enable, 'yes' ); ?>>
                                            <span class="cc-toggle-slider"></span>
                                        </label>
                                    </div>
                                </div>
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Tỷ lệ VAT (%)</strong>
                                        <span>Ví dụ: 8 hoặc 10</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <input type="number" name="cc_vat_calc_rate" value="<?php echo esc_attr( $vat_calc_rate ); ?>" class="cc-input" min="0" max="100" step="0.1" style="width: 120px;">
                                    </div>
                                </div>
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Cơ sở tính</strong>
                                    </div>
                                    <div class="cc-settings-control">
                                        <select name="cc_vat_calc_base" class="cc-input" style="max-width: 320px;">
                                            <option value="subtotal" <?php selected( $vat_calc_base, 'subtotal' ); ?>><?php esc_html_e( 'Tạm tính sản phẩm', 'custom-checkout' ); ?></option>
                                            <option value="subtotal_shipping" <?php selected( $vat_calc_base, 'subtotal_shipping' ); ?>><?php esc_html_e( 'Tạm tính + phí vận chuyển', 'custom-checkout' ); ?></option>
                                        </select>
                                    </div>
                                </div>
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Chỉ khi xuất hóa đơn VAT</strong>
                                        <span>Chỉ cộng thuế khi khách bật &quot;Tôi muốn xuất hóa đơn VAT&quot; trên checkout</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <label class="cc-toggle">
                                            <input type="checkbox" name="cc_vat_calc_only_invoice" value="yes" <?php checked( $vat_calc_only_invoice, 'yes' ); ?>>
                                            <span class="cc-toggle-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="cc-submit-zone">
                            <button type="submit" class="cc-button cc-button-primary">Lưu thay đổi</button>
                        </div>
                    </form>
                </div>

                <!-- Tab: Stores (Pickup) -->
                <div id="cc-tab-stores" class="cc-tab-content <?php echo $active_tab === 'stores' ? 'cc-active' : ''; ?>">
                    <div class="cc-section-header">
                        <h2>🏪 Danh sách cửa hàng</h2>
                        <p>Quản lý các địa chỉ chi nhánh cho khách hàng đến nhận hàng.</p>
                    </div>

                    <form method="post" action="options.php" id="cc-stores-form">
                        <?php settings_fields( 'cc_store_settings_group' ); ?>
                        <div class="cc-card">
                            <div class="cc-card-body">
                                <div id="cc-store-items-container">
                                    <?php foreach ( $store_list as $index => $store ) : ?>
                                        <div class="cc-repeatable-item cc-store-item" data-index="<?php echo $index; ?>">
                                            <div class="cc-item-handle">:::</div>
                                            <div class="cc-item-content">
                                                <div class="cc-item-row">
                                                    <div class="cc-field-group">
                                                        <label>Tên cửa hàng</label>
                                                        <input type="text" name="cc_store_list[<?php echo $index; ?>][name]" value="<?php echo esc_attr($store['name']); ?>" class="cc-input" placeholder="VD: Showroom Hà Nội">
                                                    </div>
                                                    <div class="cc-field-group flex-2">
                                                        <label>Địa chỉ cụ thể</label>
                                                        <input type="text" name="cc_store_list[<?php echo $index; ?>][address]" value="<?php echo esc_attr($store['address']); ?>" class="cc-input" placeholder="Số nhà, đường, quận...">
                                                    </div>
                                                    <div class="cc-field-group">
                                                        <label>Hotline</label>
                                                        <input type="text" name="cc_store_list[<?php echo $index; ?>][hotline]" value="<?php echo esc_attr($store['hotline']); ?>" class="cc-input" placeholder="09xx xxx xxx">
                                                    </div>
                                                </div>
                                            </div>
                                            <button type="button" class="cc-item-remove-btn" title="Xóa">🗑</button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" id="cc-add-store-btn" class="cc-button cc-button-secondary">+ Thêm cửa hàng</button>
                            </div>
                        </div>
                        <div class="cc-submit-zone">
                            <button type="submit" class="cc-button cc-button-primary">Lưu danh sách</button>
                        </div>
                    </form>
                </div>

                <!-- Tab: Shipping -->
                <div id="cc-tab-shipping" class="cc-tab-content <?php echo $active_tab === 'shipping' ? 'cc-active' : ''; ?>">
                    <?php 
                        $shipping_zones  = get_option( 'cc_shipping_zones', array() );
                        $default_fee     = get_option( 'cc_shipping_default_fee', '' );
                        $free_threshold  = get_option( 'cc_shipping_free_threshold', '' );
                        
                        if ( empty( $shipping_zones ) ) {
                            $shipping_zones = array( array( 'name' => '', 'fee' => '', 'free_threshold' => '', 'provinces' => array() ) );
                        }
                    ?>
                    <div class="cc-section-header">
                        <h2>🚚 Phí vận chuyển</h2>
                        <p>Cấu hình phí ship theo khu vực tỉnh thành linh hoạt.</p>
                    </div>

                    <form method="post" action="options.php">
                        <?php settings_fields( 'cc_shipping_settings_group' ); ?>
                        
                        <div class="cc-card">
                            <div class="cc-card-header">
                                <h3>⚙️ Cấu hình chung</h3>
                            </div>
                            <div class="cc-card-body">
                                <div class="cc-flex-grid cc-half-columns">
                                    <div class="cc-field-group">
                                        <label>Phí mặc định toàn quốc</label>
                                        <div class="cc-input-adornment">
                                            <input type="text" inputmode="numeric" name="cc_shipping_default_fee" value="<?php echo esc_attr($default_fee ? number_format((float)$default_fee, 0, ',', '.') : ''); ?>" class="cc-input cc-format-number" placeholder="30.000">
                                            <span class="cc-adornment-text">VND</span>
                                        </div>
                                    </div>
                                    <div class="cc-field-group">
                                        <label>Miễn phí ship cho đơn từ</label>
                                        <div class="cc-input-adornment">
                                            <input type="text" inputmode="numeric" name="cc_shipping_free_threshold" value="<?php echo esc_attr($free_threshold ? number_format((float)$free_threshold, 0, ',', '.') : ''); ?>" class="cc-input cc-format-number" placeholder="5.000.000">
                                            <span class="cc-adornment-text">VND</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="cc-settings-row" style="margin-top: 20px; border-top: 1px solid var(--cc-border); padding-top: 20px;">
                                    <div class="cc-settings-label">
                                        <strong>Thanh tiến trình Free Ship (Mini Cart)</strong>
                                        <span>Hiển thị khoảng cách còn thiếu để được miễn phí vận chuyển</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <label class="cc-toggle">
                                            <input type="checkbox" name="cc_shipping_enable_free_meter" value="yes" <?php checked(get_option('cc_shipping_enable_free_meter', 'yes'), 'yes'); ?>>
                                            <span class="cc-toggle-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="cc-card">
                            <div class="cc-card-header cc-flex-between">
                                <h3>🗺️ Phí ship theo khu vực</h3>
                                <button type="button" id="cc-add-zone-btn" class="cc-button cc-button-small">+ Thêm khu vực</button>
                            </div>
                            <div class="cc-card-body">
                                <div id="cc-shipping-zones-container">
                                    <?php foreach ( $shipping_zones as $zi => $zone ) : 
                                        $zone_provinces = isset( $zone['provinces'] ) ? (array) $zone['provinces'] : array();
                                    ?>
                                        <div class="cc-zone-box" data-index="<?php echo $zi; ?>">
                                            <div class="cc-zone-header">
                                                <div class="cc-zone-summary">
                                                    <span class="cc-zone-icon">📍</span>
                                                    <span class="cc-zone-title"><?php echo !empty($zone['name']) ? esc_html($zone['name']) : 'Khu vực mới'; ?></span>
                                                    <span class="cc-zone-badge"><?php echo !empty($zone['fee']) ? number_format($zone['fee']) . 'đ' : 'Miễn phí'; ?></span>
                                                </div>
                                                <div class="cc-zone-actions">
                                                    <button type="button" class="cc-zone-toggle-btn">Chỉnh sửa</button>
                                                    <button type="button" class="cc-zone-delete-btn">🗑</button>
                                                </div>
                                            </div>
                                            <div class="cc-zone-details" style="display: none;">
                                                <div class="cc-flex-grid">
                                                    <div class="cc-field-group cc-full-col">
                                                        <label>Tên khu vực</label>
                                                        <input type="text" name="cc_shipping_zones[<?php echo $zi; ?>][name]" value="<?php echo esc_attr($zone['name']); ?>" class="cc-input cc-zone-name-sync" placeholder="VD: Nội thành HCM">
                                                    </div>
                                                    <div class="cc-field-group cc-half-col">
                                                        <label>Phí (VND)</label>
                                                        <div class="cc-input-adornment">
                                                            <input type="text" inputmode="numeric" name="cc_shipping_zones[<?php echo $zi; ?>][fee]" value="<?php echo esc_attr(!empty($zone['fee']) ? number_format((float)$zone['fee'], 0, ',', '.') : ''); ?>" class="cc-input cc-zone-fee-sync cc-format-number" placeholder="20.000">
                                                            <span class="cc-adornment-text">VND</span>
                                                        </div>
                                                    </div>
                                                    <div class="cc-field-group cc-half-col">
                                                        <label>Free từ (VND)</label>
                                                        <div class="cc-input-adornment">
                                                            <input type="text" inputmode="numeric" name="cc_shipping_zones[<?php echo $zi; ?>][free_threshold]" value="<?php echo esc_attr(!empty($zone['free_threshold']) ? number_format((float)$zone['free_threshold'], 0, ',', '.') : ''); ?>" class="cc-input cc-format-number" placeholder="8.000.000">
                                                            <span class="cc-adornment-text">VND</span>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="cc-province-selection">
                                                    <label>Tỉnh thành áp dụng</label>
                                                    <div class="cc-province-tags-container">
                                                        <div class="cc-province-tags">
                                                            <?php 
                                                            $selected_names = array();
                                                            foreach($all_provinces as $code => $name) {
                                                                if(in_array($code, $zone_provinces)) {
                                                                    echo '<span class="cc-prov-tag" data-code="'.esc_attr($code).'">'.esc_html($name).'<i class="cc-tag-remove">×</i></span>';
                                                                }
                                                            }
                                                            if(empty($zone_provinces)) echo '<span class="cc-no-provinces">Chưa có tỉnh nào được chọn</span>';
                                                            ?>
                                                        </div>
                                                        <button type="button" class="cc-add-prov-tag-btn">+ Thêm tỉnh</button>
                                                    </div>
                                                    
                                                    <!-- Hidden Real Checks -->
                                                    <div class="cc-hidden-checks" style="display:none;">
                                                        <?php foreach($all_provinces as $code => $name): ?>
                                                            <input type="checkbox" name="cc_shipping_zones[<?php echo $zi; ?>][provinces][]" value="<?php echo esc_attr($code); ?>" <?php checked(in_array($code, $zone_provinces)); ?> data-name="<?php echo esc_attr($name); ?>">
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <div class="cc-submit-zone">
                            <button type="submit" class="cc-button cc-button-primary">Lưu cài đặt phí</button>
                        </div>
                    </form>
                </div>

                <!-- Tab: Payment & QR -->
                <div id="cc-tab-payment" class="cc-tab-content <?php echo $active_tab === 'payment' ? 'cc-active' : ''; ?>">
                    <?php 
                        $qr_id = get_option( 'cc_bacs_qr_code', '' );
                        $qr_url = $qr_id ? wp_get_attachment_url($qr_id) : '';
                        $bacs_desc = get_option( 'cc_bacs_description', '' );
                    ?>
                    <div class="cc-section-header">
                        <h2>💳 Thanh toán & QR</h2>
                        <p>Thiết lập thông tin chuyển khoản và mã QR thanh toán nhanh.</p>
                    </div>

                    <form method="post" action="options.php">
                        <?php settings_fields( 'cc_payment_settings_group' ); ?>
                        
                        <?php 
                            $bank_id = get_option('cc_bacs_bank_id', '');
                            $acc_num = get_option('cc_bacs_account_number', '');
                            $acc_name = get_option('cc_bacs_account_name', '');
                            
                            $banks = array(
                                'vietcombank' => 'Vietcombank',
                                'vietinbank'  => 'Vietinbank',
                                'bidv'        => 'BIDV',
                                'agribank'    => 'Agribank',
                                'acb'         => 'ACB',
                                'mbbank'      => 'MBBank',
                                'techcombank' => 'Techcombank',
                                'tpbank'      => 'TPBank',
                                'vpbank'      => 'VPBank',
                                'shb'         => 'SHB',
                                'sacombank'   => 'Sacombank',
                                'vpb'         => 'VPBank',
                                'hdb'         => 'HDBank',
                                'sez'         => 'SeABank',
                                'vba'         => 'Agribank',
                                'msb'         => 'MSB',
                                'vib'         => 'VIB',
                                'ocb'         => 'OCB',
                                'abb'         => 'ABBANK',
                            );
                        ?>

                        <div class="cc-card">
                            <div class="cc-card-header">
                                <h3>🏧 Tài khoản ngân hàng (VietQR)</h3>
                            </div>
                            <div class="cc-card-body">
                                <p class="cc-tip" style="margin-bottom: 20px; font-size: 13px; color: #64748b;">Điền thông tin này để hệ thống tự động tạo mã QR chuyển khoản có số tiền và nội dung đơn hàng.</p>
                                
                                <div class="cc-flex-grid cc-half-columns">
                                    <div class="cc-field-group">
                                        <label>Ngân hàng hưởng</label>
                                        <select name="cc_bacs_bank_id" class="cc-input">
                                            <option value="">-- Chọn ngân hàng --</option>
                                            <?php foreach($banks as $id => $name): ?>
                                                <option value="<?php echo esc_attr($id); ?>" <?php selected($bank_id, $id); ?>><?php echo esc_html($name); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="cc-field-group">
                                        <label>Số tài khoản</label>
                                        <input type="text" name="cc_bacs_account_number" value="<?php echo esc_attr($acc_num); ?>" class="cc-input" placeholder="Số tài khoản ngân hàng">
                                    </div>
                                </div>
                                <div class="cc-field-group" style="margin-top: 15px;">
                                    <label>Tên chủ tài khoản (Không dấu)</label>
                                    <input type="text" name="cc_bacs_account_name" value="<?php echo esc_attr($acc_name); ?>" class="cc-input" placeholder="NGUYEN VAN A">
                                </div>
                            </div>
                        </div>

                        <div class="cc-card">
                            <div class="cc-card-header">
                                <h3>🖼️ Tùy chỉnh hiển thị</h3>
                            </div>
                            <div class="cc-card-body">
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Mã QR thanh toán</strong>
                                        <span>Ảnh QR Code hiện ở bước thanh toán</span>
                                    </div>
                                    <div class="cc-settings-control cc-media-upload">
                                        <div class="cc-image-preview <?php echo $qr_url ? 'has-image' : ''; ?>" id="qr_code_preview">
                                            <?php if($qr_url): ?>
                                                <img src="<?php echo esc_url($qr_url); ?>">
                                            <?php else: ?>
                                                <div class="cc-placeholder">No QR Code</div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="cc-media-actions">
                                            <input type="hidden" name="cc_bacs_qr_code" id="cc_bacs_qr_code" value="<?php echo esc_attr($qr_id); ?>">
                                            <button type="button" class="cc-button cc-button-secondary cc-upload-btn" data-target="#cc_bacs_qr_code" data-preview="#qr_code_preview">Chọn ảnh</button>
                                            <button type="button" class="cc-button cc-button-danger cc-remove-media" <?php echo !$qr_id ? 'style="display:none;"' : ''; ?>>Xóa</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Thông tin tài khoản</strong>
                                        <span>Hướng dẫn thanh toán (Số TK, Chủ TK...)</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <textarea name="cc_bacs_description" class="cc-input cc-textarea" rows="5"><?php echo esc_textarea($bacs_desc); ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php
                            $force_bacs_threshold = (float) preg_replace( '/[^0-9]/', '', (string) get_option( 'cc_force_bacs_threshold', '' ) );
                        ?>
                        <div class="cc-card">
                            <div class="cc-card-header">
                                <h3>🔒 Bắt buộc chuyển khoản</h3>
                            </div>
                            <div class="cc-card-body">
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Bật bắt buộc chuyển khoản</strong>
                                        <span>Đơn có tổng tiền vượt mức bên dưới sẽ ẩn COD và các phương thức khác, chỉ còn "Chuyển khoản ngân hàng"</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <label class="cc-toggle">
                                            <input type="checkbox" name="cc_force_bacs_enable" value="yes" <?php checked( get_option( 'cc_force_bacs_enable', '' ), 'yes' ); ?>>
                                            <span class="cc-toggle-slider"></span>
                                        </label>
                                    </div>
                                </div>

                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Áp dụng cho đơn trên</strong>
                                        <span>Tính theo tổng thanh toán cuối cùng (đã gồm phí ship, giảm giá). Đơn bằng đúng mức này vẫn được chọn COD.</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <div class="cc-input-adornment">
                                            <input type="text" inputmode="numeric" name="cc_force_bacs_threshold" value="<?php echo esc_attr( $force_bacs_threshold ? number_format( $force_bacs_threshold, 0, ',', '.' ) : '' ); ?>" class="cc-input cc-format-number" placeholder="500.000">
                                            <span class="cc-adornment-text">VND</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="cc-submit-zone">
                            <button type="submit" class="cc-button cc-button-primary">Lưu thanh toán</button>
                        </div>
                    </form>
                </div>

                <!-- Tab: Layout -->
                <div id="cc-tab-layout" class="cc-tab-content <?php echo $active_tab === 'layout' ? 'cc-active' : ''; ?>">
                    <?php 
                        $layout_raw = get_option('cc_checkout_layout', '');
                        $layout = !empty($layout_raw) ? (is_array($layout_raw) ? $layout_raw : json_decode(stripslashes($layout_raw), true)) : array();

                        if (empty($layout) || !is_array($layout) || empty($layout['left'])) {
                            $layout = array(
                                'left' => array(
                                    array('id' => 'user_info', 'label' => 'Thông tin khách hàng', 'enabled' => true),
                                    array('id' => 'shipping_info', 'label' => 'Hình thức nhận hàng', 'enabled' => true),
                                    array('id' => 'product_card', 'label' => 'Danh sách sản phẩm', 'enabled' => true),
                                    array('id' => 'vat_card', 'label' => 'Hóa đơn VAT', 'enabled' => true),
                                    array('id' => 'order_comments', 'label' => 'Ghi chú đơn hàng', 'enabled' => true),
                                ),
                                'right' => array(
                                    array('id' => 'coupon_card', 'label' => 'Mã giảm giá', 'enabled' => true),
                                    array('id' => 'summary_card', 'label' => 'Tóm tắt đơn hàng', 'enabled' => true),
                                    array('id' => 'payment_card', 'label' => 'Phương thức thanh toán', 'enabled' => true),
                                )
                            );
                        } else {
                            // Ensure new payment_card exists in saved layout
                            $all_ids = array();
                            foreach($layout['left'] as $item) $all_ids[] = $item['id'];
                            foreach($layout['right'] as $item) $all_ids[] = $item['id'];

                            if (!in_array('payment_card', $all_ids)) {
                                $layout['right'][] = array('id' => 'payment_card', 'label' => 'Phương thức thanh toán', 'enabled' => true);
                            }
                        }
                    ?>

                    <?php 
                        $enable_custom_ty = get_option('cc_enable_custom_thankyou', 'yes');
                    ?>
                    <form method="post" action="options.php">
                        <?php settings_fields( 'cc_layout_settings_group' ); ?>
                        <div class="cc-section-header">
                            <h2>🎉 Trang Cảm ơn (Thank You)</h2>
                            <p>Tùy chỉnh giao diện trang sau khi đặt hàng thành công.</p>
                        </div>

                        <div class="cc-card">
                            <div class="cc-card-body">
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Giao diện trang Cảm ơn</strong>
                                        <span>Bật giao diện chuyên nghiệp, thêm ảnh sản phẩm và tối ưu địa chỉ</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <label class="cc-toggle">
                                            <input type="checkbox" name="cc_enable_custom_thankyou" value="yes" <?php checked( $enable_custom_ty, 'yes' ); ?>>
                                            <span class="cc-toggle-slider"></span>
                                        </label>
                                    </div>
                                    <div style="margin-top: 20px;">
                                        <button type="submit" class="cc-button cc-button-primary">Lưu trang Cảm ơn</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="cc-section-header" style="margin-top: 40px;">
                            <h2>🏗️ Bố cục trang Checkout</h2>
                            <p>Kéo thả các khối để sắp xếp vị trí hiển thị trên trang thanh toán.</p>
                        </div>

                        <div class="cc-card" style="margin-bottom: 30px;">
                            <div class="cc-card-header">
                                <h3>📏 Kích thước cột (Desktop)</h3>
                            </div>
                            <div class="cc-card-body">
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Cột trái (Nội dung)</strong>
                                        <span>Mặc định 1fr (tự động chiếm khoảng trống)</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <input type="text" name="cc_col_left_width" value="<?php echo esc_attr(get_option('cc_col_left_width', '1fr')); ?>" class="cc-input" style="width: 150px;" placeholder="1fr">
                                    </div>
                                </div>
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Cột phải (Tóm tắt)</strong>
                                        <span>Ví dụ: 380px, 400px hoặc 30%</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <input type="text" name="cc_col_right_width" value="<?php echo esc_attr(get_option('cc_col_right_width', '380px')); ?>" class="cc-input" style="width: 150px;" placeholder="380px">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="cc-card" style="margin-bottom: 30px;">
                            <div class="cc-card-header">
                                <h3>🖼️ Hiển thị sản phẩm (Checkout)</h3>
                            </div>
                            <div class="cc-card-body">
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Kích thước ảnh</strong>
                                        <span>Mặc định 70px. Ví dụ: 60px, 80px...</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <input type="text" name="cc_checkout_product_img_size" value="<?php echo esc_attr(get_option('cc_checkout_product_img_size', '70px')); ?>" class="cc-input" style="width: 120px;" placeholder="70px">
                                    </div>
                                </div>
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Cỡ chữ tên sản phẩm</strong>
                                        <span>Mặc định 14px. Ví dụ: 13px, 15px...</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <input type="text" name="cc_checkout_product_font_size" value="<?php echo esc_attr(get_option('cc_checkout_product_font_size', '14px')); ?>" class="cc-input" style="width: 120px;" placeholder="14px">
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php 
                        $cc_hardcoded_labels = array(
                            'user_info'      => 'Thông tin khách hàng',
                            'shipping_info'  => 'Hình thức nhận hàng',
                            'product_card'   => 'Danh sách sản phẩm',
                            'vat_card'       => 'Hóa đơn VAT',
                            'order_comments' => 'Ghi chú đơn hàng',
                            'coupon_card'    => 'Mã giảm giá',
                            'summary_card'   => 'Tóm tắt đơn hàng',
                            'payment_card'   => 'Phương thức thanh toán'
                        );
                        if (!empty($layout['left'])) {
                            foreach ($layout['left'] as &$item) {
                                $item['label'] = isset($cc_hardcoded_labels[$item['id']]) ? $cc_hardcoded_labels[$item['id']] : $item['label'];
                            }
                        }
                        if (!empty($layout['right'])) {
                            foreach ($layout['right'] as &$item) {
                                $item['label'] = isset($cc_hardcoded_labels[$item['id']]) ? $cc_hardcoded_labels[$item['id']] : $item['label'];
                            }
                        }
                        unset($item);
                    ?>

                        <input type="hidden" name="cc_checkout_layout" id="cc_checkout_layout_json" value='<?php echo esc_attr(json_encode($layout, JSON_UNESCAPED_UNICODE)); ?>'>
                        
                        <div class="cc-layout-manager-grid">
                            <!-- Left Column -->
                            <div class="cc-layout-column">
                                <div class="cc-column-header">Cột trái (Nội dung chính)</div>
                                <div id="cc-layout-left" class="cc-sortable-list">
                                    <?php foreach ($layout['left'] as $item): ?>
                                        <div class="cc-sortable-item" data-id="<?php echo esc_attr($item['id']); ?>">
                                            <div class="cc-drag-handle">:::</div>
                                            <div class="cc-item-label"><?php echo esc_html($item['label']); ?></div>
                                            <div class="cc-item-actions">
                                                <label class="cc-switch-small">
                                                    <input type="checkbox" class="cc-card-visibility" <?php checked($item['enabled'], true); ?>>
                                                    <span class="cc-slider-small"></span>
                                                </label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Right Column -->
                            <div class="cc-layout-column">
                                <div class="cc-column-header">Cột phải (Tóm tắt)</div>
                                <div id="cc-layout-right" class="cc-sortable-list">
                                    <?php foreach ($layout['right'] as $item): ?>
                                        <div class="cc-sortable-item" data-id="<?php echo esc_attr($item['id']); ?>">
                                            <div class="cc-drag-handle">:::</div>
                                            <div class="cc-item-label"><?php echo esc_html($item['label']); ?></div>
                                            <div class="cc-item-actions">
                                                <label class="cc-switch-small">
                                                    <input type="checkbox" class="cc-card-visibility" <?php checked($item['enabled'], true); ?>>
                                                    <span class="cc-slider-small"></span>
                                                </label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="cc-submit-zone">
                            <button type="submit" class="cc-button cc-button-primary">Lưu bố cục</button>
                        </div>
                    </form>
                </div> <!-- End #cc-tab-layout -->

                <!-- Tab: Cart icon -->
                <div id="cc-tab-cart" class="cc-tab-content <?php echo $active_tab === 'cart' ? 'cc-active' : ''; ?>">
                    <?php 
                        $cart_icon_id = get_option( 'cc_cart_icon_image', '' );
                        $cart_icon_url = $cart_icon_id ? wp_get_attachment_url($cart_icon_id) : '';
                        $floating_enabled = get_option('cc_cart_enable_floating_icon', 'yes');
                        $icon_type = get_option('cc_cart_icon_type', 'default');
                    ?>
                    <div class="cc-section-header">
                        <h2>🛒 Giỏ hàng nổi</h2>
                        <p>Tùy chỉnh biểu tượng giỏ hàng nổi giúp khách hàng dễ dàng kiểm tra đơn hàng.</p>
                    </div>

                    <?php 
                        // Fetch builtin icons from drawer class
                        $builtin_icons = CC_Mini_Cart_Drawer::get_builtin_icons();
                    ?>

                    <form method="post" action="options.php">
                        <?php settings_fields( 'cc_cart_settings_group' ); ?>
                        
                        <div class="cc-card">
                            <div class="cc-card-header">
                                <h3>🎈 Cấu hình bong bóng</h3>
                            </div>
                            <div class="cc-card-body">
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Trạng thái hiển thị</strong>
                                        <span>Bật/tắt giỏ hàng nổi trên toàn trang</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <label class="cc-toggle">
                                            <input type="checkbox" name="cc_cart_enable_floating_icon" value="yes" <?php checked($floating_enabled, 'yes'); ?>>
                                            <span class="cc-toggle-slider"></span>
                                        </label>
                                    </div>
                                </div>

                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Loại biểu tượng</strong>
                                        <span>Chọn icon có sẵn hoặc tải lên ảnh riêng</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <div class="cc-icon-selector-grid">
                                            <?php foreach ( $builtin_icons as $key => $svg ) : ?>
                                                <label class="cc-icon-option <?php echo $icon_type === $key ? 'cc-active' : ''; ?>">
                                                    <input type="radio" name="cc_cart_icon_type" value="<?php echo esc_attr($key); ?>" <?php checked($icon_type, $key); ?>>
                                                    <div class="cc-icon-preview"><?php echo $svg; ?></div>
                                                </label>
                                            <?php endforeach; ?>
                                            
                                            <label class="cc-icon-option <?php echo $icon_type === 'custom' ? 'cc-active' : ''; ?>">
                                                <input type="radio" name="cc_cart_icon_type" value="custom" <?php checked($icon_type, 'custom'); ?>>
                                                <div class="cc-icon-preview">
                                                    <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                                                    <span style="font-size: 10px; font-weight: 700; margin-top: 2px;">TÙY CHỈNH</span>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div id="cc-custom-icon-settings" class="cc-settings-row" style="<?php echo $icon_type === 'custom' ? '' : 'display:none;'; ?>">
                                    <div class="cc-settings-label">
                                        <strong>Ảnh Icon tùy chỉnh</strong>
                                        <span>Tải lên icon riêng của bạn</span>
                                    </div>
                                    <div class="cc-settings-control cc-media-upload">
                                        <div class="cc-image-preview <?php echo $cart_icon_url ? 'has-image' : ''; ?>" id="cart_icon_preview">
                                            <?php if($cart_icon_url): ?>
                                                <img src="<?php echo esc_url($cart_icon_url); ?>">
                                            <?php else: ?>
                                                <div class="cc-placeholder">No Icon</div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="cc-media-actions">
                                            <input type="hidden" name="cc_cart_icon_image" id="cc_cart_icon_image" value="<?php echo esc_attr($cart_icon_id); ?>">
                                            <button type="button" class="cc-button cc-button-secondary cc-upload-btn" data-target="#cc_cart_icon_image" data-preview="#cart_icon_preview">Chọn ảnh</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Màu sắc Icon</strong>
                                        <span>Tùy chỉnh màu nền và màu biểu tượng</span>
                                    </div>
                                    <div class="cc-settings-control cc-flex-row" style="align-items: flex-end;">
                                        <div class="cc-field-group">
                                            <label>MÀU NỀN</label>
                                            <div class="cc-color-picker-wrapper">
                                                <div class="cc-color-swatch-btn">
                                                    <div class="cc-color-swatch" style="background: <?php echo esc_attr(get_option('cc_cart_icon_bg', '#4f46e5')); ?>;"></div>
                                                    <span>Chọn</span>
                                                    <input type="color" name="cc_cart_icon_bg" class="cc-color-input-hidden" value="<?php echo esc_attr(get_option('cc_cart_icon_bg', '#4f46e5')); ?>">
                                                </div>
                                                <input type="text" value="<?php echo esc_attr(get_option('cc_cart_icon_bg', '#4f46e5')); ?>" class="cc-input cc-color-hex-input" style="width: 90px;">
                                            </div>
                                        </div>
                                        <div class="cc-field-group">
                                            <label>MÀU BIỂU TƯỢNG</label>
                                            <div class="cc-color-picker-wrapper">
                                                <div class="cc-color-swatch-btn">
                                                    <div class="cc-color-swatch" style="background: <?php echo esc_attr(get_option('cc_cart_icon_color', '#ffffff')); ?>;"></div>
                                                    <span>Chọn</span>
                                                    <input type="color" name="cc_cart_icon_color" class="cc-color-input-hidden" value="<?php echo esc_attr(get_option('cc_cart_icon_color', '#ffffff')); ?>">
                                                </div>
                                                <input type="text" value="<?php echo esc_attr(get_option('cc_cart_icon_color', '#ffffff')); ?>" class="cc-input cc-color-hex-input" style="width: 90px;">
                                            </div>
                                        </div>
                                        <div class="cc-field-group">
                                            <label>MÀU THÔNG BÁO</label>
                                            <div class="cc-color-picker-wrapper">
                                                <div class="cc-color-swatch-btn">
                                                    <div class="cc-color-swatch" style="background: <?php echo esc_attr(get_option('cc_cart_badge_bg', '#ef4444')); ?>;"></div>
                                                    <span>Chọn</span>
                                                    <input type="color" name="cc_cart_badge_bg" class="cc-color-input-hidden" value="<?php echo esc_attr(get_option('cc_cart_badge_bg', '#ef4444')); ?>">
                                                </div>
                                                <input type="text" value="<?php echo esc_attr(get_option('cc_cart_badge_bg', '#ef4444')); ?>" class="cc-input cc-color-hex-input" style="width: 90px;">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Kích thước & Vị trí</strong>
                                        <span>Cấu hình độ lớn và nơi hiển thị</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <div class="cc-flex-grid" style="gap:15px;">
                                            <div class="cc-field-group">
                                                <label>KÍCH THƯỚC (PX)</label>
                                                <input type="number" name="cc_cart_icon_size" value="<?php echo esc_attr(get_option('cc_cart_icon_size', '60')); ?>" class="cc-input" placeholder="60">
                                            </div>
                                            <div class="cc-field-group">
                                                <label>VỊ TRÍ</label>
                                                <select name="cc_cart_icon_pos" class="cc-input">
                                                    <option value="right" <?php selected(get_option('cc_cart_icon_pos', 'right'), 'right'); ?>>Bên phải</option>
                                                    <option value="left" <?php selected(get_option('cc_cart_icon_pos', 'right'), 'left'); ?>>Bên trái</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="cc-flex-grid" style="gap:15px; margin-top:15px;">
                                            <div class="cc-field-group">
                                                <label>CÁCH LỀ (PX)</label>
                                                <input type="number" name="cc_cart_icon_side_dist" value="<?php echo esc_attr(get_option('cc_cart_icon_side_dist', '30')); ?>" class="cc-input" placeholder="30">
                                            </div>
                                            <div class="cc-field-group">
                                                <label>CÁCH ĐÁY (PX)</label>
                                                <input type="number" name="cc_cart_icon_bottom" value="<?php echo esc_attr(get_option('cc_cart_icon_bottom', '30')); ?>" class="cc-input" placeholder="30">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="cc-settings-row">
                                    <div class="cc-info-box">
                                        <span class="cc-info-icon">💡</span>
                                        <p>Bạn có thể sử dụng Shortcode <code>[cc_cart_icon]</code> để chèn icon giỏ hàng ở bất kỳ vị trí nào.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="cc-submit-zone">
                            <button type="submit" class="cc-button cc-button-primary">Lưu cấu hình</button>
                        </div>
                    </form>
                </div>

                <!-- Tab: Email Layout -->
                <div id="cc-tab-email" class="cc-tab-content <?php echo $active_tab === 'email' ? 'cc-active' : ''; ?>">
                    <?php 
                        $email_logo_id = get_option( 'cc_email_logo', '' );
                        $email_logo_url = $email_logo_id ? wp_get_attachment_url($email_logo_id) : '';
                        $email_base_color = get_option( 'cc_email_base_color', get_option( 'cc_primary_color', '#22c55e' ) );
                        $email_bg_color = get_option( 'cc_email_bg_color', '#f7f7f7' );
                        $email_footer = get_option( 'cc_email_footer_text', '' );
                        $email_custom_css = get_option( 'cc_email_custom_css', '' );
                    ?>
                    <div class="cc-section-header">
                        <h2>📧 Tùy chỉnh Email</h2>
                        <p>Thay đổi giao diện email khách hàng và quản trị viên nhận được khi có đơn hàng mới.</p>
                    </div>

                    <form method="post" action="options.php">
                        <?php settings_fields( 'cc_email_settings_group' ); ?>
                        
                        <div class="cc-card">
                            <div class="cc-card-header">
                                <h3>🎨 Màu sắc & Logo</h3>
                            </div>
                            <div class="cc-card-body">
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Logo Email</strong>
                                        <span>Hiển thị ở đầu email</span>
                                    </div>
                                    <div class="cc-settings-control cc-media-upload">
                                        <div class="cc-image-preview <?php echo $email_logo_url ? 'has-image' : ''; ?>" id="email_logo_preview">
                                            <?php if($email_logo_url): ?>
                                                <img src="<?php echo esc_url($email_logo_url); ?>">
                                            <?php else: ?>
                                                <div class="cc-placeholder">No Logo</div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="cc-media-actions">
                                            <input type="hidden" name="cc_email_logo" id="cc_email_logo" value="<?php echo esc_attr($email_logo_id); ?>">
                                            <button type="button" class="cc-button cc-button-secondary cc-upload-btn" data-target="#cc_email_logo" data-preview="#email_logo_preview">Chọn ảnh</button>
                                            <button type="button" class="cc-button cc-button-danger cc-remove-media" <?php echo !$email_logo_id ? 'style="display:none;"' : ''; ?>>Xóa</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Màu chủ đạo (Base Color)</strong>
                                        <span>Dùng cho Header và các đường line</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <div class="cc-color-picker-wrapper">
                                            <div class="cc-color-swatch-btn">
                                                <div class="cc-color-swatch" style="background: <?php echo esc_attr($email_base_color); ?>;"></div>
                                                <span>Chọn màu</span>
                                                <input type="color" class="cc-color-input-hidden" value="<?php echo esc_attr($email_base_color); ?>">
                                            </div>
                                            <input type="text" name="cc_email_base_color" value="<?php echo esc_attr($email_base_color); ?>" class="cc-input cc-color-hex-input" style="width: 100px;">
                                        </div>
                                    </div>
                                </div>

                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Màu nền Email</strong>
                                        <span>Màu nền bao quanh khung email</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <div class="cc-color-picker-wrapper">
                                            <div class="cc-color-swatch-btn">
                                                <div class="cc-color-swatch" style="background: <?php echo esc_attr($email_bg_color); ?>;"></div>
                                                <span>Chọn màu</span>
                                                <input type="color" class="cc-color-input-hidden" value="<?php echo esc_attr($email_bg_color); ?>">
                                            </div>
                                            <input type="text" name="cc_email_bg_color" value="<?php echo esc_attr($email_bg_color); ?>" class="cc-input cc-color-hex-input" style="width: 100px;">
                                        </div>
                                    </div>
                                </div>

                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Màu chữ (Text Color)</strong>
                                        <span>Dùng cho nội dung văn bản trong email</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <div class="cc-color-picker-wrapper">
                                            <?php $email_text_color = get_option( 'cc_email_text_color', '#636363' ); ?>
                                            <div class="cc-color-swatch-btn">
                                                <div class="cc-color-swatch" style="background: <?php echo esc_attr($email_text_color); ?>;"></div>
                                                <span>Chọn màu</span>
                                                <input type="color" class="cc-color-input-hidden" value="<?php echo esc_attr($email_text_color); ?>">
                                            </div>
                                            <input type="text" name="cc_email_text_color" value="<?php echo esc_attr($email_text_color); ?>" class="cc-input cc-color-hex-input" style="width: 100px;">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="cc-card">
                            <div class="cc-card-header">
                                <h3>🔗 Mạng xã hội (Footer)</h3>
                            </div>
                            <div class="cc-card-body">
                                <p class="cc-tip" style="margin-bottom: 20px; font-size: 13px; color: #64748b;">Điền đường dẫn mạng xã hội của bạn. Biểu tượng sẽ hiển thị tự động ở chân email.</p>
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Facebook</strong>
                                        <span>Link Fanpage</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <input type="url" name="cc_email_social_fb" value="<?php echo esc_attr(get_option('cc_email_social_fb', '')); ?>" class="cc-input" placeholder="https://facebook.com/...">
                                    </div>
                                </div>
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Zalo</strong>
                                        <span>Link Zalo hoặc SĐT Zalo</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <input type="url" name="cc_email_social_zl" value="<?php echo esc_attr(get_option('cc_email_social_zl', '')); ?>" class="cc-input" placeholder="https://zalo.me/...">
                                    </div>
                                </div>
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>YouTube</strong>
                                        <span>Link Channel</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <input type="url" name="cc_email_social_yt" value="<?php echo esc_attr(get_option('cc_email_social_yt', '')); ?>" class="cc-input" placeholder="https://youtube.com/...">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="cc-card">
                            <div class="cc-card-header">
                                <h3>📝 Nội dung & CSS</h3>
                            </div>
                            <div class="cc-card-body">
                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>Chân trang (Footer Text)</strong>
                                        <span>Thông tin liên hệ, bản quyền...</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <textarea name="cc_email_footer_text" class="cc-input cc-textarea" rows="4" placeholder="VD: © 2024 Cửa hàng của bạn. All rights reserved."><?php echo esc_textarea($email_footer); ?></textarea>
                                    </div>
                                </div>

                                <div class="cc-settings-row">
                                    <div class="cc-settings-label">
                                        <strong>CSS tùy chỉnh</strong>
                                        <span>Ghi đè style của email (Nâng cao)</span>
                                    </div>
                                    <div class="cc-settings-control">
                                        <textarea name="cc_email_custom_css" class="cc-input cc-textarea" rows="8" placeholder="#header_wrapper { ... }"><?php echo esc_textarea($email_custom_css); ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="cc-submit-zone">
                            <button type="submit" class="cc-button cc-button-primary">Lưu cài đặt Email</button>
                        </div>
                    </form>
                </div>

                <!-- Tab: Account -->
                <div id="cc-tab-account" class="cc-tab-content <?php echo $active_tab === 'account' ? 'cc-active' : ''; ?>">
                    <?php $this->render_account_tab(); ?>
                </div>

                <!-- Tab: Notifications -->
                <div id="cc-tab-notifications" class="cc-tab-content <?php echo $active_tab === 'notifications' ? 'cc-active' : ''; ?>">
                    <?php $this->render_notification_tab(); ?>
                </div>

                <div id="cc-tab-reviews" class="cc-tab-content <?php echo $active_tab === 'reviews' ? 'cc-active' : ''; ?>">
                    <?php $this->render_reviews_tab(); ?>
                </div>

                <div id="cc-tab-integrations" class="cc-tab-content <?php echo $active_tab === 'integrations' ? 'cc-active' : ''; ?>">
                    <?php $this->render_integrations_tab(); ?>
                </div>

            </div>
        </div>

        <!-- Province Selector Modal (Global for all zones) -->
        <div id="cc-province-modal" class="cc-modal">
            <div class="cc-modal-content">
                <div class="cc-modal-header">
                    <h3>Chọn tỉnh thành</h3>
                    <button type="button" class="cc-modal-close">×</button>
                </div>
                <div class="cc-modal-body">
                    <div class="cc-modal-search">
                        <input type="text" placeholder="Tìm kiếm tỉnh thành..." id="cc-province-search">
                    </div>
                    <div class="cc-province-grid">
                        <?php foreach($all_provinces as $code => $name): ?>
                            <label class="cc-province-checkbox-item">
                                <input type="checkbox" data-code="<?php echo esc_attr($code); ?>" data-name="<?php echo esc_attr($name); ?>">
                                <span><?php echo esc_html($name); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="cc-modal-footer">
                    <button type="button" class="cc-button cc-button-secondary cc-modal-select-all">Chọn tất cả</button>
                    <button type="button" class="cc-button cc-button-primary cc-modal-apply">Áp dụng</button>
                </div>
            </div>
        </div>
        <?php
    }

    private function render_account_tab() {
        $enable_phone_auth = get_option('antigravity_enable_phone_auth', 1);
        $enable_points     = get_option('antigravity_enable_points', 1);
        $point_rate       = get_option('antigravity_point_rate', 10000);
        $redeem_value     = get_option('antigravity_point_redeem_value', 1000);
        $custom_price_text = get_option('antigravity_custom_price_text', 'Liên hệ');
        ?>
        <div class="cc-section-header">
            <h2>👤 Cấu hình Tài khoản</h2>
            <p>Quản lý tính năng đăng ký bằng số điện thoại, tích điểm và tùy chỉnh My Account.</p>
        </div>

        <form method="post" action="options.php">
            <?php settings_fields( 'cc_account_settings_group' ); ?>
            
            <div class="cc-card">
                <div class="cc-card-header">
                    <h3>📱 Xác thực & Đăng ký</h3>
                </div>
                <div class="cc-card-body">
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Đăng ký bằng Số điện thoại</strong>
                            <span>Sử dụng số điện thoại làm ID đăng nhập</span>
                        </div>
                        <div class="cc-settings-control">
                            <label class="cc-toggle">
                                <input type="checkbox" name="antigravity_enable_phone_auth" value="1" <?php checked( $enable_phone_auth, 1 ); ?>>
                                <span class="cc-toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="cc-card">
                <div class="cc-card-header">
                    <h3>✨ Hệ thống Tích điểm</h3>
                </div>
                <div class="cc-card-body">
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Bật tích điểm thưởng</strong>
                            <span>Tự động tặng điểm khi hoàn tất đơn hàng</span>
                        </div>
                        <div class="cc-settings-control">
                            <label class="cc-toggle">
                                <input type="checkbox" name="antigravity_enable_points" value="1" <?php checked( $enable_points, 1 ); ?>>
                                <span class="cc-toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Tỷ lệ Tặng điểm</strong>
                            <span>Số tiền chi tiêu để được 1 điểm (VD: 10.000đ = 1 điểm)</span>
                        </div>
                        <div class="cc-settings-control">
                            <div class="cc-input-adornment">
                                <input type="number" name="antigravity_point_rate" value="<?php echo esc_attr($point_rate); ?>" class="cc-input" style="width: 150px;">
                                <span class="cc-adornment-text">VND / 1 Điểm</span>
                            </div>
                        </div>
                    </div>
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Giá trị Dùng điểm</strong>
                            <span>Số tiền được giảm khi dùng 1 điểm (VD: 1 điểm = 1.000đ)</span>
                        </div>
                        <div class="cc-settings-control">
                            <div class="cc-input-adornment">
                                <input type="number" name="antigravity_point_redeem_value" value="<?php echo esc_attr($redeem_value); ?>" class="cc-input" style="width: 150px;">
                                <span class="cc-adornment-text">VND / 1 Điểm</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="cc-card">
                <div class="cc-card-header">
                    <h3>💰 Tùy chỉnh hiển thị giá</h3>
                </div>
                <div class="cc-card-body">
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Văn bản khi giá bằng 0</strong>
                            <span>Hiển thị thay cho 0đ hoặc trống</span>
                        </div>
                        <div class="cc-settings-control">
                            <input type="text" name="antigravity_custom_price_text" value="<?php echo esc_attr($custom_price_text); ?>" class="cc-input" placeholder="Liên hệ">
                        </div>
                    </div>
                </div>
            </div>

            <div class="cc-submit-zone">
                <button type="submit" class="cc-button cc-button-primary">Lưu cài đặt Tài khoản</button>
            </div>
        </form>
        <?php
    }

    private function render_notification_tab() {
        if (isset($_POST['cc_send_notification_nonce']) && wp_verify_nonce($_POST['cc_send_notification_nonce'], 'cc_send_notification')) {
            $targets = isset($_POST['noti_targets']) ? (array) $_POST['noti_targets'] : array();
            $title   = sanitize_text_field($_POST['noti_title']);
            $message = sanitize_textarea_field($_POST['noti_message']);
            $link    = sanitize_text_field($_POST['noti_link']);
            $type    = sanitize_text_field($_POST['noti_type']);

            if ($title && $message && !empty($targets)) {
                $user_ids = array();
                if (in_array('all', $targets)) {
                    if (function_exists('antigravity_notify_all_users')) {
                        antigravity_notify_all_users($title, $message, $type, $link);
                        echo '<div class="notice notice-success is-dismissible"><p>Đã gửi thông báo đến tất cả khách hàng.</p></div>';
                    }
                } else {
                    $count = 0;
                    foreach ($targets as $user_id) {
                        $user_id = intval($user_id);
                        if ($user_id > 0 && function_exists('antigravity_create_notification')) {
                            antigravity_create_notification($user_id, $title, $message, $type, $link);
                            $count++;
                        }
                    }
                    echo '<div class="notice notice-success is-dismissible"><p>Đã gửi thông báo đến ' . $count . ' khách hàng.</p></div>';
                }
            }
        }

        // Get all users and group by role
        $all_users = get_users(array('number' => 500, 'orderby' => 'display_name', 'order' => 'ASC'));
        $role_labels = array(
            'customer'      => '🛒 Khách hàng',
            'subscriber'    => '📝 Người đăng ký',
            'contributor'   => '✏️ Cộng tác viên',
            'author'        => '📖 Tác giả',
            'editor'        => '📰 Biên tập viên',
            'shop_manager'  => '🏪 Quản lý cửa hàng',
            'administrator' => '👑 Quản trị viên',
        );
        $users_by_role = array();
        foreach ( $all_users as $user ) {
            $user_roles = $user->roles;
            if ( empty( $user_roles ) ) continue;
            $primary_role = reset( $user_roles );
            if ( ! isset( $users_by_role[ $primary_role ] ) ) {
                $users_by_role[ $primary_role ] = array();
            }
            $users_by_role[ $primary_role ][] = $user;
        }
        // Sort: customer first, then alphabetically
        uksort( $users_by_role, function( $a, $b ) {
            if ( $a === 'customer' ) return -1;
            if ( $b === 'customer' ) return 1;
            return strcmp( $a, $b );
        });

        $posts = get_posts(array('post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 15));
        $coupons = get_posts(array('post_type' => 'shop_coupon', 'post_status' => 'publish', 'numberposts' => 15));
        
        $system_templates = array(
            array('title' => 'Cập nhật tài khoản', 'msg' => 'Hãy cập nhật đầy đủ thông tin cá nhân để nhận được nhiều ưu đãi hơn.', 'link' => wc_get_endpoint_url('edit-account', '', wc_get_page_permalink('myaccount'))),
            array('title' => 'Kiểm tra đơn hàng', 'msg' => 'Bạn có thể theo dõi hành trình đơn hàng của mình tại mục Đơn hàng.', 'link' => wc_get_endpoint_url('orders', '', wc_get_page_permalink('myaccount'))),
            array('title' => 'Xem thông báo mới', 'msg' => 'Bạn có thông báo mới về chương trình tri ân khách hàng.', 'link' => wc_get_endpoint_url('notifications', '', wc_get_page_permalink('myaccount'))),
        );
        ?>
        <div class="cc-section-header">
            <h2>🔔 Gửi Thông báo</h2>
            <p>Gửi tin nhắn trực tiếp đến trung tâm thông báo của khách hàng.</p>
        </div>

        <div class="cc-admin-grid-layout">
            <div class="cc-card cc-noti-form-card">
                <div class="cc-card-header">
                    <h3>📝 Soạn thông báo</h3>
                </div>
                <div class="cc-card-body">
                    <form method="post" action="">
                        <?php wp_nonce_field('cc_send_notification', 'cc_send_notification_nonce'); ?>
                        
                        <div class="cc-settings-row">
                            <div class="cc-settings-label">
                                <strong>Đối tượng nhận</strong>
                                <span>Chọn một hoặc nhiều khách hàng (Giữ Ctrl để chọn nhiều)</span>
                            </div>
                            <div class="cc-settings-control">
                                <div class="cc-recipient-selector">
                                    <div class="cc-recipient-search-bar">
                                        <input type="text" id="recipient-search" class="cc-input" placeholder="Tìm tên hoặc số điện thoại...">
                                        <label class="cc-select-all-wrap">
                                            <input type="checkbox" id="select-all-recipients">
                                            <span>Chọn tất cả</span>
                                        </label>
                                    </div>
                                    <div class="cc-recipient-list" id="recipient-list">
                                        <div class="cc-recipient-item all-users-option">
                                            <label>
                                                <input type="checkbox" name="noti_targets[]" value="all" class="target-checkbox all-users-trigger">
                                                <span class="cc-recipient-info">
                                                    <strong>🚀 Gửi cho TẤT CẢ người dùng</strong>
                                                    <span>Tất cả vai trò</span>
                                                </span>
                                            </label>
                                        </div>
                                        <?php foreach ( $users_by_role as $role_key => $role_users ) :
                                            $role_label = isset( $role_labels[ $role_key ] ) ? $role_labels[ $role_key ] : ucfirst( $role_key );
                                            $role_count = count( $role_users );
                                        ?>
                                            <div class="cc-role-group" data-role="<?php echo esc_attr( $role_key ); ?>">
                                                <div class="cc-role-group-header">
                                                    <label>
                                                        <input type="checkbox" class="cc-role-checkbox" data-role="<?php echo esc_attr( $role_key ); ?>">
                                                        <span class="cc-role-label"><?php echo esc_html( $role_label ); ?></span>
                                                        <span class="cc-role-count"><?php echo $role_count; ?></span>
                                                    </label>
                                                    <button type="button" class="cc-role-toggle-btn" data-role="<?php echo esc_attr( $role_key ); ?>" title="Thu gọn / Mở rộng">
                                                        <span class="cc-role-arrow">▼</span>
                                                    </button>
                                                </div>
                                                <div class="cc-role-users" data-role="<?php echo esc_attr( $role_key ); ?>">
                                                    <?php foreach ( $role_users as $user ) : ?>
                                                        <div class="cc-recipient-item user-option" data-search="<?php echo esc_attr( strtolower( $user->display_name . ' ' . $user->user_login ) ); ?>" data-role="<?php echo esc_attr( $role_key ); ?>">
                                                            <label>
                                                                <input type="checkbox" name="noti_targets[]" value="<?php echo $user->ID; ?>" class="target-checkbox role-user-checkbox" data-role="<?php echo esc_attr( $role_key ); ?>">
                                                                <span class="cc-recipient-info">
                                                                    <strong><?php echo esc_html( $user->display_name ); ?></strong>
                                                                    <span>(<?php echo esc_html( $user->user_login ); ?>)</span>
                                                                </span>
                                                                <span class="cc-role-badge cc-role-<?php echo esc_attr( $role_key ); ?>"><?php echo esc_html( str_replace( array('🛒 ', '📝 ', '✏️ ', '📖 ', '📰 ', '🏪 ', '👑 '), '', $role_label ) ); ?></span>
                                                            </label>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="cc-settings-row">
                            <div class="cc-settings-label">
                                <strong>Tiêu đề & Nội dung</strong>
                            </div>
                            <div class="cc-settings-control">
                                <input type="text" name="noti_title" id="noti_title" class="cc-input" style="margin-bottom: 10px;" required placeholder="Tiêu đề thông báo">
                                <textarea name="noti_message" id="noti_message" class="cc-input cc-textarea" rows="4" required placeholder="Nội dung tin nhắn..."></textarea>
                            </div>
                        </div>

                        <div class="cc-settings-row">
                            <div class="cc-settings-label">
                                <strong>Loại & Liên kết</strong>
                            </div>
                            <div class="cc-settings-control">
                                <div class="cc-flex-row" style="margin-bottom: 10px;">
                                    <select name="noti_type" id="noti_type" class="cc-input">
                                        <option value="post_update">📢 Tin tức</option>
                                        <option value="promotion">🎁 Khuyến mãi</option>
                                        <option value="system">⚙️ Hệ thống</option>
                                    </select>
                                    <input type="url" name="noti_link" id="noti_link" class="cc-input" placeholder="https://...">
                                </div>
                            </div>
                        </div>

                        <div class="cc-submit-zone">
                            <button type="submit" class="cc-button cc-button-primary">🚀 Gửi thông báo ngay</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="cc-card cc-noti-data-card">
                <div class="cc-card-header">
                    <h3>💡 Chọn nhanh nội dung</h3>
                </div>
                <div class="cc-card-body" style="padding: 0;">
                    <div class="cc-noti-tabs">
                        <button type="button" class="cc-noti-tab-btn active" data-tab="news">Tin tức</button>
                        <button type="button" class="cc-noti-tab-btn" data-tab="coupons">Khuyến mãi</button>
                        <button type="button" class="cc-noti-tab-btn" data-tab="system">Hệ thống</button>
                    </div>
                    
                    <div class="cc-noti-tab-panes">
                        <!-- Tin tức -->
                        <div class="cc-noti-pane active" id="pane-news">
                            <?php foreach($posts as $p): 
                                $excerpt = wp_trim_words($p->post_content, 20);
                            ?>
                                <div class="cc-data-item" 
                                     data-title="<?php echo esc_attr($p->post_title); ?>" 
                                     data-msg="<?php echo esc_attr($excerpt); ?>"
                                     data-link="<?php echo get_permalink($p->ID); ?>"
                                     data-type="post_update">
                                    <div class="cc-data-icon">📰</div>
                                    <div class="cc-data-info">
                                        <strong><?php echo esc_html($p->post_title); ?></strong>
                                        <span><?php echo esc_html($excerpt); ?></span>
                                    </div>
                                    <button type="button" class="cc-data-add">+</button>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Khuyến mãi -->
                        <div class="cc-noti-pane" id="pane-coupons">
                            <?php if (empty($coupons)): ?>
                                <p style="padding: 20px; text-align: center; color: var(--cc-text-muted);">Không có mã giảm giá nào.</p>
                            <?php endif; ?>
                            <?php foreach($coupons as $c): 
                                $coupon = new WC_Coupon($c->post_title);
                                $desc = $coupon->get_description() ?: 'Mã giảm giá ' . $coupon->get_code();
                            ?>
                                <div class="cc-data-item" 
                                     data-title="🎁 Quà tặng cho bạn: <?php echo esc_attr($coupon->get_code()); ?>" 
                                     data-msg="<?php echo esc_attr($desc); ?>"
                                     data-link="<?php echo wc_get_page_permalink('shop'); ?>"
                                     data-type="promotion">
                                    <div class="cc-data-icon">🏷️</div>
                                    <div class="cc-data-info">
                                        <strong>Mã: <?php echo esc_html($coupon->get_code()); ?></strong>
                                        <span><?php echo esc_html($desc); ?></span>
                                    </div>
                                    <button type="button" class="cc-data-add">+</button>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Hệ thống -->
                        <div class="cc-noti-pane" id="pane-system">
                            <?php foreach($system_templates as $t): ?>
                                <div class="cc-data-item" 
                                     data-title="<?php echo esc_attr($t['title']); ?>" 
                                     data-msg="<?php echo esc_attr($t['msg']); ?>"
                                     data-link="<?php echo esc_attr($t['link']); ?>"
                                     data-type="system">
                                    <div class="cc-data-icon">⚙️</div>
                                    <div class="cc-data-info">
                                        <strong><?php echo esc_html($t['title']); ?></strong>
                                        <span><?php echo esc_html($t['msg']); ?></span>
                                    </div>
                                    <button type="button" class="cc-data-add">+</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
        jQuery(document).ready(function($) {
            // Tab switching
            $('.cc-noti-tab-btn').on('click', function() {
                var tab = $(this).data('tab');
                $('.cc-noti-tab-btn').removeClass('active');
                $(this).addClass('active');
                $('.cc-noti-pane').removeClass('active');
                $('#pane-' + tab).addClass('active');
            });

            // Quick add content
            $('.cc-data-item').on('click', function() {
                var title = $(this).data('title');
                var msg = $(this).data('msg');
                var link = $(this).data('link');
                var type = $(this).data('type');

                $('#noti_title').val(title);
                $('#noti_message').val(msg);
                $('#noti_link').val(link);
                $('#noti_type').val(type);

                $(this).css('background', '#f0fdf4');
                setTimeout(() => { $(this).css('background', ''); }, 300);
            });

            // Role Group Toggle (expand/collapse)
            $('.cc-role-toggle-btn').on('click', function(e) {
                e.stopPropagation();
                var role = $(this).data('role');
                var $users = $('.cc-role-users[data-role="' + role + '"]');
                var $arrow = $(this).find('.cc-role-arrow');
                $users.slideToggle(200);
                $arrow.toggleClass('collapsed');
            });

            // Allow clicking role header area (not the checkbox or button) to toggle
            $('.cc-role-group-header').on('click', function(e) {
                if ($(e.target).is('input[type="checkbox"]') || $(e.target).closest('label').length || $(e.target).closest('.cc-role-toggle-btn').length) return;
                $(this).find('.cc-role-toggle-btn').trigger('click');
            });

            // Role Checkbox: select/deselect all users in that role
            $('.cc-role-checkbox').on('change', function() {
                var role = $(this).data('role');
                var checked = $(this).is(':checked');
                $('.role-user-checkbox[data-role="' + role + '"]').prop('checked', checked);
                updateSelectAllState();
            });

            // Individual user checkbox: update role checkbox state
            $(document).on('change', '.role-user-checkbox', function() {
                var role = $(this).data('role');
                var $roleUsers = $('.role-user-checkbox[data-role="' + role + '"]');
                var allChecked = $roleUsers.length === $roleUsers.filter(':checked').length;
                var someChecked = $roleUsers.filter(':checked').length > 0;
                var $roleCheckbox = $('.cc-role-checkbox[data-role="' + role + '"]');
                $roleCheckbox.prop('checked', allChecked);
                $roleCheckbox.prop('indeterminate', someChecked && !allChecked);
                updateSelectAllState();
            });

            // Recipient Search
            $('#recipient-search').on('input', function() {
                var val = $(this).val().toLowerCase();
                if (val === '') {
                    $('.user-option').show();
                    $('.cc-role-group').show();
                    return;
                }
                $('.cc-role-group').each(function() {
                    var $group = $(this);
                    var hasVisible = false;
                    $group.find('.user-option').each(function() {
                        var search = $(this).data('search');
                        if (search.indexOf(val) > -1) {
                            $(this).show();
                            hasVisible = true;
                        } else {
                            $(this).hide();
                        }
                    });
                    // Also check if role name matches
                    var roleLabel = $group.find('.cc-role-label').text().toLowerCase();
                    if (roleLabel.indexOf(val) > -1) {
                        $group.show();
                        $group.find('.user-option').show();
                    } else {
                        $group.toggle(hasVisible);
                    }
                });
            });

            // Select All Logic
            function updateSelectAllState() {
                var $all = $('.role-user-checkbox');
                var total = $all.length;
                var checked = $all.filter(':checked').length;
                $('#select-all-recipients').prop('checked', total > 0 && checked === total);
                $('#select-all-recipients').prop('indeterminate', checked > 0 && checked < total);
            }

            $('#select-all-recipients').on('change', function() {
                var checked = $(this).is(':checked');
                $('.role-user-checkbox').prop('checked', checked);
                $('.cc-role-checkbox').prop('checked', checked).prop('indeterminate', false);
            });

            // All Users Trigger Logic
            $('.all-users-trigger').on('change', function() {
                if ($(this).is(':checked')) {
                    $('.target-checkbox').not(this).prop('checked', false).prop('disabled', true);
                    $('.cc-role-checkbox').prop('checked', false).prop('disabled', true).prop('indeterminate', false);
                    $('.cc-role-group').css('opacity', '0.5');
                    $('#select-all-recipients').prop('checked', false).prop('disabled', true).prop('indeterminate', false);
                } else {
                    $('.target-checkbox').prop('disabled', false);
                    $('.cc-role-checkbox').prop('disabled', false);
                    $('.cc-role-group').css('opacity', '1');
                    $('#select-all-recipients').prop('disabled', false);
                }
            });
        });
        </script>
        <?php
    }

    private function render_reviews_tab() {
        $reviews_enable         = get_option( 'cc_reviews_enable', 'no' );
        $reviews_discussion     = get_option( 'cc_reviews_show_discussion', '1' );
        $reviews_min_length     = get_option( 'cc_reviews_min_length', '10' );
        $reviews_disable_upload = get_option( 'cc_reviews_disable_upload', '0' );
        $reviews_max_images     = get_option( 'cc_reviews_max_images', '3' );
        $reviews_img_size       = get_option( 'cc_reviews_img_size', '512000' );
        $reviews_verified_label = get_option( 'cc_reviews_verified_label', '' );
        $reviews_hook           = get_option( 'cc_reviews_hook', 'woocommerce_after_single_product_summary' );
        $reviews_hook_priority  = get_option( 'cc_reviews_hook_priority', '15' );
        $reviews_layout         = get_option( 'cc_reviews_layout', 'list' );
        $reviews_cols           = get_option( 'cc_reviews_cols', '2' );
        $discussion_layout      = get_option( 'cc_discussion_layout', 'list' );
        $discussion_cols        = get_option( 'cc_discussion_cols', '2' );
        $layout_switcher        = get_option( 'cc_reviews_layout_switcher', '1' );

        $hook_options = array(
            'woocommerce_after_single_product_summary' => 'Sau mô tả sản phẩm (mặc định)',
            'woocommerce_after_single_product'         => 'Cuối khối sản phẩm',
            'woocommerce_single_product_summary'       => 'Trong summary (cùng giá/nút mua)',
        );
        ?>
        <div class="cc-section-header">
            <h2>⭐ Đánh giá & bình luận sản phẩm</h2>
            <p>Giao diện đánh giá. <strong>Chỉ khách đã mua</strong> (đăng nhập) mới được gửi đánh giá sao.</p>
        </div>

        <form method="post" action="options.php">
            <?php settings_fields( 'cc_reviews_settings_group' ); ?>

            <div class="cc-card">
                <div class="cc-card-header">
                    <h3>⚙️ Bật / tắt</h3>
                </div>
                <div class="cc-card-body">
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Kích hoạt module</strong>
                            <span>Hiển thị block đánh giá trên trang chi tiết sản phẩm</span>
                        </div>
                        <div class="cc-settings-control">
                            <label class="cc-toggle">
                                <input type="checkbox" name="cc_reviews_enable" value="yes" <?php checked( $reviews_enable, 'yes' ); ?>>
                                <span class="cc-toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Khu vực thảo luận</strong>
                            <span>Bình luận Q&A dưới đánh giá (không bắt buộc đã mua)</span>
                        </div>
                        <div class="cc-settings-control">
                            <label class="cc-toggle">
                                <input type="checkbox" name="cc_reviews_show_discussion" value="1" <?php checked( $reviews_discussion, '1' ); ?>>
                                <span class="cc-toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="cc-card">
                <div class="cc-card-header">
                    <h3>📐 Kiểu hiển thị bình luận</h3>
                </div>
                <div class="cc-card-body">
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Đánh giá sản phẩm</strong>
                            <span>Danh sách / lưới / masonry</span>
                        </div>
                        <div class="cc-settings-control">
                            <select name="cc_reviews_layout" class="cc-input" style="max-width: 160px;">
                                <option value="list" <?php selected( $reviews_layout, 'list' ); ?>><?php esc_html_e( 'Danh sách', 'custom-checkout' ); ?></option>
                                <option value="grid" <?php selected( $reviews_layout, 'grid' ); ?>><?php esc_html_e( 'Lưới', 'custom-checkout' ); ?></option>
                                <option value="masonry" <?php selected( $reviews_layout, 'masonry' ); ?>><?php esc_html_e( 'Masonry', 'custom-checkout' ); ?></option>
                            </select>
                            <select name="cc_reviews_cols" class="cc-input" style="max-width: 100px; margin-left: 8px;">
                                <option value="2" <?php selected( $reviews_cols, '2' ); ?>>2 cột</option>
                                <option value="3" <?php selected( $reviews_cols, '3' ); ?>>3 cột</option>
                                <option value="4" <?php selected( $reviews_cols, '4' ); ?>>4 cột</option>
                            </select>
                        </div>
                    </div>
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Thảo luận (Q&A)</strong>
                            <span>Khu vực bình luận dưới đánh giá</span>
                        </div>
                        <div class="cc-settings-control">
                            <select name="cc_discussion_layout" class="cc-input" style="max-width: 160px;">
                                <option value="list" <?php selected( $discussion_layout, 'list' ); ?>><?php esc_html_e( 'Danh sách', 'custom-checkout' ); ?></option>
                                <option value="grid" <?php selected( $discussion_layout, 'grid' ); ?>><?php esc_html_e( 'Lưới', 'custom-checkout' ); ?></option>
                                <option value="masonry" <?php selected( $discussion_layout, 'masonry' ); ?>><?php esc_html_e( 'Masonry', 'custom-checkout' ); ?></option>
                            </select>
                            <select name="cc_discussion_cols" class="cc-input" style="max-width: 100px; margin-left: 8px;">
                                <option value="2" <?php selected( $discussion_cols, '2' ); ?>>2 cột</option>
                                <option value="3" <?php selected( $discussion_cols, '3' ); ?>>3 cột</option>
                                <option value="4" <?php selected( $discussion_cols, '4' ); ?>>4 cột</option>
                            </select>
                        </div>
                    </div>
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Nút đổi layout trên trang</strong>
                            <span>Khách tự chuyển danh sách / lưới / masonry</span>
                        </div>
                        <div class="cc-settings-control">
                            <label class="cc-toggle">
                                <input type="checkbox" name="cc_reviews_layout_switcher" value="1" <?php checked( $layout_switcher, '1' ); ?>>
                                <span class="cc-toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="cc-card">
                <div class="cc-card-header">
                    <h3>📍 Vị trí hiển thị</h3>
                </div>
                <div class="cc-card-body">
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Hook WooCommerce</strong>
                            <span>Tab đánh giá mặc định sẽ bị ẩn khi module bật</span>
                        </div>
                        <div class="cc-settings-control">
                            <select name="cc_reviews_hook" class="cc-input" style="max-width: 420px;">
                                <?php foreach ( $hook_options as $hook => $label ) : ?>
                                    <option value="<?php echo esc_attr( $hook ); ?>" <?php selected( $reviews_hook, $hook ); ?>><?php echo esc_html( $label ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Thứ tự ưu tiên</strong>
                            <span>Số càng cao càng hiển thị sau (mặc định 15)</span>
                        </div>
                        <div class="cc-settings-control">
                            <input type="number" name="cc_reviews_hook_priority" value="<?php echo esc_attr( $reviews_hook_priority ); ?>" class="cc-input" min="1" max="999" style="width: 100px;">
                        </div>
                    </div>
                </div>
            </div>

            <div class="cc-card">
                <div class="cc-card-header">
                    <h3>✍️ Nội dung đánh giá</h3>
                </div>
                <div class="cc-card-body">
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Độ dài tối thiểu</strong>
                            <span>Số ký tự (không tính khoảng trắng)</span>
                        </div>
                        <div class="cc-settings-control">
                            <input type="number" name="cc_reviews_min_length" value="<?php echo esc_attr( $reviews_min_length ); ?>" class="cc-input" min="1" style="width: 100px;">
                        </div>
                    </div>
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Nhãn xác minh đã mua</strong>
                            <span>Để trống = &quot;Đã mua hàng&quot;</span>
                        </div>
                        <div class="cc-settings-control">
                            <input type="text" name="cc_reviews_verified_label" value="<?php echo esc_attr( $reviews_verified_label ); ?>" class="cc-input" style="max-width: 360px;">
                        </div>
                    </div>
                </div>
            </div>

            <div class="cc-card">
                <div class="cc-card-header">
                    <h3>🖼️ Ảnh đính kèm</h3>
                </div>
                <div class="cc-card-body">
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Tắt upload ảnh</strong>
                        </div>
                        <div class="cc-settings-control">
                            <label class="cc-toggle">
                                <input type="checkbox" name="cc_reviews_disable_upload" value="1" <?php checked( $reviews_disable_upload, '1' ); ?>>
                                <span class="cc-toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Số ảnh tối đa</strong>
                        </div>
                        <div class="cc-settings-control">
                            <input type="number" name="cc_reviews_max_images" value="<?php echo esc_attr( $reviews_max_images ); ?>" class="cc-input" min="1" max="10" style="width: 100px;">
                        </div>
                    </div>
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Dung lượng tối đa / ảnh</strong>
                            <span>Đơn vị byte (512000 ≈ 500KB)</span>
                        </div>
                        <div class="cc-settings-control">
                            <input type="number" name="cc_reviews_img_size" value="<?php echo esc_attr( $reviews_img_size ); ?>" class="cc-input" min="100000" style="width: 140px;">
                        </div>
                    </div>
                </div>
            </div>

            <div class="cc-submit-zone">
                <button type="submit" class="cc-button cc-button-primary"><?php esc_html_e( 'Lưu cài đặt đánh giá', 'custom-checkout' ); ?></button>
            </div>
        </form>
        <?php
    }

    private function render_integrations_tab() {
        $tg_enable = get_option( 'cc_telegram_enable', 'no' );
        $tg_token  = get_option( 'cc_telegram_bot_token', '' );
        $tg_chat   = get_option( 'cc_telegram_chat_id', '' );
        ?>
        <div class="cc-section-header">
            <h2>🔗 Tích hợp</h2>
            <p>Nhận thông báo Telegram khi có đơn hàng mới.</p>
        </div>

        <form method="post" action="options.php">
            <?php settings_fields( 'cc_integrations_settings_group' ); ?>

            <div class="cc-card">
                <div class="cc-card-header">
                    <h3>✈️ Telegram — đơn hàng mới</h3>
                </div>
                <div class="cc-card-body">
                    <p style="color:#64748b; margin-top:0;">Tạo bot qua <a href="https://t.me/BotFather" target="_blank" rel="noopener">@BotFather</a>, lấy <strong>Bot Token</strong>. Chat ID: gửi tin cho bot rồi mở <code>https://api.telegram.org/bot&lt;TOKEN&gt;/getUpdates</code> để xem <code>chat.id</code> (nhóm/channel dùng ID âm).</p>
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Bật thông báo Telegram</strong>
                        </div>
                        <div class="cc-settings-control">
                            <label class="cc-toggle">
                                <input type="checkbox" name="cc_telegram_enable" value="yes" <?php checked( $tg_enable, 'yes' ); ?>>
                                <span class="cc-toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Bot Token</strong>
                        </div>
                        <div class="cc-settings-control">
                            <input type="text" name="cc_telegram_bot_token" value="<?php echo esc_attr( $tg_token ); ?>" class="cc-input" style="max-width: 480px;" autocomplete="off" placeholder="123456789:AAH...">
                        </div>
                    </div>
                    <div class="cc-settings-row">
                        <div class="cc-settings-label">
                            <strong>Chat ID</strong>
                        </div>
                        <div class="cc-settings-control">
                            <input type="text" name="cc_telegram_chat_id" value="<?php echo esc_attr( $tg_chat ); ?>" class="cc-input" style="max-width: 240px;" placeholder="-1001234567890">
                            <button type="button" id="cc-telegram-test-btn" class="cc-button cc-button-secondary" style="margin-left: 12px;">Gửi thử</button>
                            <span id="cc-telegram-test-result" style="margin-left: 8px;"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="cc-submit-zone">
                <button type="submit" class="cc-button cc-button-primary"><?php esc_html_e( 'Lưu tích hợp', 'custom-checkout' ); ?></button>
            </div>
        </form>
        <?php
    }
}
