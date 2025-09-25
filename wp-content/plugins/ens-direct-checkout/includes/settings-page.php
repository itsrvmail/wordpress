<?php
/**
 * Admin Settings Page for Direct Checkout WooCommerce.
 *
 * @package DirectCheckoutWoo
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

/**
 * Add the settings page to the WooCommerce admin menu.
 */
function dcw_create_admin_menu() {
    add_submenu_page(
        'woocommerce',
        __( 'Direct Checkout Settings', 'direct-checkout-woo' ),
        __( 'Direct Checkout', 'direct-checkout-woo' ),
        'manage_woocommerce',
        'direct-checkout-settings',
        'dcw_render_settings_page'
    );
}
add_action( 'admin_menu', 'dcw_create_admin_menu' );

/**
 * Register the settings, sections, and fields.
 */
function dcw_register_settings() {
    // Register settings
    register_setting( 'dcw_settings_group', 'dcw_button_enabled', array('sanitize_callback' => 'sanitize_text_field') );
    register_setting( 'dcw_settings_group', 'dcw_button_position', array('sanitize_callback' => 'sanitize_key') );
    register_setting( 'dcw_settings_group', 'dcw_use_theme_styles', array('sanitize_callback' => 'sanitize_text_field') );
    register_setting( 'dcw_settings_group', 'dcw_button_text', array('sanitize_callback' => 'sanitize_text_field') );
    register_setting( 'dcw_settings_group', 'dcw_bg_color', array('sanitize_callback' => 'sanitize_hex_color') );
    register_setting( 'dcw_settings_group', 'dcw_text_color', array('sanitize_callback' => 'sanitize_hex_color') );
    register_setting( 'dcw_settings_group', 'dcw_font_size', array('sanitize_callback' => 'absint') );
    register_setting( 'dcw_settings_group', 'dcw_padding', array('sanitize_callback' => 'sanitize_text_field') );
    register_setting( 'dcw_settings_group', 'dcw_border_radius', array('sanitize_callback' => 'absint') );
    register_setting( 'dcw_settings_group', 'dcw_margin', array('sanitize_callback' => 'sanitize_text_field') );

    // General Settings Section
    add_settings_section(
        'dcw_general_section',
        __( 'General Settings', 'direct-checkout-woo' ),
        null,
        'direct-checkout-settings'
    );

    add_settings_field( 'dcw_button_enabled', __( 'Enable Button', 'direct-checkout-woo' ), 'dcw_button_enabled_callback', 'direct-checkout-settings', 'dcw_general_section' );
    add_settings_field( 'dcw_button_position', __( 'Button Position', 'direct-checkout-woo' ), 'dcw_button_position_callback', 'direct-checkout-settings', 'dcw_general_section' );
    add_settings_field( 'dcw_use_theme_styles', __( 'Use Theme Styles', 'direct-checkout-woo' ), 'dcw_use_theme_styles_callback', 'direct-checkout-settings', 'dcw_general_section' );

    // Button Customization Section
    add_settings_section(
        'dcw_style_section',
        __( 'Button Customization', 'direct-checkout-woo' ),
        'dcw_section_callback',
        'direct-checkout-settings'
    );

    add_settings_field( 'dcw_button_text', __( 'Button Text', 'direct-checkout-woo' ), 'dcw_button_text_callback', 'direct-checkout-settings', 'dcw_style_section' );
    add_settings_field( 'dcw_bg_color', __( 'Background Color', 'direct-checkout-woo' ), 'dcw_bg_color_callback', 'direct-checkout-settings', 'dcw_style_section' );
    add_settings_field( 'dcw_text_color', __( 'Text Color', 'direct-checkout-woo' ), 'dcw_text_color_callback', 'direct-checkout-settings', 'dcw_style_section' );
    add_settings_field( 'dcw_font_size', __( 'Font Size', 'direct-checkout-woo' ), 'dcw_font_size_callback', 'direct-checkout-settings', 'dcw_style_section' );
    add_settings_field( 'dcw_padding', __( 'Padding', 'direct-checkout-woo' ), 'dcw_padding_callback', 'direct-checkout-settings', 'dcw_style_section' );
    add_settings_field( 'dcw_border_radius', __( 'Border Radius', 'direct-checkout-woo' ), 'dcw_border_radius_callback', 'direct-checkout-settings', 'dcw_style_section' );
    add_settings_field( 'dcw_margin', __( 'Margin', 'direct-checkout-woo' ), 'dcw_margin_callback', 'direct-checkout-settings', 'dcw_style_section' );
}
add_action( 'admin_init', 'dcw_register_settings' );


/**
 * Renders the description for the settings section.
 */
function dcw_section_callback() {
    echo '<p>' . __('Customize the appearance and text of the Direct Checkout button. These settings are hidden and ignored if "Use Theme Styles" is checked.', 'direct-checkout-woo') . '</p>';
}


/**
 * Render the HTML for the settings page.
 */
function dcw_render_settings_page() {
    ?>
    <div class="wrap">
        <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
        <form action="options.php" method="post">
            <?php
            settings_fields( 'dcw_settings_group' );
            do_settings_sections( 'direct-checkout-settings' );
            submit_button( __( 'Save Settings', 'direct-checkout-woo' ) );
            ?>
        </form>
    </div>
    <?php
}

// --- Field Callback Functions ---

function dcw_button_enabled_callback() {
    $value = get_option( 'dcw_button_enabled', 'on' );
    ?>
    <label class="dcw-switch">
        <input type="checkbox" name="dcw_button_enabled" value="on" <?php checked( $value, 'on' ); ?>>
        <span class="dcw-slider round"></span>
    </label>
    <p class="description"><?php _e( 'Turn this on to show the Direct Checkout button on product pages.', 'direct-checkout-woo' ); ?></p>
    <?php
}

/**
 * --- MODIFIED: Renders the dropdown for the 'Button Position' setting. ---
 */
function dcw_button_position_callback() {
    $current_position = get_option( 'dcw_button_position', 'woocommerce_after_add_to_cart_button' );
    $positions = array(
        'woocommerce_after_add_to_cart_button'  => __( 'After Add to Cart Button', 'direct-checkout-woo' ),
        'woocommerce_before_add_to_cart_button' => __( 'Before Add to Cart Button', 'direct-checkout-woo' ),
        'woocommerce_after_add_to_cart_quantity' => __( 'After Quantity Input', 'direct-checkout-woo' ),
        'woocommerce_before_add_to_cart_quantity' => __( 'Before Quantity Input', 'direct-checkout-woo' ),
    );
    ?>
    <select name="dcw_button_position">
        <?php foreach ( $positions as $hook => $label ) : ?>
            <option value="<?php echo esc_attr( $hook ); ?>" <?php selected( $current_position, $hook ); ?>>
                <?php echo esc_html( $label ); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <p class="description"><?php _e( 'Select where the button should appear on the product page.', 'direct-checkout-woo' ); ?></p>
    <?php
}

function dcw_use_theme_styles_callback() {
    $value = get_option( 'dcw_use_theme_styles', 'off' );
    ?>
    <label class="dcw-switch">
        <input type="checkbox" id="dcw_use_theme_styles" name="dcw_use_theme_styles" value="on" <?php checked( $value, 'on' ); ?>>
        <span class="dcw-slider round"></span>
    </label>
    <p class="description"><?php _e( 'Check this to make the button use your theme\'s default styles instead of the custom styles below.', 'direct-checkout-woo' ); ?></p>
    <?php
}

function dcw_button_text_callback() {
    $value = get_option( 'dcw_button_text', 'Direct Checkout' );
    echo '<input type="text" class="regular-text" id="dcw_button_text" name="dcw_button_text" value="' . esc_attr( $value ) . '" />';
    echo '<p class="description">' . __('The text that appears on the button.', 'direct-checkout-woo') . '</p>';
}

function dcw_bg_color_callback() {
    $value = get_option( 'dcw_bg_color', '#0073aa' );
    echo '<input type="text" class="dcw-color-picker" id="dcw_bg_color" name="dcw_bg_color" value="' . esc_attr( $value ) . '" data-default-color="#0073aa" />';
    echo '<p class="description">' . __('Choose a background color for the button.', 'direct-checkout-woo') . '</p>';
}

function dcw_text_color_callback() {
    $value = get_option( 'dcw_text_color', '#ffffff' );
    echo '<input type="text" class="dcw-color-picker" id="dcw_text_color" name="dcw_text_color" value="' . esc_attr( $value ) . '" data-default-color="#ffffff" />';
    echo '<p class="description">' . __('Choose a text color for the button.', 'direct-checkout-woo') . '</p>';
}

function dcw_font_size_callback() {
    $value = get_option( 'dcw_font_size', '16' );
    echo '<input type="number" class="regular-text" id="dcw_font_size" name="dcw_font_size" value="' . esc_attr( $value ) . '" style="width: 80px;" /> px';
    echo '<p class="description">' . __('Enter the font size in pixels.', 'direct-checkout-woo') . '</p>';
}

function dcw_padding_callback() {
    $value = get_option( 'dcw_padding', '10px 20px' );
    echo '<input type="text" class="regular-text" id="dcw_padding" name="dcw_padding" value="' . esc_attr( $value ) . '" placeholder="e.g., 10px 20px" />';
    echo '<p class="description">' . __('Set the padding using CSS format (e.g., 10px, 5px 10px).', 'direct-checkout-woo') . '</p>';
}

function dcw_border_radius_callback() {
    $value = get_option( 'dcw_border_radius', '5' );
    echo '<input type="number" class="regular-text" id="dcw_border_radius" name="dcw_border_radius" value="' . esc_attr( $value ) . '" style="width: 80px;" /> px';
    echo '<p class="description">' . __('Set the corner roundness in pixels.', 'direct-checkout-woo') . '</p>';
}

function dcw_margin_callback() {
    $value = get_option( 'dcw_margin', '0px' );
    echo '<input type="text" class="regular-text" id="dcw_margin" name="dcw_margin" value="' . esc_attr( $value ) . '" placeholder="e.g., 0px 5px" />';
    echo '<p class="description">' . __('Set the margin using CSS format (e.g., 10px, 5px 10px).', 'direct-checkout-woo') . '</p>';
}


/**
 * Enqueue admin scripts and styles.
 */
function dcw_enqueue_admin_scripts( $hook ) {
    // Only load on our settings page
    if ( 'woocommerce_page_direct-checkout-settings' !== $hook ) {
        return;
    }
    wp_enqueue_style(
        'dcw-admin-css',
        plugin_dir_url( __FILE__ ) . '../assets/css/admin-settings.css',
        array(),
        '1.5.0'
    );
    wp_enqueue_style( 'wp-color-picker' );
    wp_enqueue_script(
        'dcw-admin-js',
        plugin_dir_url( __FILE__ ) . '../assets/js/admin-settings.js',
        array( 'jquery', 'wp-color-picker' ), // Ensure jQuery is a dependency
        '1.5.0',
        true
    );
}
add_action( 'admin_enqueue_scripts', 'dcw_enqueue_admin_scripts' );
