<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CC_Vietnam_Checkout {

    public function __construct() {
        // Set Vietnam states
        add_filter( 'woocommerce_states', array( $this, 'vietnam_states' ) );

        // Modify checkout fields
        add_filter( 'woocommerce_checkout_fields', array( $this, 'modify_checkout_fields' ), 9999 );

        // Localize script data
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ), 20 );

        // AJAX handlers
        add_action( 'wp_ajax_cc_load_vietnam_wards_by_province', array( $this, 'load_wards_by_province' ) );
        add_action( 'wp_ajax_nopriv_cc_load_vietnam_wards_by_province', array( $this, 'load_wards_by_province' ) );
        add_action( 'wp_ajax_cc_update_checkout_qty', array( $this, 'update_checkout_qty' ) );
        add_action( 'wp_ajax_nopriv_cc_update_checkout_qty', array( $this, 'update_checkout_qty' ) );
        add_action( 'wp_ajax_cc_remove_checkout_item', array( $this, 'remove_checkout_item' ) );
        add_action( 'wp_ajax_nopriv_cc_remove_checkout_item', array( $this, 'remove_checkout_item' ) );
        
        // Address formats & mapping
        add_filter( 'woocommerce_localisation_address_formats', array( $this, 'address_formats' ) );
        add_filter( 'woocommerce_formatted_address_replacements', array( $this, 'formatted_address_replacements' ), 10, 2 );
        add_filter( 'woocommerce_order_formatted_billing_address', array( $this, 'format_billing_address' ), 10, 2 );
        add_filter( 'woocommerce_order_formatted_shipping_address', array( $this, 'format_shipping_address' ), 10, 2 );
        
        // User profile address mapping
        add_filter( 'woocommerce_my_account_my_address_formatted_address', array( $this, 'format_my_account_address' ), 10, 3 );

        // Cart item thumbnail and custom info in checkout - added dynamically
        add_action( 'woocommerce_checkout_order_review', array( $this, 'add_checkout_item_filters' ), 9 );
        add_action( 'woocommerce_checkout_order_review', array( $this, 'remove_checkout_item_filters' ), 11 );
        
        // Also needed during AJAX update order review
        add_action( 'woocommerce_checkout_update_order_review', array( $this, 'add_checkout_item_filters' ) );
        
        add_filter( 'woocommerce_checkout_cart_item_quantity', '__return_empty_string' );

        // Checkout processing for pickup
        add_action( 'woocommerce_checkout_process', array( $this, 'process_pickup_selection' ) );
        add_action( 'woocommerce_after_checkout_validation', array( $this, 'after_checkout_validation' ), 10, 2 );
        add_action( 'woocommerce_checkout_create_order', array( $this, 'save_custom_fields_to_order' ), 10, 2 );
        
        // Admin View
        add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'display_vat_info_admin' ), 10, 1 );

        // Force render VAT fields if template misses them
        add_action( 'woocommerce_after_checkout_billing_form', array( $this, 'render_vat_hidden_fields' ) );

        // Custom BACS Description
        add_filter( 'woocommerce_gateway_description', array( $this, 'custom_bacs_description' ), 10, 2 );

        // Dynamic Branding CSS
        add_action( 'wp_head', array( $this, 'inject_branding_css' ) );

        // Dynamic QR code for BACS on Thank You page
        add_action( 'woocommerce_thankyou_bacs', array( $this, 'display_bacs_qr_details' ), 20 );
    }

    public function add_checkout_item_filters() {
        add_filter( 'woocommerce_cart_item_name', array( $this, 'add_checkout_item_thumbnail' ), 99, 3 );
    }

    public function remove_checkout_item_filters() {
        remove_filter( 'woocommerce_cart_item_name', array( $this, 'add_checkout_item_thumbnail' ), 99 );
    }

    public function add_checkout_item_thumbnail( $item_name, $cart_item, $cart_item_key ) {
        if ( ! is_checkout() && ! is_ajax() ) {
            return $item_name;
        }

        $_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
        if ( ! is_object( $_product ) || ! method_exists( $_product, 'get_image' ) ) {
            return $item_name;
        }

        $thumbnail = $_product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'eager', 'class' => 'cc-thumbnail-img' ) );
        if ( ! $thumbnail ) {
            $thumbnail = wc_placeholder_img( 'woocommerce_thumbnail' );
        }
        
        // Force eager loading and strip lazy attributes for instant display
        $thumbnail = str_replace( 'loading="lazy"', 'loading="eager" fetchpriority="high"', $thumbnail );
        
        $quantity = $cart_item['quantity'];
        $price = method_exists( WC()->cart, 'get_product_price' ) ? WC()->cart->get_product_price( $_product ) : '';

        $item_html = '<span class="cc-item-img">' . $thumbnail . '</span>' .
                     '<span class="cc-item-name">' . $item_name . '</span>' .
                     '<span class="cc-item-unit-price" style="display:none" data-price="' . esc_attr( strip_tags( $price ) ) . '">' . $price . '</span>' .
                     '<span class="cc-item-qty-data" style="display:none" data-qty="' . esc_attr( $quantity ) . '" data-key="' . esc_attr( $cart_item_key ) . '">' . $quantity . '</span>' .
                     '<div class="cc-checkout-item-actions" style="display:none">' .
                        '<div class="cc-checkout-qty-picker">' .
                             '<button type="button" class="cc-qty-btn cc-qty-minus" data-key="' . esc_attr( $cart_item_key ) . '">-</button>' .
                             '<span class="cc-qty-input">' . esc_html( $quantity ) . '</span>' .
                             '<button type="button" class="cc-qty-btn cc-qty-plus" data-key="' . esc_attr( $cart_item_key ) . '">+</button>' .
                        '</div>' .
                        '<button type="button" class="cc-item-remove" data-key="' . esc_attr( $cart_item_key ) . '" title="' . esc_attr__( 'Xóa', 'custom-checkout' ) . '">' .
                        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' .
                        '<polyline points="3 6 5 6 21 6"></polyline>' .
                        '<path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>' .
                        '<line x1="10" y1="11" x2="10" y2="17"></line>' .
                        '<line x1="14" y1="11" x2="14" y2="17"></line>' .
                        '</svg>' .
                        '</button>' .
                     '</div>';

        return $item_html;
    }

    public function vietnam_states( $states ) {
        require CC_PLUGIN_DIR . 'includes/data/cities/tinh_thanhpho.php';
        $states['VN'] = apply_filters( 'cc_vietnam_states', $tinh_thanhpho );
        return $states;
    }

    public function address_formats( $formats ) {
        // Revert to standard VN format but keep it simple
        $formats['VN'] = "{name}\n{address_1}";
        return $formats;
    }

    public function modify_checkout_fields( $fields ) {
        if ( function_exists( 'cc_is_builder_editor' ) && cc_is_builder_editor() ) {
            return $fields;
        }

        WC()->customer->set_shipping_country('VN');
        WC()->customer->set_billing_country('VN');

        require CC_PLUGIN_DIR . 'includes/data/cities/tinh_thanhpho.php';

        $types = array( 'billing', 'shipping' );
        foreach ( $types as $type ) {
            $current_state = WC()->checkout() ? WC()->checkout()->get_value( $type . '_state' ) : '';

            // Load wards - indexed format: $quan_huyen['PROVINCE'] = ['ward_code' => 'Ward Name']
            $ward_options = array( '' => __( 'Chọn Xã/Phường', 'custom-checkout' ) );
            if ( $current_state ) {
                require CC_PLUGIN_DIR . 'includes/data/cities/quan_huyen.php';
                if ( isset( $quan_huyen[ $current_state ] ) && is_array( $quan_huyen[ $current_state ] ) ) {
                    foreach ( $quan_huyen[ $current_state ] as $maqh => $name ) {
                        $ward_options[ (string) $maqh ] = $name;
                    }
                    asort( $ward_options );
                }
            }

            // Province / State
            $fields[$type][$type . '_state'] = array(
                'label'       => __( 'Tỉnh/Thành phố', 'custom-checkout' ),
                'required'    => true,
                'type'        => 'select',
                'class'       => array( 'form-row-first', 'address-field', 'update_totals_on_change' ),
                'placeholder' => __( 'Tỉnh/Thành phố', 'custom-checkout' ),
                'options'     => array( '' => __( 'Tỉnh/Thành phố', 'custom-checkout' ) ) + apply_filters( 'cc_vietnam_states', $tinh_thanhpho ),
                'priority'    => 40
            );

            // Ward / City field (Xã/Phường) — stored in billing_city
            $fields[$type][$type . '_city'] = array(
                'label'       => __( 'Xã/Phường', 'custom-checkout' ),
                'placeholder' => __( 'Chọn Xã/Phường', 'custom-checkout' ),
                'required'    => true,
                'type'        => 'select',
                'class'       => array( 'form-row-wide', 'cc-address-field' ),
                'clear'       => true,
                'priority'    => 50,
                'options'     => $ward_options,
            );

            // Removing Address 2 (Optional: keep if you want 3 levels)
            /*
            if ( isset( $fields[$type][$type . '_address_2'] ) ) {
                unset( $fields[$type][$type . '_address_2'] );
            }
            */

            // Address 1 / Specific Address
            $fields[$type][$type . '_address_1']['label']       = __( 'Địa chỉ cụ thể', 'custom-checkout' );
            $fields[$type][$type . '_address_1']['placeholder'] = __( 'Địa chỉ cụ thể (Số nhà, tên đường)', 'custom-checkout' );
            $fields[$type][$type . '_address_1']['class']       = array( 'form-row-wide', 'address-field' );
            $fields[$type][$type . '_address_1']['priority']    = 60;

            // User Info Placeholders
            if ( isset( $fields[$type][$type . '_first_name'] ) ) {
                $fields[$type][$type . '_first_name']['placeholder'] = __( 'Họ và tên *', 'custom-checkout' );
            }
            if ( isset( $fields[$type][$type . '_phone'] ) ) {
                $fields[$type][$type . '_phone']['placeholder'] = __( 'Số điện thoại *', 'custom-checkout' );
            }
            if ( isset( $fields[$type][$type . '_email'] ) ) {
                $optional_email = get_option( 'cc_optional_email', 'no' );
                $placeholder = ( 'yes' === $optional_email ) ? __( 'Địa chỉ Email', 'custom-checkout' ) : __( 'Địa chỉ Email *', 'custom-checkout' );
                $fields[$type][$type . '_email']['placeholder'] = $placeholder;
            }
            if ( isset( $fields[$type][$type . '_last_name'] ) ) {
                unset( $fields[$type][$type . '_last_name'] );
            }
             if ( isset( $fields[$type][$type . '_country'] ) ) {
                $fields[$type][$type . '_country']['type'] = 'hidden';
                $fields[$type][$type . '_country']['default'] = 'VN';
            }
            if ( isset( $fields[$type][$type . '_postcode'] ) ) {
                unset( $fields[$type][$type . '_postcode'] );
            }
        }

        // Add VAT Invoice fields to billing
        $fields['billing']['cc_vat_checkbox'] = array(
            'type'        => 'checkbox',
            'label'       => __( 'Xuất hóa đơn VAT', 'custom-checkout' ),
            'required'    => false,
            'class'       => array( 'form-row-wide', 'cc-vat-toggle' ),
            'priority'    => 100,
        );

        $fields['billing']['cc_vat_company'] = array(
            'type'        => 'text',
            'label'       => __( 'Tên công ty', 'custom-checkout' ),
            'placeholder' => __( 'Tên công ty viết trên hóa đơn', 'custom-checkout' ),
            'required'    => false,
            'class'       => array( 'form-row-wide', 'cc-vat-field' ),
            'priority'    => 110,
        );

        $fields['billing']['cc_vat_tax_id'] = array(
            'type'        => 'text',
            'label'       => __( 'Mã số thuế', 'custom-checkout' ),
            'placeholder' => __( 'Mã số thuế công ty', 'custom-checkout' ),
            'required'    => false,
            'class'       => array( 'form-row-wide', 'cc-vat-field' ),
            'priority'    => 120,
        );

        $fields['billing']['cc_vat_address'] = array(
            'type'        => 'text',
            'label'       => __( 'Địa chỉ công ty', 'custom-checkout' ),
            'placeholder' => __( 'Địa chỉ công ty trên hóa đơn', 'custom-checkout' ),
            'required'    => false,
            'class'       => array( 'form-row-wide', 'cc-vat-field' ),
            'priority'    => 130,
        );

        $fields['billing']['cc_vat_email'] = array(
            'type'        => 'email',
            'label'       => __( 'Email nhận hóa đơn', 'custom-checkout' ),
            'placeholder' => __( 'Email nhận hóa đơn điện tử', 'custom-checkout' ),
            'required'    => false,
            'class'       => array( 'form-row-wide', 'cc-vat-field' ),
            'priority'    => 140,
        );

        return $fields;
        // Script enqueuing is handled in the respective classes.
    }

    public function enqueue_scripts() {
        if ( is_checkout() ) {
            $css_path = CC_PLUGIN_DIR . 'assets/css/checkout-frontend.css';
            $js_path  = CC_PLUGIN_DIR . 'assets/js/checkout-frontend.js';
            
            $css_ver = file_exists( $css_path ) ? filemtime( $css_path ) : CC_VERSION;
            $js_ver  = file_exists( $js_path ) ? filemtime( $js_path ) : CC_VERSION;

            wp_enqueue_style( 'cc-checkout-style', CC_PLUGIN_URL . 'assets/css/checkout-frontend.css', array(), $css_ver );
            wp_enqueue_script( 'cc-checkout-script', CC_PLUGIN_URL . 'assets/js/checkout-frontend.js', array( 'jquery' ), $js_ver, true );
            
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

            // If store_list is still empty, try to use the old single store address
            if ( empty( $store_list ) ) {
                $old_store_address = get_option( 'cc_store_address', '' );
                if ( ! empty( $old_store_address ) ) {
                    $store_list[] = array(
                        'name'    => 'Showroom',
                        'address' => $old_store_address,
                        'hotline' => ''
                    );
                }
            }

            $layout_raw = get_option( 'cc_checkout_layout', '' );
            $layout = !empty( $layout_raw ) ? ( is_array( $layout_raw ) ? $layout_raw : json_decode( $layout_raw, true ) ) : array();

            $delivery_type = 'giao_hang';
            if ( function_exists( 'WC' ) && WC()->session ) {
                $delivery_type = WC()->session->get( 'cc_delivery_type', 'giao_hang' );
            }

            wp_localize_script( 'cc-checkout-script', 'cc_params', array(
                'ajax_url'        => admin_url( 'admin-ajax.php' ),
                'store_address'   => get_option( 'cc_store_address', '' ),
                'store_list'      => $store_list,
                'checkout_layout' => $layout,
                'i18n_ward'       => __( 'Chọn Xã/Phường', 'custom-checkout' ),
                'delivery_type'   => $delivery_type,
            ) );
        }
    }

    public function load_wards_by_province() {
        $matp = isset( $_POST['matp'] ) ? sanitize_text_field( wp_unslash( $_POST['matp'] ) ) : '';
        if ( ! empty( $matp ) ) {
            require CC_PLUGIN_DIR . 'includes/data/cities/quan_huyen.php';

            $results = array();
            // Indexed format: $quan_huyen['PROVINCE'] = ['ward_code' => 'Ward Name']
            if ( isset( $quan_huyen[ $matp ] ) && is_array( $quan_huyen[ $matp ] ) ) {
                foreach ( $quan_huyen[ $matp ] as $maqh => $name ) {
                    $results[] = array( 'id' => (string) $maqh, 'text' => $name );
                }
            }

            usort( $results, function( $a, $b ) {
                return strcmp( $a['text'], $b['text'] );
            } );

            wp_send_json_success( $results );
        }

        wp_send_json_error();
    }

    public function update_checkout_qty() {
        $cart_item_key = isset( $_POST['cart_item_key'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ) ) : '';
        $quantity = isset( $_POST['quantity'] ) ? intval( $_POST['quantity'] ) : 0;

        if ( $cart_item_key && $quantity >= 0 ) {
            if ( $quantity === 0 ) {
                WC()->cart->remove_cart_item( $cart_item_key );
            } else {
                WC()->cart->set_quantity( $cart_item_key, $quantity );
            }
            WC()->cart->calculate_totals();
            WC()->cart->set_session();
            wp_send_json_success();
        }
        wp_send_json_error();
    }

    public function remove_checkout_item() {
        $cart_item_key = isset( $_POST['cart_item_key'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ) ) : '';

        if ( $cart_item_key ) {
            WC()->cart->remove_cart_item( $cart_item_key );
            wp_send_json_success();
        }
        wp_send_json_error();
    }

    // Format billing
    public function format_billing_address( $args, $order ) {
        if ( ! $args ) return '';
        
        $delivery_type = $order->get_meta( '_cc_delivery_type' );
        if ( $delivery_type === 'nhan_cua_hang' ) {
            $store_address = get_option( 'cc_store_address', '' );
            if ( ! empty( $store_address ) ) {
                $args['address_1'] = $store_address;
                $args['city']      = '';
                $args['state']     = '';
                $args['postcode']  = '';
                $args['company']   = '';
                return $args;
            }
        }

        $state = $this->get_name_city( $order->get_billing_state() );
        $ward  = $this->get_name_ward( $order->get_billing_city() );
        $addr1 = $order->get_billing_address_1();
        $phone = $order->get_billing_phone();
        $email = $order->get_billing_email();

        // Use plain text labels as HTML might be escaped in the address block
        $args['first_name'] = 'Họ và tên: ' . $order->get_billing_first_name();
        $args['last_name']  = '';
        
        $full_address = $addr1;
        if ( $ward ) $full_address .= ', ' . $ward;
        if ( $state ) $full_address .= ', ' . $state;
        
        // Append phone and email directly to the address block
        $address_block = 'Địa chỉ: ' . $full_address;
        if ( $phone ) $address_block .= "\n" . 'Số điện thoại: ' . $phone;
        if ( $email ) $address_block .= "\n" . 'Email: ' . $email;

        $args['address_1'] = $address_block;
        
        // Clear other fields
        $args['city']     = '';
        $args['state']    = '';
        $args['postcode'] = '';
        $args['company']  = '';
        $args['country']  = '';

        return $args;
    }

    // Format shipping
    public function format_shipping_address( $args, $order ) {
        if ( ! $args ) return '';

        $delivery_type = $order->get_meta( '_cc_delivery_type' );
        if ( $delivery_type === 'nhan_cua_hang' ) {
            $store_address = get_option( 'cc_store_address', '' );
            if ( ! empty( $store_address ) ) {
                $args['address_1'] = $store_address;
                $args['city']      = '';
                $args['state']     = '';
                $args['postcode']  = '';
                $args['company']   = '';
                return $args;
            }
        }
        
        $state = $this->get_name_city( $order->get_shipping_state() );
        $ward  = $this->get_name_ward( $order->get_shipping_city() );
        $addr1 = $order->get_shipping_address_1();
        $phone = $order->get_billing_phone(); // Shipping phone fallback to billing
        $email = $order->get_billing_email();

        // Use plain text labels
        $args['first_name'] = 'Họ và tên: ' . $order->get_shipping_first_name();
        $args['last_name']  = '';
        
        $full_address = $addr1;
        if ( $ward ) $full_address .= ', ' . $ward;
        if ( $state ) $full_address .= ', ' . $state;

        $address_block = 'Địa chỉ: ' . $full_address;
        if ( $phone ) $address_block .= "\n" . 'Số điện thoại: ' . $phone;
        if ( $email ) $address_block .= "\n" . 'Email: ' . $email;

        $args['address_1'] = $address_block;
        
        // Clear other fields
        $args['city']     = '';
        $args['state']    = '';
        $args['postcode'] = '';
        $args['company']  = '';
        $args['country']  = '';

        return $args;
    }

    // Format My Account
    public function format_my_account_address( $args, $customer_id, $name ) {
        if ( ! $args ) return '';
        return $args;
    }

    // Helpers to get names
    public function formatted_address_replacements( $replacements, $args ) {
        // Replace {phone} and {email} with their actual values from args
        $replacements['{phone}'] = isset( $args['phone'] ) ? $args['phone'] : '';
        $replacements['{email}'] = isset( $args['email'] ) ? $args['email'] : '';
        return $replacements;
    }

    private function get_name_city( $id ) {
        if ( ! $id ) return '';
        require CC_PLUGIN_DIR . 'includes/data/cities/tinh_thanhpho.php';
        return isset( $tinh_thanhpho[ $id ] ) ? $tinh_thanhpho[ $id ] : $id;
    }

    private function get_name_ward( $id ) {
        if ( ! $id ) return '';
        require CC_PLUGIN_DIR . 'includes/data/cities/quan_huyen.php';
        // Indexed format: $quan_huyen['PROVINCE']['ward_code'] = 'Ward Name'
        foreach ( $quan_huyen as $province_wards ) {
            if ( is_array( $province_wards ) && isset( $province_wards[ $id ] ) ) {
                return $province_wards[ $id ];
            }
        }
        return $id;
    }

    public function process_pickup_selection() {
        if ( isset( $_POST['cc_delivery_type'] ) && $_POST['cc_delivery_type'] === 'nhan_cua_hang' ) {
            $store_address = '';
            
            $store_list = get_option( 'cc_store_list', array() );
            $store_index = isset( $_POST['cc_selected_store_index'] ) ? intval( $_POST['cc_selected_store_index'] ) : 0;
            
            if ( is_array( $store_list ) && isset( $store_list[$store_index] ) ) {
                $store_address = isset( $store_list[$store_index]['address'] ) ? $store_list[$store_index]['address'] : '';
            } elseif ( is_string( $store_list ) && ! empty( $store_list ) ) {
                // Backward compatibility for string format if not yet converted in settings
                $lines = explode( "\n", $store_list );
                if ( isset( $lines[$store_index] ) ) {
                    $parts = explode( '|', $lines[$store_index] );
                    $store_address = isset( $parts[1] ) ? trim( $parts[1] ) : '';
                }
            }
            
            if ( empty( $store_address ) ) {
                $store_address = get_option( 'cc_store_address', 'Địa chỉ showroom' );
            }

            WC()->session->set( 'cc_pickup_address', $store_address );
        }
    }

    public function after_checkout_validation( $data, $errors ) {
        if ( isset( $_POST['cc_delivery_type'] ) && $_POST['cc_delivery_type'] === 'nhan_cua_hang' ) {
            // No need to validate address if picking up
            $errors->remove('billing_state_required');
            $errors->remove('billing_city_required');
            $errors->remove('billing_address_1_required');
            $errors->remove('billing_ward_required');
            $errors->remove('shipping_state_required');
            $errors->remove('shipping_city_required');
            $errors->remove('shipping_address_1_required');
            $errors->remove('shipping_ward_required');
        }
    }

    public function save_custom_fields_to_order( $order, $data ) {
        if ( isset( $_POST['cc_delivery_type'] ) ) {
            $order->update_meta_data( '_cc_delivery_type', sanitize_text_field( $_POST['cc_delivery_type'] ) );
        }

        // VAT fields
        if ( ! empty( $_POST['cc_vat_checkbox'] ) ) {
            $order->update_meta_data( '_cc_vat_enabled', 'yes' );
            $order->update_meta_data( '_cc_vat_company', sanitize_text_field( $_POST['cc_vat_company'] ) );
            $order->update_meta_data( '_cc_vat_tax_id', sanitize_text_field( $_POST['cc_vat_tax_id'] ) );
            $order->update_meta_data( '_cc_vat_email', sanitize_email( $_POST['cc_vat_email'] ) );
            $order->update_meta_data( '_cc_vat_address', sanitize_text_field( $_POST['cc_vat_address'] ) );
        }
    }
    public function display_vat_info_admin( $order ) {
        $vat_enabled = $order->get_meta( '_cc_vat_enabled' );
        if ( 'yes' !== $vat_enabled ) return;

        $company = $order->get_meta( '_cc_vat_company' );
        $tax_id  = $order->get_meta( '_cc_vat_tax_id' );
        $address = $order->get_meta( '_cc_vat_address' );
        $email   = $order->get_meta( '_cc_vat_email' );

        echo '<div style="margin-top: 20px; padding: 15px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">';
        echo '<h4 style="margin-top:0; color: #15803d;"><span class="dashicons dashicons-text-page" style="vertical-align: middle; margin-right: 5px;"></span>' . esc_html__( 'Thông tin hóa đơn VAT', 'custom-checkout' ) . '</h4>';
        echo '<p><strong>' . esc_html__( 'Tên công ty:', 'custom-checkout' ) . '</strong> ' . esc_html( $company ) . '</p>';
        echo '<p><strong>' . esc_html__( 'Mã số thuế:', 'custom-checkout' ) . '</strong> ' . esc_html( $tax_id ) . '</p>';
        echo '<p><strong>' . esc_html__( 'Địa chỉ:', 'custom-checkout' ) . '</strong> ' . esc_html( $address ) . '</p>';
        echo '<p><strong>' . esc_html__( 'Email nhận hóa đơn:', 'custom-checkout' ) . '</strong> ' . esc_html( $email ) . '</p>';
        echo '</div>';
    }

    public function render_vat_hidden_fields() {
        // This ensures the fields exists in DOM so JS can move them
        echo '<div id="cc-vat-hidden-fields" style="display:none !important; visibility: hidden !important;">';
        
        $checkout = WC()->checkout();
        
        woocommerce_form_field( 'cc_vat_checkbox', array(
            'type'  => 'checkbox',
            'label' => __( 'Xuất hóa đơn VAT', 'custom-checkout' ),
        ), $checkout->get_value( 'cc_vat_checkbox' ) );

        woocommerce_form_field( 'cc_vat_company', array(
            'type'        => 'text',
            'label'       => __( 'Tên công ty', 'custom-checkout' ),
            'placeholder' => __( 'Tên công ty viết trên hóa đơn', 'custom-checkout' ),
        ), $checkout->get_value( 'cc_vat_company' ) );

        woocommerce_form_field( 'cc_vat_tax_id', array(
            'type'        => 'text',
            'label'       => __( 'Mã số thuế', 'custom-checkout' ),
            'placeholder' => __( 'Mã số thuế công ty', 'custom-checkout' ),
        ), $checkout->get_value( 'cc_vat_tax_id' ) );

        woocommerce_form_field( 'cc_vat_email', array(
            'type'        => 'email',
            'label'       => __( 'Email nhận hóa đơn', 'custom-checkout' ),
            'placeholder' => __( 'Email nhận hóa đơn điện tử', 'custom-checkout' ),
        ), $checkout->get_value( 'cc_vat_email' ) );

        woocommerce_form_field( 'cc_vat_address', array(
            'type'        => 'text',
            'label'       => __( 'Địa chỉ công ty', 'custom-checkout' ),
            'placeholder' => __( 'Địa chỉ công ty trên hóa đơn', 'custom-checkout' ),
        ), $checkout->get_value( 'cc_vat_address' ) );

        echo '</div>';
    }

    public function custom_bacs_description( $description, $gateway_id ) {
        if ( $gateway_id === 'bacs' ) {
            $qr_code_id  = get_option( 'cc_bacs_qr_code', '' );
            $qr_code_url = $qr_code_id ? wp_get_attachment_url( $qr_code_id ) : '';
            $custom_desc = get_option( 'cc_bacs_description', '' );
            
            $output = '';
            
            if ( ! empty( $qr_code_url ) ) {
                $output .= '<div class="cc-bacs-qr-wrap" style="text-align:center; margin-bottom: 20px;">';
                $output .= '<div style="font-weight: 600; margin-bottom: 10px; color: #64748b;">Mã QR Thanh Toán</div>';
                $output .= '<img src="' . esc_url( $qr_code_url ) . '" alt="QR Code Thanh Toán" style="max-width: 220px; height: auto; border-radius: 12px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; padding: 10px; background: #fff;" />';
                $output .= '</div>';
            }
            
            if ( ! empty( $custom_desc ) ) {
                $output .= '<div class="cc-bacs-desc-text">' . wpautop( wp_kses_post( $custom_desc ) ) . '</div>';
            } else {
                // Return default description below QR if custom text is empty
                $output .= '<div class="cc-bacs-desc-text">' . $description . '</div>';
            }
            
            if ( ! empty( $output ) ) {
                return $output;
            }
        }
        return $description;
    }
    public function display_bacs_qr_details( $order_id ) {
        if ( ! $order_id ) return;
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        $bank_id  = get_option('cc_bacs_bank_id', '');
        $acc_num  = get_option('cc_bacs_account_number', '');
        $acc_name = get_option('cc_bacs_account_name', '');

        // If no dynamic settings, don't show dynamic QR
        if ( empty($bank_id) || empty($acc_num) ) {
            return;
        }

        $amount   = (int) $order->get_total();
        $order_no = $order->get_order_number();
        $customer = trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());
        
        // Lược bỏ dấu tiếng Việt và ký tự đặc biệt để các app ngân hàng hiển thị đúng
        if ( function_exists('remove_accents') ) {
            $customer = remove_accents($customer);
        }
        $customer = preg_replace('/[^a-zA-Z0-9\s]/', '', $customer);
        $customer = trim(preg_replace('/\s+/', ' ', $customer));
        
        // Cấu trúc nội dung: Mã đơn - Tên khách hàng (không dấu)
        $info = $order_no . ' - ' . $customer;
        
        // Cắt chuỗi nếu quá dài (nhiều ngân hàng giới hạn 50 ký tự)
        if (strlen($info) > 50) {
            $info = substr($info, 0, 50);
        }
        
        $info_encoded = rawurlencode($info);

        // VietQR URL Construction
        $qr_url = "https://img.vietqr.io/image/{$bank_id}-{$acc_num}-compact.png?amount={$amount}&addInfo={$info_encoded}&accountName=" . rawurlencode($acc_name);

        ?>
        <div class="cc-dynamic-qr-section">
            <div class="cc-qr-card">
                <div class="cc-qr-header">
                    <h3>Quét mã để thanh toán nhanh</h3>
                    <p>Ứng dụng ngân hàng sẽ tự động điền số tiền và nội dung</p>
                </div>
                <div class="cc-qr-body">
                    <img src="<?php echo esc_url($qr_url); ?>" alt="VietQR Payment" class="cc-qr-image">
                    <div class="cc-qr-details">
                        <div class="cc-qr-row">
                            <span>Số tiền:</span>
                            <strong><?php echo wc_price($amount); ?></strong>
                        </div>
                        <div class="cc-qr-row">
                            <span>Nội dung:</span>
                            <strong><?php echo esc_html($info); ?></strong>
                        </div>
                    </div>
                </div>
                <div class="cc-qr-footer">
                    <p>Mã QR tuân thủ tiêu chuẩn VietQR của Ngân hàng Nhà nước</p>
                </div>
            </div>
        </div>
        <?php
    }

    public function inject_branding_css() {
        $primary = get_option( 'cc_primary_color', '#22c55e' );
        $btn     = get_option( 'cc_button_color', '' );
        if ( empty( $btn ) ) {
            $btn = $primary;
        }

        $left_w  = get_option( 'cc_col_left_width', '1fr' );
        $right_w = get_option( 'cc_col_right_width', '380px' );

        $img_s   = get_option( 'cc_checkout_product_img_size', '70px' );
        $font_s  = get_option( 'cc_checkout_product_font_size', '14px' );

        ?>
        <style id="cc-branding-css">
            :root {
                --cc-primary: <?php echo esc_attr( $primary ); ?>;
                --cc-btn: <?php echo esc_attr( $btn ); ?>;
                --cc-btn-hover: <?php echo esc_attr( $btn ); ?>ee;
                --cc-col-left: <?php echo esc_attr( $left_w ); ?>;
                --cc-col-right: <?php echo esc_attr( $right_w ); ?>;
                --cc-prod-img-size: <?php echo esc_attr( $img_s ); ?>;
                --cc-prod-font-size: <?php echo esc_attr( $font_s ); ?>;
            }

            @media (min-width: 992px) {
                html body form.woocommerce-checkout {
                    grid-template-columns: var(--cc-col-left) var(--cc-col-right) !important;
                }
            }

            /* Apply Custom Product Sizes */
            .cc-item-thumb, .cc-item-thumb img {
                width: var(--cc-prod-img-size) !important;
                height: var(--cc-prod-img-size) !important;
                flex: 0 0 var(--cc-prod-img-size) !important;
            }
            .cc-item-name, .cc-item-name-mobile {
                font-size: var(--cc-prod-font-size) !important;
            }
            .cc-button-primary, 
            .cc-btn-primary,
            #place_order,
            #cc_apply_coupon { 
                background: var(--cc-btn) !important;
                background-color: var(--cc-btn) !important; 
                border-color: var(--cc-btn) !important;
                color: #fff !important;
            }
            .cc-button-primary:hover,
            .cc-btn-primary:hover,
            #place_order:hover,
            #cc_apply_coupon:hover {
                filter: brightness(1.1);
            }
            .cc-qty-btn:hover {
                border-color: var(--cc-primary) !important;
                color: var(--cc-primary) !important;
            }
        </style>
        <?php
    }
}
