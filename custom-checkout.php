<?php
/**
 * Plugin Name: Custom Checkout
 * Description: Tùy biến trang thanh toán WooCommerce với giao diện hiện đại và quản lý các trường thông tin.
 * Version: 1.5.1
 * Requires PHP: 7.4
 * Update URI: https://github.com/truongthianhhau/custom-checkout
 * Author: HT
 * Text Domain: custom-checkout
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// Define Plugin Constants
define( 'CC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CC_VERSION', '1.5.1' );

register_activation_hook( __FILE__, 'cc_plugin_activate' );

function cc_plugin_activate() {
    if ( ! function_exists( 'cc_notifications_activation_flush' ) ) {
        require_once plugin_dir_path( __FILE__ ) . 'includes/account/notifications.php';
    }
    if ( function_exists( 'cc_notifications_activation_flush' ) ) {
        cc_notifications_activation_flush();
    }
}

// Tự cập nhật từ GitHub Releases (chạy cả khi WooCommerce chưa bật).
require_once CC_PLUGIN_DIR . 'includes/class-cc-updater.php';
if ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
    new CC_Updater( __FILE__ );
}

// Check if WooCommerce is active
include_once( ABSPATH . 'wp-admin/includes/plugin.php' );
if ( ! is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
    return;
}

// Include core files
require_once CC_PLUGIN_DIR . 'includes/class-cc-admin-settings.php';
require_once CC_PLUGIN_DIR . 'includes/class-cc-fields-manager.php';
require_once CC_PLUGIN_DIR . 'includes/class-cc-vietnam-checkout.php';
require_once CC_PLUGIN_DIR . 'includes/class-cc-vietnam-cart.php';
require_once CC_PLUGIN_DIR . 'includes/class-cc-shipping.php';
require_once CC_PLUGIN_DIR . 'includes/class-cc-mini-cart-drawer.php';
require_once CC_PLUGIN_DIR . 'includes/class-cc-product-buy-now.php';
require_once CC_PLUGIN_DIR . 'includes/class-cc-thankyou-customizer.php';
require_once CC_PLUGIN_DIR . 'includes/class-cc-performance.php';
require_once CC_PLUGIN_DIR . 'includes/class-cc-product-admin.php';
require_once CC_PLUGIN_DIR . 'includes/class-cc-email-customizer.php';
require_once CC_PLUGIN_DIR . 'includes/class-cc-vat-calculator.php';
require_once CC_PLUGIN_DIR . 'includes/class-cc-telegram.php';
require_once CC_PLUGIN_DIR . 'includes/class-cc-payment-rules.php';
require_once CC_PLUGIN_DIR . 'includes/class-cc-contact-price.php';
require_once CC_PLUGIN_DIR . 'includes/class-cc-product-reviews.php';

// Load Account Modules (Migrated from Custom Account WooCommerce)
require_once CC_PLUGIN_DIR . 'includes/account/auth.php';
require_once CC_PLUGIN_DIR . 'includes/account/account.php';
require_once CC_PLUGIN_DIR . 'includes/account/address.php';
require_once CC_PLUGIN_DIR . 'includes/account/notifications.php';
require_once CC_PLUGIN_DIR . 'includes/account/wc-tweaks.php';


// Check if running in a page builder editor
function cc_is_builder_editor() {
    // Bricks Builder
    if ( function_exists( 'bricks_is_builder_main' ) && bricks_is_builder_main() ) {
        return true;
    }
    if ( isset( $_GET['bricks'] ) && $_GET['bricks'] === 'run' ) {
        return true;
    }
    if ( isset( $_GET['bricks_action'] ) ) { 
        return true;
    }
    // Elementor
    if ( isset( $_GET['elementor-preview'] ) ) {
        return true;
    }
    // Divi
    if ( isset( $_GET['et_fb'] ) ) {
        return true;
    }
    // Oxygen
    if ( isset( $_GET['ct_builder'] ) && $_GET['ct_builder'] === 'true' ) {
        return true;
    }
    return false;
}

// Initialize the plugin
function cc_init_plugin() {
    new CC_Admin_Settings();
    new CC_Fields_Manager();
    new CC_Vietnam_Checkout();
    new CC_Vietnam_Cart();
    new CC_Shipping();
    new CC_Mini_Cart_Drawer();
    new CC_Product_Buy_Now();
    new CC_Thankyou_Customizer();
    new CC_Performance();
    new CC_Product_Admin();
    new CC_Email_Customizer();
    new CC_VAT_Calculator();
    new CC_Telegram();
    new CC_Payment_Rules();
    CC_Product_Reviews::instance();
}
add_action( 'plugins_loaded', 'cc_init_plugin' );

// Global Enqueues
function cc_global_enqueue_scripts() {
    // Force cache bust during development by using file modification time
    $file_path = CC_PLUGIN_DIR . 'assets/css/mini-cart.css';
    $version = file_exists( $file_path ) ? filemtime( $file_path ) : CC_VERSION;
    
    wp_enqueue_style( 'cc-mini-cart', CC_PLUGIN_URL . 'assets/css/mini-cart.css', array(), $version );

    if ( is_account_page() || is_checkout() || is_page('dang-nhap') || is_page('dang-ky') ) {
        $acc_css_path = CC_PLUGIN_DIR . 'assets/css/account.css';
        $acc_version = file_exists( $acc_css_path ) ? filemtime( $acc_css_path ) : CC_VERSION;
        wp_enqueue_style( 'cc-account-styles', CC_PLUGIN_URL . 'assets/css/account.css', array(), $acc_version );
    }
}
add_action( 'wp_enqueue_scripts', 'cc_global_enqueue_scripts', 99 );


// Script enqueuing is handled in the respective classes.
