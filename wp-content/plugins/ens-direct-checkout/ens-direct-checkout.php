<?php
/**
 * Plugin Name:       ENS Direct Checkout for WooCommerce
 * Description:       Adds a "Direct Checkout" button to single product pages, allowing users to bypass the cart and proceed directly to checkout for a specific item.
 * Version:           1.5.0
 * Author:            Aditya Dandotia
 * Author URI:        https://ens.enterprises
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       ens-direct-checkout-woo
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

// Include settings page logic
require_once plugin_dir_path( __FILE__ ) . 'includes/settings-page.php';


/**
 * --- MODIFIED: Dynamically hooks the button to the selected position ---
 * This function reads the saved setting and adds the button to the correct WooCommerce hook.
 */
function dcw_init_button_hook() {
    $default_hook = 'woocommerce_after_add_to_cart_button';
    $position_hook = get_option('dcw_button_position', $default_hook);

    // Validate the saved hook to ensure it's one of the allowed options.
    $allowed_hooks = [
        'woocommerce_after_add_to_cart_button',
        'woocommerce_before_add_to_cart_button',
        'woocommerce_before_add_to_cart_quantity',
        'woocommerce_after_add_to_cart_quantity'
    ];

    if (in_array($position_hook, $allowed_hooks)) {
        add_action($position_hook, 'dcw_add_direct_checkout_button');
    } else {
        // Fallback to the default position if an invalid option is somehow saved.
        add_action($default_hook, 'dcw_add_direct_checkout_button');
    }
}
add_action('init', 'dcw_init_button_hook');


/**
 * Add the custom "Direct Checkout" button to the single product page.
 * This function now only contains the logic to display the button.
 */
function dcw_add_direct_checkout_button() {
    // Check if the button is enabled in settings before showing it.
    if ( get_option('dcw_button_enabled', 'on') !== 'on' ) {
        return; // Stop the function if the button is disabled.
    }

    global $product;

    // Ensure this is a product page and the product object is valid.
    if ( ! is_singular( 'product' ) || ! is_a( $product, 'WC_Product' ) ) {
        return;
    }

    $button_text = get_option('dcw_button_text', __('Direct Checkout', 'direct-checkout-woo'));
    $style_string = '';

    // Check if theme styles should be used
    $use_theme_styles = get_option('dcw_use_theme_styles', 'off');

    // If theme styles are NOT enabled, build the custom style string.
    if ($use_theme_styles !== 'on') {
        $bg_color       = get_option('dcw_bg_color', '#0073aa');
        $text_color     = get_option('dcw_text_color', '#ffffff');
        $font_size      = get_option('dcw_font_size', '16');
        $padding        = get_option('dcw_padding', '10px 20px');
        $border_radius  = get_option('dcw_border_radius', '5');
        $margin         = get_option('dcw_margin', '0px');

        // Construct the inline style string
        $style_string = sprintf(
            'background-color: %1$s; color: %2$s; font-size: %3$spx; padding: %4$s; border-radius: %5$spx; border: none; margin: %6$s;',
            esc_attr($bg_color),
            esc_attr($text_color),
            esc_attr($font_size),
            esc_attr($padding),
            esc_attr($border_radius),
            esc_attr($margin)
        );
    }

    // Display the button. The style attribute will be empty if theme styles are used.
    echo '<button type="button" class="button alt wp-element-button" id="direct-checkout-button" style="' . $style_string . '">' . esc_html($button_text) . '</button>';
}

/**
 * Enqueue the necessary JavaScript file for the direct checkout functionality.
 * This script will only be loaded on single product pages.
 */
function dcw_enqueue_scripts() {
    // Only load this script on single product pages.
    if ( is_product() ) {
        wp_enqueue_script(
            'direct-checkout-js',
            plugin_dir_url( __FILE__ ) . 'assets/js/direct-checkout.js',
            array(), // No longer dependent on jQuery
            '1.5.0',
            true // Load in the footer
        );

        // Pass data to the JavaScript file, like the AJAX URL and a nonce for security.
        wp_localize_script(
            'direct-checkout-js',
            'dcw_ajax_object',
            array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'direct_checkout_nonce' )
            )
        );
    }
}
add_action( 'wp_enqueue_scripts', 'dcw_enqueue_scripts' );

/**
 * Handle the AJAX request for direct checkout.
 * This function creates a temporary order and redirects the user to the checkout page.
 */
function dcw_handle_direct_checkout() {
    // Verify the AJAX request to prevent unauthorized access.
    check_ajax_referer( 'direct_checkout_nonce', 'nonce' );

    // Sanitize and validate input data.
    $product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
    $quantity     = isset( $_POST['quantity'] ) ? absint( $_POST['quantity'] ) : 1;
    $variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;

    if ( $product_id <= 0 || $quantity <= 0 ) {
        wp_send_json_error( array( 'message' => __( 'Invalid product data.', 'direct-checkout-woo' ) ) );
        return;
    }

    try {
        // Prepare order arguments. If the user is logged in, we associate the order with their account.
        $order_args = array(
            'customer_id' => get_current_user_id(),
        );

        // Create a new order programmatically. This order is temporary until paid.
        $order = wc_create_order( $order_args );

        // Get the product object. Use variation_id if it exists.
        $product = wc_get_product( $variation_id > 0 ? $variation_id : $product_id );

        if ( ! $product ) {
             wp_send_json_error( array( 'message' => __( 'Product not found.', 'direct-checkout-woo' ) ) );
             return;
        }

        // Add the product to the newly created order.
        $order->add_product( $product, $quantity );

        // Pre-fill address for logged-in users
        if ( is_user_logged_in() ) {
            $customer = new WC_Customer( get_current_user_id() );
            $order->set_address( $customer->get_billing(), 'billing' );
            $order->set_address( $customer->get_shipping(), 'shipping' );
        }

        // Calculate totals for the new order.
        $order->calculate_totals();
        $order->save();

        // The `$order->get_checkout_payment_url()` function generates a unique, secure URL
        // for paying for THIS order only, without affecting the main cart.
        $checkout_url = $order->get_checkout_payment_url();

        // Send the checkout URL back to the JavaScript.
        wp_send_json_success( array( 'redirect_url' => $checkout_url ) );

    } catch ( Exception $e ) {
        // Send an error response if something goes wrong during order creation.
        wp_send_json_error( array( 'message' => $e->getMessage() ) );
    }

    // Always die in functions echoing AJAX content.
    wp_die();
}
// Hook for logged-in users.
add_action( 'wp_ajax_direct_checkout', 'dcw_handle_direct_checkout' );
// Hook for non-logged-in users.
add_action( 'wp_ajax_nopriv_direct_checkout', 'dcw_handle_direct_checkout' );
