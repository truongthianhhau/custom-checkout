<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * CC_Shipping: Custom shipping fee system that replaces WooCommerce default shipping.
 * - Calculates fee based on billing province and configured zones
 * - Store pickup automatically sets fee to 0
 * - Supports a global free-shipping threshold
 */
class CC_Shipping {

    public function __construct() {
        // Remove all WooCommerce default shipping rates and replace with our single custom rate
        add_filter( 'woocommerce_package_rates', array( $this, 'override_package_rates' ), 100, 2 );

        // Add cc_delivery_type to package hash so rates recalculate when delivery type changes
        add_filter( 'woocommerce_cart_shipping_packages', array( $this, 'add_delivery_type_to_package' ) );

        // AJAX: save delivery type to session when customer changes it
        add_action( 'wp_ajax_nopriv_cc_set_delivery_type', array( $this, 'ajax_set_delivery_type' ) );
        add_action( 'wp_ajax_cc_set_delivery_type',        array( $this, 'ajax_set_delivery_type' ) );

        // Change 'Shipment' text in checkout to 'Phí vận chuyển'
        add_filter( 'woocommerce_shipping_package_name', array( $this, 'change_shipping_package_name' ), 10, 3 );

        // Remove the 'Phí vận chuyển: ' label prefix from the cost display on the right side
        add_filter( 'woocommerce_cart_shipping_method_full_label', array( $this, 'hide_shipping_method_label' ), 10, 2 );

        // Save delivery type during standard checkout update to avoid separate AJAX calls
        add_action( 'woocommerce_checkout_update_order_review', array( $this, 'save_delivery_type_on_update' ) );
    }

    /**
     * Change "Shipment" text on the left side of the table to "Phí vận chuyển"
     */
    public function change_shipping_package_name( $name, $i, $package ) {
        return __( 'Phí vận chuyển', 'custom-checkout' );
    }

    /**
     * Remove the text label from the right side so it only shows the price (e.g. 30.000đ instead of Phí vận chuyển: 30.000đ)
     */
    public function hide_shipping_method_label( $label, $method ) {
        if ( $method->id === 'cc_custom_shipping' ) {
            if ( $method->cost > 0 ) {
                return '<span class="cc-shipping-price-only">' . wc_price( $method->cost ) . '</span>';
            } else {
                return '<span class="cc-shipping-price-only">' . $method->get_label() . '</span>';
            }
        }
        return $label;
    }

    /**
     * Include delivery_type in package so WooCommerce invalidates cached shipping rates
     * when the delivery type changes.
     */
    public function add_delivery_type_to_package( $packages ) {
        $delivery_type = 'giao_hang';
        if ( WC()->session && is_callable( array( WC()->session, 'get' ) ) ) {
            $delivery_type = WC()->session->get( 'cc_delivery_type', 'giao_hang' );
        }
        foreach ( $packages as &$package ) {
            $package['cc_delivery_type'] = $delivery_type;
            // Force bust cache every time
            $package['cc_cache_bust'] = time();
        }
        return $packages;
    }

    /**
     * AJAX handler: saves cc_delivery_type to WC session.
     */
    public function ajax_set_delivery_type() {
        $type = isset( $_POST['delivery_type'] ) ? sanitize_key( $_POST['delivery_type'] ) : 'giao_hang';
        if ( WC()->session ) {
            WC()->session->set( 'cc_delivery_type', $type );
        }
        wp_send_json_success();
    }

    /**
     * Save delivery type when checkout is updated (e.g. via update_checkout trigger)
     */
    public function save_delivery_type_on_update( $post_data_string ) {
        if ( empty( $post_data_string ) ) return;

        parse_str( $post_data_string, $post_data );
        if ( isset( $post_data['cc_delivery_type'] ) && WC()->session ) {
            WC()->session->set( 'cc_delivery_type', sanitize_key( $post_data['cc_delivery_type'] ) );
        }

        // Force clear shipping cache to ensure dynamic calculation
        if ( WC()->cart ) {
            $packages = WC()->cart->get_shipping_packages();
            foreach ($packages as $key => $value) {
                $session_key = 'shipping_for_package_' . $key;
                if ( WC()->session ) {
                    WC()->session->set($session_key, false);
                }
            }
        }
    }

    /**
     * Wipe all WooCommerce shipping rates and inject our custom single shipping rate.
     */
    public function override_package_rates( $rates, $package ) {
        // ── 1. Detect delivery type ──────────────────────────────────────
        $delivery_type = 'giao_hang';
        
        // Priority: POST data (checkout refresh), then Session
        if ( ! empty( $_POST['post_data'] ) ) {
            parse_str( $_POST['post_data'], $post_data );
            if ( isset( $post_data['cc_delivery_type'] ) ) {
                $delivery_type = sanitize_key( $post_data['cc_delivery_type'] );
            }
        } elseif ( ! empty( $_POST['cc_delivery_type'] ) ) {
            $delivery_type = sanitize_key( $_POST['cc_delivery_type'] );
        } elseif ( WC()->session && is_callable( array( WC()->session, 'get' ) ) ) {
            $delivery_type = WC()->session->get( 'cc_delivery_type', 'giao_hang' );
        }

        // Store pickup → free
        if ( $delivery_type === 'nhan_cua_hang' ) {
            $label = __( 'Miễn phí vận chuyển', 'custom-checkout' );
            $rate = new WC_Shipping_Rate(
                'cc_custom_shipping',
                $label,
                0,
                array(),
                'custom_shipping'
            );
            return array( 'cc_custom_shipping' => $rate );
        }

        // ── 2. Get settings ──────────────────────────────────────────────
        $zones           = get_option( 'cc_shipping_zones', array() );
        
        $default_fee_raw   = get_option( 'cc_shipping_default_fee', '0' );
        $free_threshold_raw = get_option( 'cc_shipping_free_threshold', '0' );
        
        // Remove formatting dots before casting
        $default_fee     = (float) preg_replace('/[^0-9]/', '', $default_fee_raw);
        $free_threshold  = (float) preg_replace('/[^0-9]/', '', $free_threshold_raw);
        
        $subtotal        = $package['contents_cost'];

        // ── 3. Global free-shipping threshold ───────────────────────────
        if ( $free_threshold > 0 && $subtotal >= $free_threshold ) {
            $label = __( 'Miễn phí vận chuyển', 'custom-checkout' );
            $rate = new WC_Shipping_Rate(
                'cc_custom_shipping',
                $label,
                0,
                array(),
                'custom_shipping'
            );
            return array( 'cc_custom_shipping' => $rate );
        }

        // ── 4. Match province to a zone ──────────────────────────────────
        $billing_state = isset( $package['destination']['state'] ) ? $package['destination']['state'] : '';
        
        // Ensure destination country is VN for proper state matching
        if ( empty( $package['destination']['country'] ) || $package['destination']['country'] !== 'VN' ) {
            $package['destination']['country'] = 'VN';
        }

        // Fallback to post_data or customer session if package state is empty
        if ( empty( $billing_state ) ) {
            if ( ! empty( $post_data ) ) {
                if ( isset( $post_data['ship_to_different_address'] ) && $post_data['ship_to_different_address'] && isset( $post_data['shipping_state'] ) ) {
                    $billing_state = $post_data['shipping_state'];
                } elseif ( isset( $post_data['billing_state'] ) ) {
                    $billing_state = $post_data['billing_state'];
                }
            }
            
            // Still empty? Check customer session
            if ( empty( $billing_state ) && WC()->customer ) {
                $billing_state = WC()->customer->get_shipping_state() ?: WC()->customer->get_billing_state();
            }
        }

        $fee = $default_fee;
        $zone_fee = 0;
        $zone_threshold = 0;

        if ( $billing_state && ! empty( $zones ) ) {
            $billing_state = strtoupper( trim( $billing_state ) );
            // Remove 'VN-' prefix if present (some plugins add it)
            if ( strpos( $billing_state, 'VN-' ) === 0 ) {
                $billing_state = substr( $billing_state, 3 );
            }

            require_once CC_PLUGIN_DIR . 'includes/data/cities/tinh_thanhpho.php';

            foreach ( $zones as $zone ) {
                $provinces = isset( $zone['provinces'] ) ? (array) $zone['provinces'] : array();
                $provinces = array_map( 'strtoupper', array_map( 'trim', $provinces ) );

                $is_match = in_array( $billing_state, $provinces );

                // Fallback: Check if the billing_state matches the name of any province in the zone
                if ( ! $is_match ) {
                    foreach ( $provinces as $p_code ) {
                        if ( isset( $tinh_thanhpho[$p_code] ) ) {
                            $p_name = strtoupper( trim( $tinh_thanhpho[$p_code] ) );
                            if ( $billing_state === $p_name || strpos($p_name, $billing_state) !== false || strpos($billing_state, $p_name) !== false ) {
                                $is_match = true;
                                break;
                            }
                        }
                    }
                }

                if ( $is_match ) {
                    $zone_fee_raw       = $zone['fee'] ?? '0';
                    $zone_threshold_raw = $zone['free_threshold'] ?? '0';
                    
                    $zone_fee       = (float) preg_replace('/[^0-9]/', '', $zone_fee_raw);
                    $zone_threshold = (float) preg_replace('/[^0-9]/', '', $zone_threshold_raw);

                    if ( $zone_threshold > 0 && $subtotal >= $zone_threshold ) {
                        $fee = 0;
                    } else {
                        $fee = $zone_fee;
                    }
                    break;
                }
            }
        }

        // ── 5. Add our custom shipping rate ──────────────────────────────
        $label = $fee > 0 ? __( 'Phí vận chuyển', 'custom-checkout' ) : __( 'Miễn phí vận chuyển', 'custom-checkout' );

        $rate = new WC_Shipping_Rate(
            'cc_custom_shipping',
            $label,
            $fee,
            array(),
            'custom_shipping'
        );

        return array( 'cc_custom_shipping' => $rate );
    }
}
