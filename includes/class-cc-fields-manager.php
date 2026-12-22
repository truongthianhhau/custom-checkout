<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CC_Fields_Manager {

    public function __construct() {
        add_filter( 'woocommerce_checkout_fields', array( $this, 'manage_checkout_fields' ), 10001 );
    }

    public function manage_checkout_fields( $fields ) {
        if ( function_exists( 'cc_is_builder_editor' ) && cc_is_builder_editor() ) {
            return $fields;
        }

        $hidden_fields = get_option( 'cc_hidden_fields', array() );
        
        if ( ! empty( $hidden_fields ) && is_array( $hidden_fields ) ) {
            foreach ( $hidden_fields as $field_key ) {
                // Remove billing fields if matches
                if ( isset( $fields['billing'][ $field_key ] ) ) {
                    unset( $fields['billing'][ $field_key ] );
                }
                // Remove shipping fields if matches
                if ( isset( $fields['shipping'][ $field_key ] ) ) {
                    unset( $fields['shipping'][ $field_key ] );
                }
                // Remove order fields if matches
                if ( isset( $fields['order'][ $field_key ] ) ) {
                    unset( $fields['order'][ $field_key ] );
                }
            }
        }

        // Handle Optional Email
        $optional_email = get_option( 'cc_optional_email', 'no' );
        if ( 'yes' === $optional_email && isset( $fields['billing']['billing_email'] ) ) {
            $fields['billing']['billing_email']['required'] = false;
        }

        // Tweak remaining fields to look better with CSS grid
        // e.g., make all fields take full width by default 
        // to let CSS grid handle the layout later.
        $types = array('billing', 'shipping', 'account', 'order');
        foreach ($types as $type) {
            if (isset($fields[$type])) {
                foreach ($fields[$type] as $key => $field) {
                    $fields[$type][$key]['class'][] = 'cc-custom-field-wrapper';
                }
            }
        }

        return $fields;
    }
}
