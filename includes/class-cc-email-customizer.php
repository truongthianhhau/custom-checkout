<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CC_Email_Customizer {

    /** @var bool */
    private static $hooks_registered = false;

    /** @var array<string, true> */
    private static $vat_extra_rendered = array();

    public function __construct() {
        if ( self::$hooks_registered ) {
            return;
        }
        self::$hooks_registered = true;

        add_filter( 'woocommerce_email_styles', array( $this, 'add_custom_email_styles' ), 20 );
        add_filter( 'option_woocommerce_email_header_image', array( $this, 'custom_email_header_image' ) );
        add_filter( 'woocommerce_email_footer_text', array( $this, 'custom_email_footer_text' ) );
        add_filter( 'woocommerce_locate_template', array( $this, 'locate_email_template' ), 99, 3 );
        
        // Product images in order table
        add_filter( 'woocommerce_email_order_items_args', array( $this, 'enable_product_images' ) );

        add_action( 'woocommerce_email_header', array( $this, 'mark_email_context' ), 1 );
        add_action( 'woocommerce_email_before_order_table', array( $this, 'mark_email_context' ), 1 );
        add_action( 'woocommerce_email_footer', array( $this, 'unmark_email_context' ), 999 );
        add_action( 'woocommerce_email_after_order_table', array( $this, 'unmark_email_context' ), 999 );
        
        // Cross-sells
        add_action( 'woocommerce_email_after_order_table', array( $this, 'add_cross_sells' ), 10, 4 );

        add_filter( 'woocommerce_order_item_thumbnail', array( $this, 'fix_order_item_thumbnail' ), 999, 2 );
        add_filter( 'woocommerce_order_item_name', array( $this, 'email_order_item_name' ), 99, 3 );
        add_filter( 'woocommerce_get_order_item_totals', array( $this, 'fix_order_item_totals' ), 30, 3 );
        add_filter( 'woocommerce_order_formatted_line_subtotal', array( $this, 'format_line_subtotal_for_email' ), 30, 3 );
        add_action( 'woocommerce_email_after_order_table', array( $this, 'render_vat_invoice_block' ), 6, 4 );
        
        // Optionally override the base color if set in our settings
        add_filter( 'pre_option_woocommerce_email_base_color', array( $this, 'override_email_base_color' ) );
        add_filter( 'pre_option_woocommerce_email_background_color', array( $this, 'override_email_bg_color' ) );
    }

    public function locate_email_template( $template, $template_name, $template_path ) {
        if ( in_array( $template_name, array( 'emails/email-header.php', 'emails/email-order-items.php', 'emails/email-addresses.php' ) ) ) {
            $plugin_template = CC_PLUGIN_DIR . 'templates/' . $template_name;
            if ( file_exists( $plugin_template ) ) {
                return $plugin_template;
            }
        }
        return $template;
    }

    public function add_custom_email_styles( $css ) {
        $primary_color = get_option( 'cc_email_base_color', get_option( 'cc_primary_color', '#1e293b' ) );
        $text_color = get_option( 'cc_email_text_color', '#636363' );
        
        $custom_css = "
            #cc_custom_top_bar {
                background-color: {$primary_color} !important;
                border-radius: 8px 8px 0 0 !important;
            }
            #header_wrapper {
                background-color: #ffffff !important;
                padding: 36px 48px;
                display: block;
            }
            #header_wrapper h1 {
                color: #202020 !important;
                font-family: 'Helvetica Neue', Helvetica, Roboto, Arial, sans-serif;
                font-size: 30px;
                font-weight: 600;
                line-height: 150%;
                margin: 0;
                text-align: center;
                text-shadow: none;
            }
            #template_container {
                box-shadow: 0 1px 4px rgba(0,0,0,0.1) !important;
                border: none !important;
                border-radius: 8px !important;
                overflow: hidden;
            }
            #body_content_inner_cell {
                padding: 20px !important;
            }
            #body_content_inner {
                color: {$text_color};
                font-family: 'Helvetica Neue', Helvetica, Roboto, Arial, sans-serif;
                font-size: 14px;
                line-height: 150%;
                text-align: left;
            }
            .td {
                color: {$text_color};
                border: none !important;
                border-bottom: 1px solid #f1f5f9 !important;
                vertical-align: middle;
                padding: 16px !important;
            }
            table.td {
                border-collapse: collapse;
            }
            .address {
                padding: 16px;
                color: {$text_color};
                border: 1px solid #e5e5e5 !important;
                border-radius: 8px !important;
                display: block;
                margin-top: 10px;
            }
            #addresses td {
                padding: 0 10px !important;
            }
            #addresses td:first-child {
                padding-left: 0 !important;
            }
            #addresses td:last-child {
                padding-right: 0 !important;
            }
            
            /* Cross Sell Styling */
            .cc-cross-sell-wrapper {
                margin-top: 40px;
                padding-top: 30px;
                border-top: 2px dashed #e2e8f0;
                text-align: center;
            }
            .cc-cross-sell-title {
                font-size: 20px;
                color: #202020;
                margin-bottom: 20px;
                font-weight: 600;
            }
            .cc-cross-sell-grid {
                width: 100%;
            }
            .cc-cross-sell-item {
                display: block;
                width: 100%;
                vertical-align: top;
                margin: 0 auto;
                text-align: left;
                background: #f8fafc;
                border-radius: 8px;
                padding: 12px;
                box-sizing: border-box;
            }
            .cc-cross-sell-item img {
                width: 100%;
                height: auto;
                border-radius: 6px;
                margin-bottom: 12px;
            }
            .cc-cross-sell-name {
                font-size: 13px;
                color: #202020;
                margin-bottom: 8px;
                line-height: 1.4em;
                height: 2.8em;
                font-weight: 600;
                display: block;
                text-decoration: none;
                overflow: hidden;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
            }
            .cc-cross-sell-price {
                color: {$primary_color};
                font-size: 14px;
                font-weight: 700;
                margin-bottom: 12px;
            }
            .cc-cross-sell-btn {
                display: inline-block;
                background: {$primary_color};
                color: #fff !important;
                padding: 8px 16px;
                border-radius: 4px;
                text-decoration: none;
                font-size: 12px;
                font-weight: 600;
                text-align: center;
            }
            
            /* Social Icons */
            .cc-social-icons {
                text-align: center;
                margin-top: 20px;
                margin-bottom: 20px;
            }
            .cc-social-icon {
                display: inline-block;
                margin: 0 8px;
                text-decoration: none;
            }
            .cc-social-icon img {
                width: 32px;
                height: 32px;
                display: block;
                border: 0;
            }
        ";

        $user_custom_css = get_option( 'cc_email_custom_css', '' );
        
        return $css . $custom_css . $user_custom_css;
    }

    public function custom_email_header_image( $image ) {
        $logo_id = get_option( 'cc_email_logo', '' );
        if ( $logo_id ) {
            $logo_url = wp_get_attachment_url( $logo_id );
            if ( $logo_url ) {
                return $logo_url;
            }
        }
        return $image;
    }

    public function enable_product_images( $args ) {
        $args['show_image'] = true;
        $args['image_size'] = array( 60, 60 );
        return $args;
    }

    /**
     * Ảnh sản phẩm trong email: URL tuyệt đối, thuộc tính cố định (tránh lazy/srcset lỗi).
     *
     * @param string                $image
     * @param WC_Order_Item_Product $item
     * @return string
     */
    public function mark_email_context() {
        $GLOBALS['cc_wc_email_render'] = true;
    }

    public function unmark_email_context() {
        unset( $GLOBALS['cc_wc_email_render'] );
    }

    /**
     * HTML ảnh SP cho email (URL public HTTPS, dùng trực tiếp trong template).
     *
     * @param WC_Order_Item_Product $item
     * @param int                   $width
     * @param int                   $height
     * @return string
     */
    public static function get_order_item_image_html( $item, $width = 60, $height = 60 ) {
        $instance = new self();
        return $instance->build_order_item_image_html( $item, $width, $height );
    }

    /**
     * @param WC_Order_Item_Product $item
     * @param int                   $width
     * @param int                   $height
     * @return string
     */
    public function build_order_item_image_html( $item, $width = 60, $height = 60 ) {
        $product = $item->get_product();
        if ( ! $product ) {
            return '';
        }

        $image_id = $product->get_image_id();
        $url      = '';

        if ( $image_id ) {
            foreach ( array( 'woocommerce_thumbnail', 'thumbnail', 'medium', 'full' ) as $size ) {
                $try = wp_get_attachment_image_url( $image_id, $size );
                if ( $try ) {
                    $url = $try;
                    break;
                }
            }
        }

        if ( ! $url ) {
            $url = wc_placeholder_img_src( 'woocommerce_thumbnail' );
        }

        $url = $this->to_absolute_url( $url );
        if ( ! $url ) {
            return '';
        }

        return sprintf(
            '<img src="%s" alt="%s" width="%d" height="%d" border="0" style="display:block;width:%dpx;height:%dpx;border-radius:4px;" />',
            esc_url( $url ),
            esc_attr( wp_strip_all_tags( $item->get_name() ) ),
            (int) $width,
            (int) $height,
            (int) $width,
            (int) $height
        );
    }

    public function fix_order_item_thumbnail( $image, $item ) {
        if ( ! $this->is_email_thumbnail_context() ) {
            return $image;
        }

        $html = $this->build_order_item_image_html( $item, 60, 60 );
        return $html ? $html : $image;
    }

    private function is_email_thumbnail_context() {
        if ( ! empty( $GLOBALS['cc_wc_email_render'] ) ) {
            return true;
        }
        if ( $this->is_rendering_email() ) {
            return true;
        }

        $trace = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 15 );
        foreach ( $trace as $frame ) {
            if ( empty( $frame['file'] ) ) {
                continue;
            }
            if ( false !== strpos( $frame['file'], 'email-order-items.php' )
                || false !== strpos( $frame['file'], 'class-wc-emails.php' )
                || false !== strpos( $frame['file'], 'WC_Email' ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tên SP trong email: một dòng link, tránh trùng với alt ảnh / HTML theme.
     */
    public function email_order_item_name( $name, $item, $is_visible ) {
        if ( ! $this->is_rendering_email() ) {
            return $name;
        }

        $product_id = $item->get_variation_id() ? $item->get_variation_id() : $item->get_product_id();
        $url        = $product_id ? get_permalink( $product_id ) : '';
        $plain      = wp_strip_all_tags( $item->get_name() );

        if ( $url ) {
            return '<a href="' . esc_url( $url ) . '" style="color:inherit;text-decoration:none;font-weight:600;">' . esc_html( $plain ) . '</a>';
        }

        return esc_html( $plain );
    }

    /**
     * Sửa tổng đơn: bỏ &nbsp;, phí ship hiển thị Miễn phí / giá.
     *
     * @param array    $total_rows
     * @param WC_Order $order
     * @param string   $tax_display
     * @return array
     */
    public function fix_order_item_totals( $total_rows, $order, $tax_display ) {
        if ( ! $this->is_rendering_email() ) {
            return $total_rows;
        }

        foreach ( $total_rows as $key => $row ) {
            if ( ! empty( $row['value'] ) ) {
                $total_rows[ $key ]['value'] = $this->clean_price_html( $row['value'] );
            }
        }

        if ( isset( $total_rows['shipping'] ) ) {
            $shipping = (float) $order->get_shipping_total();
            if ( $shipping <= 0 ) {
                $total_rows['shipping']['value'] = esc_html__( 'Miễn phí', 'custom-checkout' );
            } else {
                $total_rows['shipping']['value'] = esc_html( CC_Telegram::format_money( $shipping ) );
            }
        }

        return $total_rows;
    }

    /**
     * Khối hóa đơn VAT + hình thức nhận hàng (email admin & khách).
     */
    public function render_vat_invoice_block( $order, $sent_to_admin, $plain_text, $email ) {
        if ( $plain_text || ! $order instanceof WC_Order ) {
            return;
        }

        $order_id  = $order->get_id();
        $email_key = 'email';
        if ( is_object( $email ) ) {
            if ( ! empty( $email->id ) ) {
                $email_key = (string) $email->id;
            } elseif ( method_exists( $email, 'get_id' ) ) {
                $email_key = (string) $email->get_id();
            }
        }
        $delivery = $order->get_meta( '_cc_delivery_type' );
        if ( 'nhan_cua_hang' === $delivery ) {
            $delivery_label = __( 'Nhận tại cửa hàng', 'custom-checkout' );
        } elseif ( $delivery ) {
            $delivery_label = __( 'Giao hàng', 'custom-checkout' );
        } else {
            $delivery_label = '';
        }

        $vat_enabled = ( 'yes' === $order->get_meta( '_cc_vat_enabled' ) );
        if ( ! $delivery_label && ! $vat_enabled ) {
            return;
        }

        $guard_key = $order_id . ':' . $email_key;
        if ( isset( self::$vat_extra_rendered[ $guard_key ] ) ) {
            return;
        }
        self::$vat_extra_rendered[ $guard_key ] = true;

        echo '<div class="cc-email-extra" style="margin:16px 0;padding:16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">';

        if ( $delivery_label ) {
            echo '<p style="margin:0 0 10px;"><strong>' . esc_html__( 'Hình thức', 'custom-checkout' ) . ':</strong> ' . esc_html( $delivery_label ) . '</p>';
        }

        if ( $vat_enabled ) {
            $company   = $order->get_meta( '_cc_vat_company' );
            $tax_id    = $order->get_meta( '_cc_vat_tax_id' );
            $address   = $order->get_meta( '_cc_vat_address' );
            $vat_email = $order->get_meta( '_cc_vat_email' );
            echo '<p style="margin:0 0 8px;font-weight:600;">' . esc_html__( 'Thông tin hóa đơn VAT', 'custom-checkout' ) . '</p>';
            echo '<p style="margin:0 0 4px;"><strong>' . esc_html__( 'Công ty', 'custom-checkout' ) . ':</strong> ' . esc_html( $company ?: '—' ) . '</p>';
            echo '<p style="margin:0 0 4px;"><strong>' . esc_html__( 'MST', 'custom-checkout' ) . ':</strong> ' . esc_html( $tax_id ?: '—' ) . '</p>';
            echo '<p style="margin:0 0 4px;"><strong>' . esc_html__( 'Địa chỉ công ty', 'custom-checkout' ) . ':</strong> ' . esc_html( $address ?: '—' ) . '</p>';
            echo '<p style="margin:0;"><strong>' . esc_html__( 'Email công ty', 'custom-checkout' ) . ':</strong> ' . esc_html( $vat_email ?: '—' ) . '</p>';
        }

        echo '</div>';
    }

    /**
     * @param string                $subtotal
     * @param WC_Order_Item_Product $item
     * @param WC_Order              $order
     * @return string
     */
    public function format_line_subtotal_for_email( $subtotal, $item, $order ) {
        if ( ! $this->is_rendering_email() ) {
            return $subtotal;
        }
        $total = (float) $item->get_total() + (float) $item->get_total_tax();
        return esc_html( CC_Telegram::format_money( $total ) );
    }

    private function is_rendering_email() {
        if ( did_action( 'woocommerce_email_header' ) && ! did_action( 'woocommerce_email_footer' ) ) {
            return true;
        }
        return (bool) apply_filters( 'cc_is_wc_email_context', false );
    }

    private function clean_price_html( $html ) {
        $text = wp_strip_all_tags( (string) $html );
        $text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $text = str_replace( array( "\xc2\xa0", '&nbsp;', '&#160;' ), ' ', $text );
        return trim( preg_replace( '/\s+/u', ' ', $text ) );
    }

    private function to_absolute_url( $url ) {
        if ( ! $url ) {
            return '';
        }
        if ( 0 === strpos( $url, '//' ) ) {
            $url = 'https:' . $url;
        } elseif ( 0 !== strpos( $url, 'http' ) ) {
            $url = home_url( $url );
        }

        if ( function_exists( 'set_url_scheme' ) ) {
            $url = set_url_scheme( $url, is_ssl() ? 'https' : 'https' );
        }

        return $url;
    }

    /**
     * wp_kses cho thẻ img trong email.
     *
     * @param string $html
     * @return string
     */
    public static function kses_email_img( $html ) {
        return wp_kses(
            $html,
            array(
                'img' => array(
                    'src'    => true,
                    'alt'    => true,
                    'width'  => true,
                    'height' => true,
                    'border' => true,
                    'style'  => true,
                    'class'  => true,
                ),
            )
        );
    }

    public function add_cross_sells( $order, $sent_to_admin, $plain_text, $email ) {
        if ( $plain_text || $sent_to_admin ) {
            return;
        }

        // Get 3 recent products
        $args = array(
            'limit' => 3,
            'status' => 'publish',
            'visibility' => 'catalog',
            'orderby' => 'date',
            'order' => 'DESC',
        );
        $products = wc_get_products( $args );

        if ( empty( $products ) ) {
            return;
        }

        echo '<div class="cc-cross-sell-wrapper">';
        echo '<h2 class="cc-cross-sell-title">Có Thể Bạn Cũng Thích</h2>';
        echo '<table class="cc-cross-sell-grid" border="0" cellpadding="0" cellspacing="0"><tr>';
        
        foreach ( $products as $product ) {
            $image_url = wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' );
            if ( ! $image_url ) {
                $image_url = wc_placeholder_img_src( 'woocommerce_thumbnail' );
            }
            $image_url = $this->to_absolute_url( $image_url );
            $product_url = $product->get_permalink();
            $price_html  = esc_html( CC_Telegram::format_money( $product->get_price() ) );
            
            echo '<td width="33%" align="center" valign="top" style="padding: 0 5px;">';
            echo '<div class="cc-cross-sell-item">';
            $cross_img = sprintf(
                '<img src="%s" alt="%s" width="150" height="150" border="0" style="display:block;width:100%%;max-width:150px;height:auto;border-radius:6px;margin-bottom:12px;" />',
                esc_url( $image_url ),
                esc_attr( $product->get_name() )
            );
            echo '<a href="' . esc_url( $product_url ) . '">' . self::kses_email_img( $cross_img ) . '</a>';
            echo '<a href="' . esc_url( $product_url ) . '" class="cc-cross-sell-name">' . esc_html( $product->get_name() ) . '</a>';
            echo '<div class="cc-cross-sell-price">' . $price_html . '</div>';
            echo '<a href="' . esc_url( $product_url ) . '" class="cc-cross-sell-btn">Xem chi tiết</a>';
            echo '</div>';
            echo '</td>';
        }
        
        echo '</tr></table>';
        echo '</div>';
    }

    public function custom_email_footer_text( $text ) {
        $footer_text = get_option( 'cc_email_footer_text', '' );
        if ( ! empty( $footer_text ) ) {
            $text = wp_kses_post( $footer_text );
        } else {
            $text = ''; // Clear default WooCommerce footer if empty
        }

        $fb = get_option( 'cc_email_social_fb', '' );
        $zl = get_option( 'cc_email_social_zl', '' );
        $yt = get_option( 'cc_email_social_yt', '' );

        $social_html = '';
        if ( $fb || $zl || $yt ) {
            $social_html .= '<div class="cc-social-icons">';
            if ( $fb ) {
                $social_html .= '<a href="' . esc_url( $fb ) . '" class="cc-social-icon" target="_blank"><img src="https://img.icons8.com/color/48/facebook-new.png" alt="Facebook" /></a>';
            }
            if ( $zl ) {
                $social_html .= '<a href="' . esc_url( $zl ) . '" class="cc-social-icon" target="_blank"><img src="https://img.icons8.com/color/48/zalo.png" alt="Zalo" /></a>';
            }
            if ( $yt ) {
                $social_html .= '<a href="' . esc_url( $yt ) . '" class="cc-social-icon" target="_blank"><img src="https://img.icons8.com/color/48/youtube-play.png" alt="YouTube" /></a>';
            }
            $social_html .= '</div>';
        }

        return $social_html . $text;
    }

    public function override_email_base_color( $value ) {
        $color = get_option( 'cc_email_base_color', '' );
        return ! empty( $color ) ? $color : $value;
    }

    public function override_email_bg_color( $value ) {
        $color = get_option( 'cc_email_bg_color', '' );
        return ! empty( $color ) ? $color : $value;
    }
}
