<?php
/**
 * Plugin Name:       Custom Product Description
 * Description:       Adds repeatable, customizable description sections to WooCommerce products.
 * Version:           2.2.1
 * Author:            Ravi Raj
 * Author URI:        https://raviverse.com
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       cpd
 * Domain Path:       /languages
 *
 * WC requires at least: 3.0.0
 * WC tested up to: 8.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Custom_Product_Description {

    public function __construct() {
        if ( ! is_admin() ) {
            add_action( 'wp', [ $this, 'display_frontend_sections' ] );
            add_shortcode( 'custom_product_description', [ $this, 'render_shortcode' ] );
        } else {
            add_action( 'add_meta_boxes', [ $this, 'add_meta_box' ] );
            add_action( 'save_post_product', [ $this, 'save_meta_box_data' ] );
            add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_scripts' ] );
        }
    }

    public function enqueue_admin_scripts( $hook ) {
        global $post;
        if ( ( $hook == 'post-new.php' || $hook == 'post.php' ) && isset($post->post_type) && 'product' === $post->post_type ) {
            wp_enqueue_media();
            wp_enqueue_script( 'jquery-ui-sortable' );
            wp_add_inline_style( 'wp-admin', $this->get_admin_css() );
            wp_add_inline_script( 'jquery-core', $this->get_admin_js() );
        }
    }

    public function add_meta_box() {
        add_meta_box('custom_product_description_metabox', __( 'Custom Product Description', 'cpd' ), [ $this, 'render_meta_box' ], 'product', 'normal', 'high' );
    }

    public function render_meta_box( $post ) {
        wp_nonce_field( 'cpd_save_meta_box_data', 'cpd_meta_box_nonce' );
        $descriptions = get_post_meta( $post->ID, '_cpd_descriptions', true );
        $settings = get_post_meta( $post->ID, '_cpd_settings', true );
        $settings = wp_parse_args( $settings, [
            'title_size'        => '36', 'title_color' => '#1d1d1f', 'p_size' => '16', 'p_color' => '#555555',
            'cta_bg_color'      => '#0071e3', 'cta_text_color' => '#ffffff', 'h_align' => 'space-between',
            'v_align'           => 'center', 'placement' => 'after_description', 'container_width' => 'full-width',
            'text_align'        => 'left', 'content_animation' => 'none', 'image_animation' => 'none',
            'animation_once'    => 0, 'animation_mirror' => 1, 'animation_duration' => 800, 'animation_delay' => 0,
            'header_enable' => 0, 'header_image_id' => '', 'header_image_width' => '200', 'header_image_original_width' => 0, 'header_image_align' => 'center',
            'header_heading_enable' => 0, 'header_heading_text' => '', 'header_heading_size' => '42', 'header_heading_color' => '#1d1d1f', 'header_heading_align' => 'center', 'header_heading_font' => 'inherit',
            'header_p_enable' => 0, 'header_p_text' => '', 'header_p_size' => '18', 'header_p_color' => '#555555', 'header_p_align' => 'center', 'header_p_font' => 'inherit',
            'header_sep_enable' => 0, 'header_sep_color' => '#dddddd', 'header_sep_style' => 'solid', 'header_sep_thickness' => '1', 'header_sep_width' => '50',
            'header_element_order' => 'image,heading,paragraph,separator'
        ]);
        ?>
        <div class="cpd-container">
            <ul class="cpd-tabs">
                <li class="active"><a href="#cpd-tab-descriptions"><?php _e( 'Descriptions', 'cpd' ); ?></a></li>
                <li><a href="#cpd-tab-settings"><?php _e( 'Settings', 'cpd' ); ?></a></li>
            </ul>

            <div id="cpd-tab-descriptions" class="cpd-tab-content active">
                <div id="cpd-repeater-container">
                    <?php
                    if ( ! empty( $descriptions ) && is_array( $descriptions ) ) {
                        foreach ( $descriptions as $index => $desc ) $this->render_repeater_field( $index, $desc );
                    } else {
                        $this->render_repeater_field( 0, [] );
                    } ?>
                </div>
                <div class="cpd-actions-bottom"><button type="button" class="button button-primary" id="cpd-add-new"><?php _e( 'Add New Section', 'cpd' ); ?></button></div>
                <div id="cpd-template" style="display:none;"><?php $this->render_repeater_field( '__INDEX__', [], true ); ?></div>
            </div>

            <div id="cpd-tab-settings" class="cpd-tab-content">
                
                <h3><label><input type="checkbox" name="cpd_settings[header_enable]" value="1" class="cpd-toggle-trigger" data-target="#cpd-header-settings" <?php checked( $settings['header_enable'], 1 ); ?>> <?php _e( 'Enable Header Section', 'cpd' ); ?></label></h3>
                <div id="cpd-header-settings" class="cpd-toggle-content" <?php if(empty($settings['header_enable'])) echo 'style="display:none;"'; ?>>
                    <h4><?php _e('Header Element Order', 'cpd'); ?></h4>
                    <p class="description"><?php _e('Drag and drop to reorder the header elements.', 'cpd'); ?></p>
                    <?php
                        $order = explode(',', $settings['header_element_order']);
                        $all_elements = ['image' => 'Header Image', 'heading' => 'Header Heading', 'paragraph' => 'Header Paragraph', 'separator' => 'Separator'];
                    ?>
                    <ul id="cpd-header-order-sortable">
                        <?php foreach($order as $element_key) : if(isset($all_elements[$element_key])) : ?>
                            <li data-element="<?php echo esc_attr($element_key); ?>"><?php echo esc_html($all_elements[$element_key]); ?></li>
                        <?php endif; endforeach; ?>
                    </ul>
                    <input type="hidden" id="cpd_header_element_order_input" name="cpd_settings[header_element_order]" value="<?php echo esc_attr($settings['header_element_order']); ?>">

                    <table class="form-table">
                        <tr><th><label><input type="checkbox" name="cpd_settings[header_image_id]" value="1" class="cpd-toggle-trigger" data-target=".cpd-header-image-options" <?php checked( !empty($settings['header_image_id']), 1 ); ?>> <?php _e('Header Image', 'cpd'); ?></label></th><td class="cpd-header-image-options" <?php if(empty($settings['header_image_id'])) echo 'style="display:none;"'; ?>>
                            <?php $header_image_url = $settings['header_image_id'] ? wp_get_attachment_image_url( $settings['header_image_id'], 'medium' ) : ''; ?>
                            <div class="cpd-image-uploader">
                                <div class="cpd-image-preview"><img src="<?php echo esc_url( $header_image_url ); ?>" style="<?php echo $header_image_url ? '' : 'display:none;'; ?>"></div>
                                <input type="hidden" name="cpd_settings[header_image_id]" value="<?php echo esc_attr( $settings['header_image_id'] ); ?>" class="cpd-image-id">
                                <button type="button" class="button cpd-upload-btn"><?php _e( 'Select Image', 'cpd' ); ?></button>
                                <button type="button" class="button button-link-delete cpd-remove-img-btn" style="<?php echo $header_image_url ? '' : 'display:none;'; ?>"><?php _e( 'Remove Image', 'cpd' ); ?></button>
                            </div>
                            <p><label><input type="checkbox" name="cpd_settings[header_image_original_width]" value="1" <?php checked( $settings['header_image_original_width'], 1 ); ?>> <?php _e('Use original width', 'cpd'); ?></label></p>
                            <p><label><?php _e('Max Width (px)', 'cpd'); ?></label> <input type="number" name="cpd_settings[header_image_width]" value="<?php echo esc_attr($settings['header_image_width']); ?>"></p>
                            <p><label><?php _e('Alignment', 'cpd'); ?></label> <select name="cpd_settings[header_image_align]"><option value="left" <?php selected($settings['header_image_align'], 'left'); ?>>Left</option><option value="center" <?php selected($settings['header_image_align'], 'center'); ?>>Center</option><option value="right" <?php selected($settings['header_image_align'], 'right'); ?>>Right</option></select></p>
                        </td></tr>
                        <tr><th><label><input type="checkbox" name="cpd_settings[header_heading_enable]" value="1" class="cpd-toggle-trigger" data-target=".cpd-header-heading-options" <?php checked( $settings['header_heading_enable'], 1 ); ?>> <?php _e('Header Heading', 'cpd'); ?></label></th><td class="cpd-header-heading-options" <?php if(empty($settings['header_heading_enable'])) echo 'style="display:none;"'; ?>>
                            <p><textarea name="cpd_settings[header_heading_text]" class="widefat" rows="2"><?php echo esc_textarea($settings['header_heading_text']); ?></textarea></p>
                            <p><label><?php _e('Font Family', 'cpd'); ?></label> <?php $this->render_font_dropdown('header_heading_font', $settings['header_heading_font']); ?></p>
                            <p><label><?php _e('Font Size (px)', 'cpd'); ?></label> <input type="number" name="cpd_settings[header_heading_size]" value="<?php echo esc_attr($settings['header_heading_size']); ?>"></p>
                            <p><label><?php _e('Font Color', 'cpd'); ?></label> <input type="color" name="cpd_settings[header_heading_color]" value="<?php echo esc_attr($settings['header_heading_color']); ?>"></p>
                            <p><label><?php _e('Alignment', 'cpd'); ?></label> <select name="cpd_settings[header_heading_align]"><option value="left" <?php selected($settings['header_heading_align'], 'left'); ?>>Left</option><option value="center" <?php selected($settings['header_heading_align'], 'center'); ?>>Center</option><option value="right" <?php selected($settings['header_heading_align'], 'right'); ?>>Right</option></select></p>
                        </td></tr>
                        <tr><th><label><input type="checkbox" name="cpd_settings[header_p_enable]" value="1" class="cpd-toggle-trigger" data-target=".cpd-header-p-options" <?php checked( $settings['header_p_enable'], 1 ); ?>> <?php _e('Header Paragraph', 'cpd'); ?></label></th><td class="cpd-header-p-options" <?php if(empty($settings['header_p_enable'])) echo 'style="display:none;"'; ?>>
                            <p><textarea name="cpd_settings[header_p_text]" class="widefat" rows="4"><?php echo esc_textarea($settings['header_p_text']); ?></textarea></p>
                            <p><label><?php _e('Font Family', 'cpd'); ?></label> <?php $this->render_font_dropdown('header_p_font', $settings['header_p_font']); ?></p>
                            <p><label><?php _e('Font Size (px)', 'cpd'); ?></label> <input type="number" name="cpd_settings[header_p_size]" value="<?php echo esc_attr($settings['header_p_size']); ?>"></p>
                            <p><label><?php _e('Font Color', 'cpd'); ?></label> <input type="color" name="cpd_settings[header_p_color]" value="<?php echo esc_attr($settings['header_p_color']); ?>"></p>
                            <p><label><?php _e('Alignment', 'cpd'); ?></label> <select name="cpd_settings[header_p_align]"><option value="left" <?php selected($settings['header_p_align'], 'left'); ?>>Left</option><option value="center" <?php selected($settings['header_p_align'], 'center'); ?>>Center</option><option value="right" <?php selected($settings['header_p_align'], 'right'); ?>>Right</option></select></p>
                        </td></tr>
                        <tr><th><label><input type="checkbox" name="cpd_settings[header_sep_enable]" value="1" class="cpd-toggle-trigger" data-target=".cpd-header-sep-options" <?php checked( $settings['header_sep_enable'], 1 ); ?>> <?php _e('Separator', 'cpd'); ?></label></th><td class="cpd-header-sep-options" <?php if(empty($settings['header_sep_enable'])) echo 'style="display:none;"'; ?>>
                            <p><label><?php _e('Color', 'cpd'); ?></label> <input type="color" name="cpd_settings[header_sep_color]" value="<?php echo esc_attr($settings['header_sep_color']); ?>"></p>
                            <p><label><?php _e('Style', 'cpd'); ?></label> <select name="cpd_settings[header_sep_style]"><option value="solid" <?php selected($settings['header_sep_style'], 'solid'); ?>>Solid</option><option value="dashed" <?php selected($settings['header_sep_style'], 'dashed'); ?>>Dashed</option><option value="dotted" <?php selected($settings['header_sep_style'], 'dotted'); ?>>Dotted</option><option value="double" <?php selected($settings['header_sep_style'], 'double'); ?>>Double</option><option value="groove" <?php selected($settings['header_sep_style'], 'groove'); ?>>Groove</option><option value="ridge" <?php selected($settings['header_sep_style'], 'ridge'); ?>>Ridge</option></select></p>
                            <p><label><?php _e('Thickness (px)', 'cpd'); ?></label> <input type="number" name="cpd_settings[header_sep_thickness]" value="<?php echo esc_attr($settings['header_sep_thickness']); ?>"></p>
                            <p><label><?php _e('Width (%)', 'cpd'); ?></label> <input type="number" name="cpd_settings[header_sep_width]" value="<?php echo esc_attr($settings['header_sep_width']); ?>"></p>
                        </td></tr>
                    </table>
                </div>

                <h3><?php _e( 'Section Appearance Options', 'cpd' ); ?></h3>
                <table class="form-table">
                    <tr><th><label for="cpd_title_size"><?php _e( 'Title Font Size (px)', 'cpd' ); ?></label></th><td><input type="number" id="cpd_title_size" name="cpd_settings[title_size]" value="<?php echo esc_attr( $settings['title_size'] ); ?>"></td></tr>
                    <tr><th><label for="cpd_title_color"><?php _e( 'Title Font Color', 'cpd' ); ?></label></th><td><input type="color" id="cpd_title_color" name="cpd_settings[title_color]" value="<?php echo esc_attr( $settings['title_color'] ); ?>"></td></tr>
                    <tr><th><label for="cpd_p_size"><?php _e( 'Paragraph Font Size (px)', 'cpd' ); ?></label></th><td><input type="number" id="cpd_p_size" name="cpd_settings[p_size]" value="<?php echo esc_attr( $settings['p_size'] ); ?>"></td></tr>
                    <tr><th><label for="cpd_p_color"><?php _e( 'Paragraph Font Color', 'cpd' ); ?></label></th><td><input type="color" id="cpd_p_color" name="cpd_settings[p_color]" value="<?php echo esc_attr( $settings['p_color'] ); ?>"></td></tr>
                    <tr><th><label for="cpd_cta_bg_color"><?php _e( 'CTA Background Color', 'cpd' ); ?></label></th><td><input type="color" id="cpd_cta_bg_color" name="cpd_settings[cta_bg_color]" value="<?php echo esc_attr( $settings['cta_bg_color'] ); ?>"></td></tr>
                    <tr><th><label for="cpd_cta_text_color"><?php _e( 'CTA Text Color', 'cpd' ); ?></label></th><td><input type="color" id="cpd_cta_text_color" name="cpd_settings[cta_text_color]" value="<?php echo esc_attr( $settings['cta_text_color'] ); ?>"></td></tr>
                    <tr><th><label for="cpd_text_align"><?php _e( 'Text Alignment', 'cpd' ); ?></label></th><td>
                        <select name="cpd_settings[text_align]" id="cpd_text_align">
                            <option value="left" <?php selected( $settings['text_align'], 'left' ); ?>><?php _e( 'Left', 'cpd' ); ?></option>
                            <option value="center" <?php selected( $settings['text_align'], 'center' ); ?>><?php _e( 'Center', 'cpd' ); ?></option>
                            <option value="right" <?php selected( $settings['text_align'], 'right' ); ?>><?php _e( 'Right', 'cpd' ); ?></option>
                        </select>
                    </td></tr>
                </table>
                
                 <h3><?php _e( 'Animation Options', 'cpd' ); ?></h3>
                 <table class="form-table">
                    <?php $animation_options = ['none' => 'None', 'fade-up' => 'Fade Up', 'fade-down' => 'Fade Down', 'fade-right' => 'Fade Right', 'fade-left' => 'Fade Left', 'zoom-in' => 'Zoom In', 'zoom-out' => 'Zoom Out', 'flip-left' => 'Flip Left', 'flip-right' => 'Flip Right']; ?>
                    <tr><th><label for="cpd_content_animation"><?php _e( 'Content Animation', 'cpd' ); ?></label></th><td>
                        <select name="cpd_settings[content_animation]" id="cpd_content_animation">
                            <?php foreach($animation_options as $val => $label) : ?><option value="<?php echo esc_attr($val); ?>" <?php selected( $settings['content_animation'], $val ); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?>
                        </select>
                    </td></tr>
                     <tr><th><label for="cpd_image_animation"><?php _e( 'Image Animation', 'cpd' ); ?></label></th><td>
                        <select name="cpd_settings[image_animation]" id="cpd_image_animation">
                            <?php foreach($animation_options as $val => $label) : ?><option value="<?php echo esc_attr($val); ?>" <?php selected( $settings['image_animation'], $val ); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?>
                        </select>
                    </td></tr>
                    <tr><th><label><?php _e( 'Animation Behavior', 'cpd' ); ?></label></th><td>
                        <fieldset>
                            <label><input type="checkbox" name="cpd_settings[animation_once]" value="1" <?php checked( $settings['animation_once'], 1 ); ?>> <?php _e( 'Animate sections only once', 'cpd' ); ?></label><br>
                            <label><input type="checkbox" name="cpd_settings[animation_mirror]" value="1" <?php checked( $settings['animation_mirror'], 1 ); ?>> <?php _e( 'Mirror animation on scroll out', 'cpd' ); ?></label>
                            <p class="description"><?php _e( 'Mirroring plays animations in reverse when you scroll up past them.', 'cpd' ); ?></p>
                        </fieldset>
                    </td></tr>
                    <tr><th><?php _e( 'Animation Timing', 'cpd' ); ?></th><td>
                        <p style="margin-top: 0;"><label for="cpd_animation_duration" style="display:inline-block; width:100px;"><?php _e('Duration (ms)', 'cpd'); ?></label><input type="number" step="50" id="cpd_animation_duration" name="cpd_settings[animation_duration]" value="<?php echo esc_attr( $settings['animation_duration'] ); ?>"></p>
                        <p><label for="cpd_animation_delay" style="display:inline-block; width:100px;"><?php _e('Delay (ms)', 'cpd'); ?></label><input type="number" step="50" id="cpd_animation_delay" name="cpd_settings[animation_delay]" value="<?php echo esc_attr( $settings['animation_delay'] ); ?>"></p>
                        <p><label for="cpd_animation_offset" style="display:inline-block; width:100px;"><?php _e('Offset (px)', 'cpd'); ?></label><input type="number" step="10" id="cpd_animation_offset" name="cpd_settings[animation_offset]" value="<?php echo esc_attr( $settings['animation_offset'] ); ?>"></p>
                    </td></tr>
                 </table>

                 <h3><?php _e( 'Layout Options', 'cpd' ); ?></h3>
                 <table class="form-table">
                    <tr><th><label for="cpd_container_width"><?php _e( 'Container Width', 'cpd' ); ?></label></th><td>
                        <select name="cpd_settings[container_width]" id="cpd_container_width">
                            <option value="theme-default" <?php selected( $settings['container_width'], 'theme-default' ); ?>><?php _e( 'Theme Default', 'cpd' ); ?></option>
                            <option value="full-width" <?php selected( $settings['container_width'], 'full-width' ); ?>><?php _e( 'Full Width (100%)', 'cpd' ); ?></option>
                            <option value="wide" <?php selected( $settings['container_width'], 'wide' ); ?>><?php _e( 'Wide (90%)', 'cpd' ); ?></option>
                            <option value="standard" <?php selected( $settings['container_width'], 'standard' ); ?>><?php _e( 'Standard (80%)', 'cpd' ); ?></option>
                            <option value="narrow" <?php selected( $settings['container_width'], 'narrow' ); ?>><?php _e( 'Narrow (65%)', 'cpd' ); ?></option>
                            <option value="extra-narrow" <?php selected( $settings['container_width'], 'extra-narrow' ); ?>><?php _e( 'Extra Narrow (50%)', 'cpd' ); ?></option>
                        </select>
                        <p class="description"><?php _e('Controls the width relative to the theme\'s content area.', 'cpd'); ?></p>
                    </td></tr>
                    <tr><th><label for="cpd_h_align"><?php _e( 'Horizontal Alignment', 'cpd' ); ?></label></th><td>
                        <select name="cpd_settings[h_align]" id="cpd_h_align">
                            <option value="flex-start" <?php selected( $settings['h_align'], 'flex-start' ); ?>><?php _e( 'Left', 'cpd' ); ?></option>
                            <option value="center" <?php selected( $settings['h_align'], 'center' ); ?>><?php _e( 'Center', 'cpd' ); ?></option>
                            <option value="flex-end" <?php selected( $settings['h_align'], 'flex-end' ); ?>><?php _e( 'Right', 'cpd' ); ?></option>
                            <option value="space-between" <?php selected( $settings['h_align'], 'space-between' ); ?>><?php _e( 'Space Between', 'cpd' ); ?></option>
                        </select>
                        <p class="description"><?php _e('Aligns the columns within the container.', 'cpd'); ?></p>
                    </td></tr>
                    <tr><th><label for="cpd_v_align"><?php _e( 'Vertical Alignment', 'cpd' ); ?></label></th><td>
                        <select name="cpd_settings[v_align]" id="cpd_v_align">
                            <option value="flex-start" <?php selected( $settings['v_align'], 'flex-start' ); ?>><?php _e( 'Top', 'cpd' ); ?></option>
                            <option value="center" <?php selected( $settings['v_align'], 'center' ); ?>><?php _e( 'Middle', 'cpd' ); ?></option>
                            <option value="flex-end" <?php selected( $settings['v_align'], 'flex-end' ); ?>><?php _e( 'Bottom', 'cpd' ); ?></option>
                        </select>
                    </td></tr>
                </table>

                 <h3><?php _e( 'Placement Options', 'cpd' ); ?></h3>
                 <table class="form-table">
                     <tr><th><label for="cpd_placement"><?php _e( 'Display Location', 'cpd' ); ?></label></th><td>
                        <select name="cpd_settings[placement]" id="cpd_placement">
                             <option value="none" <?php selected( $settings['placement'], 'none' ); ?>><?php _e( 'Do not display (use shortcode)', 'cpd' ); ?></option>
                             <option value="before_short_description" <?php selected( $settings['placement'], 'before_short_description' ); ?>><?php _e( 'Before Short Description', 'cpd' ); ?></option>
                             <option value="after_short_description" <?php selected( $settings['placement'], 'after_short_description' ); ?>><?php _e( 'After Short Description', 'cpd' ); ?></option>
                             <option value="before_description" <?php selected( $settings['placement'], 'before_description' ); ?>><?php _e( 'Before Main Description', 'cpd' ); ?></option>
                             <option value="inside_description" <?php selected( $settings['placement'], 'inside_description' ); ?>><?php _e( 'Inside Description (at the end)', 'cpd' ); ?></option>
                             <option value="after_description" <?php selected( $settings['placement'], 'after_description' ); ?>><?php _e( 'After Main Description/Tabs', 'cpd' ); ?></option>
                        </select>
                        <p class="description"><?php _e('You can also use the shortcode', 'cpd'); ?> <code>[custom_product_description]</code> <?php _e('to display anywhere.', 'cpd'); ?></p>
                     </td></tr>
                 </table>
            </div>
        </div>
        <?php
    }

    private function render_repeater_field( $index, $data = [], $is_template = false ) {
        $data = wp_parse_args( $data, ['title' => '','paragraph' => '','image_id' => '','cta_enable'=> false,'cta_name' => '','cta_link' => '','style' => 'left_to_right', 'mobile_order' => 'text_first']);
        $image_url = $data['image_id'] ? wp_get_attachment_image_url( $data['image_id'], 'medium' ) : '';
        $disabled = $is_template ? 'disabled="disabled"' : '';
        ?>
        <div class="cpd-section">
            <div class="cpd-section-header">
                <span class="cpd-drag-handle">☰</span><strong class="cpd-section-title"><?php _e('Section', 'cpd'); ?> <?php echo (int)$index + 1; ?></strong>
                <div class="cpd-section-actions"><button type="button" class="button cpd-copy-section"><?php _e( 'Copy', 'cpd' ); ?></button><button type="button" class="button button-link-delete cpd-remove-section"><?php _e( 'Remove', 'cpd' ); ?></button></div>
            </div>
            <div class="cpd-section-content">
                <p><label><?php _e( 'Title', 'cpd' ); ?></label><input type="text" name="cpd_descriptions[<?php echo $index; ?>][title]" value="<?php echo esc_attr( $data['title'] ); ?>" class="widefat" <?php echo $disabled; ?>></p>
                <p><label><?php _e( 'Paragraph', 'cpd' ); ?></label><textarea name="cpd_descriptions[<?php echo $index; ?>][paragraph]" class="widefat" rows="4" <?php echo $disabled; ?>><?php echo esc_textarea( $data['paragraph'] ); ?></textarea></p>
                <div class="cpd-image-uploader">
                    <label><?php _e( 'Image', 'cpd' ); ?></label>
                    <div class="cpd-image-preview"><img src="<?php echo esc_url( $image_url ); ?>" style="<?php echo $image_url ? '' : 'display:none;'; ?>"></div>
                    <input type="hidden" name="cpd_descriptions[<?php echo $index; ?>][image_id]" value="<?php echo esc_attr( $data['image_id'] ); ?>" class="cpd-image-id" <?php echo $disabled; ?>>
                    <button type="button" class="button cpd-upload-btn"><?php _e( 'Select Image', 'cpd' ); ?></button><button type="button" class="button button-link-delete cpd-remove-img-btn" style="<?php echo $image_url ? '' : 'display:none;'; ?>"><?php _e( 'Remove Image', 'cpd' ); ?></button>
                    <p class="description"><?php _e( 'Image will be displayed at a fixed height. For best results, use a landscape orientation.', 'cpd' ); ?></p>
                </div>
                <div class="cpd-cta-section">
                     <label><input type="checkbox" name="cpd_descriptions[<?php echo $index; ?>][cta_enable]" value="1" class="cpd-cta-enable" <?php checked( $data['cta_enable'], 1 ); ?> <?php echo $disabled; ?>> <?php _e( 'Enable Call to Action (CTA)', 'cpd' ); ?></label>
                     <div class="cpd-cta-fields" style="<?php echo $data['cta_enable'] ? '' : 'display:none;'; ?>">
                        <p><label><?php _e( 'CTA Name', 'cpd' ); ?></label><input type="text" name="cpd_descriptions[<?php echo $index; ?>][cta_name]" value="<?php echo esc_attr( $data['cta_name'] ); ?>" class="widefat" <?php echo $disabled; ?>></p>
                        <p><label><?php _e( 'CTA Link', 'cpd' ); ?></label><input type="url" name="cpd_descriptions[<?php echo $index; ?>][cta_link]" value="<?php echo esc_url( $data['cta_link'] ); ?>" class="widefat" <?php echo $disabled; ?>></p>
                     </div>
                </div>
                <p>
                    <label><?php _e( 'Style (Desktop)', 'cpd' ); ?></label>
                    <select name="cpd_descriptions[<?php echo $index; ?>][style]" <?php echo $disabled; ?>>
                        <option value="left_to_right" <?php selected( $data['style'], 'left_to_right' ); ?>><?php _e( 'Text | Image', 'cpd' ); ?></option>
                        <option value="right_to_left" <?php selected( $data['style'], 'right_to_left' ); ?>><?php _e( 'Image | Text', 'cpd' ); ?></option>
                    </select>
                </p>
                 <p>
                    <label><?php _e( 'Mobile Stacking Order', 'cpd' ); ?></label>
                    <select name="cpd_descriptions[<?php echo $index; ?>][mobile_order]" <?php echo $disabled; ?>>
                        <option value="text_first" <?php selected( $data['mobile_order'], 'text_first' ); ?>><?php _e( 'Text First', 'cpd' ); ?></option>
                        <option value="image_first" <?php selected( $data['mobile_order'], 'image_first' ); ?>><?php _e( 'Image First', 'cpd' ); ?></option>
                    </select>
                </p>
            </div>
        </div>
    <?php }

    public function save_meta_box_data( $post_id ) {
        if ( ! isset( $_POST['cpd_meta_box_nonce'] ) || ! wp_verify_nonce( $_POST['cpd_meta_box_nonce'], 'cpd_save_meta_box_data' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) return;
        
        if ( isset( $_POST['cpd_descriptions'] ) ) {
            $descriptions_data = [];
            foreach ( $_POST['cpd_descriptions'] as $desc ) {
                $descriptions_data[] = [
                    'title' => sanitize_text_field( $desc['title'] ),
                    'paragraph' => sanitize_textarea_field( $desc['paragraph'] ),
                    'image_id' => absint( $desc['image_id'] ),
                    'cta_enable'=> isset( $desc['cta_enable'] ) ? 1 : 0,
                    'cta_name' => sanitize_text_field( $desc['cta_name'] ),
                    'cta_link' => esc_url_raw( $desc['cta_link'] ),
                    'style' => sanitize_text_field( $desc['style'] ),
                    'mobile_order' => sanitize_text_field( $desc['mobile_order'] )
                ];
            }
            update_post_meta( $post_id, '_cpd_descriptions', $descriptions_data );
        } else { delete_post_meta( $post_id, '_cpd_descriptions' ); }
        
        if ( isset( $_POST['cpd_settings'] ) ) {
            $settings = $_POST['cpd_settings'];
            $sanitized_settings = [
                'title_size'        => absint($settings['title_size']), 'title_color' => sanitize_hex_color($settings['title_color']),
                'p_size'            => absint($settings['p_size']), 'p_color' => sanitize_hex_color($settings['p_color']),
                'cta_bg_color'      => sanitize_hex_color($settings['cta_bg_color']), 'cta_text_color' => sanitize_hex_color($settings['cta_text_color']),
                'text_align'        => sanitize_text_field($settings['text_align']),
                'content_animation' => sanitize_text_field($settings['content_animation']), 'image_animation' => sanitize_text_field($settings['image_animation']),
                'animation_once'    => isset( $settings['animation_once'] ) ? 1 : 0,
                'animation_mirror'  => isset( $settings['animation_mirror'] ) ? 1 : 0,
                'animation_duration'=> absint($settings['animation_duration']), 'animation_delay' => absint($settings['animation_delay']),
                'animation_offset'  => absint($settings['animation_offset']),
                'container_width'   => sanitize_text_field($settings['container_width']), 'h_align' => sanitize_text_field($settings['h_align']),
                'v_align'           => sanitize_text_field($settings['v_align']), 'placement' => sanitize_text_field($settings['placement']),
                'header_enable' => isset( $settings['header_enable'] ) ? 1 : 0,
                'header_image_id' => isset( $settings['header_image_id'] ) ? absint($settings['header_image_id']) : 0,
                'header_image_original_width' => isset( $settings['header_image_original_width'] ) ? 1 : 0,
                'header_image_width' => absint($settings['header_image_width']), 'header_image_align' => sanitize_text_field($settings['header_image_align']),
                'header_heading_enable' => isset( $settings['header_heading_enable'] ) ? 1 : 0,
                'header_heading_text' => sanitize_textarea_field($settings['header_heading_text']), 'header_heading_size' => absint($settings['header_heading_size']),
                'header_heading_color' => sanitize_hex_color($settings['header_heading_color']), 'header_heading_align' => sanitize_text_field($settings['header_heading_align']), 'header_heading_font' => sanitize_text_field($settings['header_heading_font']),
                'header_p_enable' => isset( $settings['header_p_enable'] ) ? 1 : 0,
                'header_p_text' => sanitize_textarea_field($settings['header_p_text']), 'header_p_size' => absint($settings['header_p_size']),
                'header_p_color' => sanitize_hex_color($settings['header_p_color']), 'header_p_align' => sanitize_text_field($settings['header_p_align']), 'header_p_font' => sanitize_text_field($settings['header_p_font']),
                'header_sep_enable' => isset( $settings['header_sep_enable'] ) ? 1 : 0,
                'header_sep_color' => sanitize_hex_color($settings['header_sep_color']), 'header_sep_style' => sanitize_text_field($settings['header_sep_style']),
                'header_sep_thickness' => absint($settings['header_sep_thickness']), 'header_sep_width' => absint($settings['header_sep_width']),
                'header_element_order' => sanitize_text_field($settings['header_element_order'])
            ];
            update_post_meta( $post_id, '_cpd_settings', $sanitized_settings );
        }
    }

    public function display_frontend_sections() {
        if ( ! is_product() ) return;
        $settings = get_post_meta( get_the_ID(), '_cpd_settings', true );
        $placement = $settings['placement'] ?? 'none';
        
        $hook_map = [
            'before_short_description' => ['woocommerce_single_product_summary', 15],
            'after_short_description'  => ['woocommerce_single_product_summary', 25],
            'after_description'        => ['woocommerce_after_single_product_summary', 15]
        ];

        if (array_key_exists($placement, $hook_map)) {
            add_action( $hook_map[$placement][0], [ $this, 'render_frontend_html' ], $hook_map[$placement][1] );
        } elseif ( $placement === 'before_description' ) {
            add_filter( 'the_content', [ $this, 'prepend_to_main_description' ], 10 );
        } elseif ( $placement === 'inside_description' ) {
            add_filter( 'the_content', [ $this, 'append_to_main_description' ], 10 );
        }
    }

    public function prepend_to_main_description( $content ) {
        if ( is_product() && in_the_loop() && is_main_query() ) {
            ob_start();
            $this->render_frontend_html( get_the_ID() );
            $custom_html = ob_get_clean();
            remove_filter( 'the_content', [ $this, 'prepend_to_main_description' ], 10 );
            return $custom_html . $content;
        }
        return $content;
    }

    public function append_to_main_description( $content ) {
        if ( is_product() && in_the_loop() && is_main_query() ) {
            ob_start();
            $this->render_frontend_html( get_the_ID() );
            $custom_html = ob_get_clean();
            remove_filter( 'the_content', [ $this, 'append_to_main_description' ], 10 );
            return $content . $custom_html;
        }
        return $content;
    }

    public function render_shortcode( $atts ) {
        $atts = shortcode_atts( [ 'id' => get_the_ID() ], $atts, 'custom_product_description' );
        ob_start(); $this->render_frontend_html( $atts['id'] ); return ob_get_clean();
    }

    public function render_frontend_html( $post_id = null ) {
        if ( ! $post_id ) $post_id = get_the_ID();
        $descriptions = get_post_meta( $post_id, '_cpd_descriptions', true );
        $settings = get_post_meta( $post_id, '_cpd_settings', true );
        $settings = wp_parse_args( $settings, [ 'container_width' => 'full-width', 'h_align' => 'space-between', 'v_align' => 'center', 'text_align' => 'left', 'content_animation' => 'none', 'image_animation' => 'none', 'animation_once' => 0, 'animation_mirror' => 1, 'animation_duration' => 800, 'animation_delay' => 0, 'animation_offset' => 0, 'header_element_order' => 'image,heading,paragraph,separator' ]);
        if ( empty($descriptions) && empty($settings['header_enable']) ) return;
        
        $this->enqueue_google_fonts($settings);

        $animations_enabled = ( $settings['content_animation'] !== 'none' ) || ( $settings['image_animation'] !== 'none' );
        if ($animations_enabled) {
            if (!wp_style_is('cpd-aos-css', 'enqueued')) {
                wp_enqueue_style('cpd-aos-css', 'https://unpkg.com/aos@2.3.1/dist/aos.css', [], '2.3.1');
            }

            if (!wp_script_is('cpd-custom-anim', 'enqueued')) {
                $script = "
                document.addEventListener('DOMContentLoaded', function() {
                    const cpdAnimationSettings = {
                        once: " . (!empty($settings['animation_once']) ? 'true' : 'false') . ",
                        mirror: " . (!empty($settings['animation_mirror']) ? 'true' : 'false') . "
                    };
                    const animatedElements = document.querySelectorAll('[data-aos]');
                    if (!animatedElements.length || typeof IntersectionObserver === 'undefined') return;

                    const observer = new IntersectionObserver((entries, observer) => {
                        entries.forEach(entry => {
                            const el = entry.target;
                            const duration = parseInt(el.getAttribute('data-aos-duration'), 10) || 800;
                            const delay = parseInt(el.getAttribute('data-aos-delay'), 10) || 0;
                            
                            el.style.transitionDuration = duration + 'ms';
                            el.style.transitionDelay = delay + 'ms';

                            if (entry.isIntersecting) {
                                el.classList.add('aos-animate');
                                if (cpdAnimationSettings.once) {
                                    observer.unobserve(el);
                                }
                            } else {
                                if (!cpdAnimationSettings.once) {
                                     el.classList.remove('aos-animate');
                                }
                            }
                        });
                    }, {
                        root: null,
                        rootMargin: '-50px 0px -10px 0px',
                        threshold: 0
                    });

                    animatedElements.forEach(el => observer.observe(el));
                });";
                
                wp_register_script('cpd-custom-anim', '', [], '1.9.1', true);
                wp_enqueue_script('cpd-custom-anim');
                wp_add_inline_script('cpd-custom-anim', $script);
            }
        }
        
        $style_id = 'cpd-styles-' . $post_id;
        if ( ! wp_style_is( $style_id, 'enqueued' ) ) {
            $header_img_width_css = !empty($settings['header_image_original_width']) ? 'width: auto; max-width: 100%;' : 'max-width: ' . absint($settings['header_image_width']) . 'px;';
            $custom_css = "
                .cpd-frontend-wrapper.cpd-width-theme-default {}
                .cpd-frontend-wrapper.cpd-width-full-width { max-width: 100%; }
                .cpd-frontend-wrapper.cpd-width-wide { max-width: 90%; }
                .cpd-frontend-wrapper.cpd-width-standard { max-width: 80%; }
                .cpd-frontend-wrapper.cpd-width-narrow { max-width: 65%; }
                .cpd-frontend-wrapper.cpd-width-extra-narrow { max-width: 50%; }
                .cpd-frontend-wrapper:not(.cpd-width-theme-default) { margin-left: auto; margin-right: auto; }
                .cpd-frontend-wrapper-{$post_id} { --cpd-gap: 40px; box-sizing: border-box; }
                .cpd-frontend-wrapper-{$post_id} * { box-sizing: border-box; }
                .cpd-frontend-wrapper-{$post_id} .cpd-frontend-title { font-size: {$settings['title_size']}px; color: {$settings['title_color']}; font-weight: 700; line-height: 1.2; margin: 0 0 15px 0; }
                .cpd-frontend-wrapper-{$post_id} .cpd-frontend-paragraph { font-size: {$settings['p_size']}px; color: {$settings['p_color']}; margin: 0 0 25px 0; }
                .cpd-frontend-wrapper-{$post_id} .cpd-frontend-cta { background-color: {$settings['cta_bg_color']}; color: {$settings['cta_text_color']}; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; transition: all 0.2s ease-in-out; }
                .cpd-frontend-wrapper-{$post_id} .cpd-frontend-cta:hover { transform: translateY(-2px); opacity: 0.95; }
                .cpd-frontend-wrapper-{$post_id} .cpd-frontend-cta::after { content: '→'; margin-left: 10px; font-size: 1.3em; line-height: 1; }
                .cpd-frontend-wrapper-{$post_id} .cpd-frontend-section { display: flex; flex-wrap: wrap; gap: var(--cpd-gap); margin-bottom: 50px; width: 100%; align-items: {$settings['v_align']}; justify-content: {$settings['h_align']}; }
                .cpd-frontend-wrapper-{$post_id} .cpd-frontend-content { flex-grow: 0; flex-shrink: 1; flex-basis: calc(50% - (var(--cpd-gap) / 2)); text-align: {$settings['text_align']}; }
                .cpd-frontend-wrapper-{$post_id} .cpd-frontend-image { flex-grow: 0; flex-shrink: 1; flex-basis: calc(50% - (var(--cpd-gap) / 2)); }
                .cpd-frontend-wrapper-{$post_id} .cpd-frontend-content > *:first-child { margin-top: 0; }
                .cpd-frontend-wrapper-{$post_id} .cpd-frontend-content > *:last-child { margin-bottom: 0; }
                .cpd-frontend-wrapper-{$post_id} .cpd-frontend-image img { width: 100%; height: 385px; object-fit: cover; display: block; border-radius: 12px; }
                
                .cpd-frontend-section.cpd-desktop-left_to_right .cpd-frontend-content { order: 1; }
                .cpd-frontend-section.cpd-desktop-left_to_right .cpd-frontend-image  { order: 2; }
                .cpd-frontend-section.cpd-desktop-right_to_left .cpd-frontend-content { order: 2; }
                .cpd-frontend-section.cpd-desktop-right_to_left .cpd-frontend-image  { order: 1; }

                .cpd-header-image-wrapper { text-align: {$settings['header_image_align']}; margin-bottom: 20px;  }
                .cpd-header-image-wrapper img { {$header_img_width_css} height: auto; display: inline-block; border-radius: 12px;}
                .cpd-header-heading { font-family: '{$settings['header_heading_font']}'; font-size: {$settings['header_heading_size']}px; color: {$settings['header_heading_color']}; text-align: {$settings['header_heading_align']}; margin: 0 0 15px 0; }
                .cpd-header-p { font-family: '{$settings['header_p_font']}'; font-size: {$settings['header_p_size']}px; color: {$settings['header_p_color']}; text-align: {$settings['header_p_align']}; margin: 0 0 20px 0; }
                .cpd-header-sep { border: 0; border-top: {$settings['header_sep_thickness']}px {$settings['header_sep_style']} {$settings['header_sep_color']}; width: {$settings['header_sep_width']}%; margin: 0 auto 40px auto; }
                
                @media (max-width: 768px) {
                    .cpd-frontend-wrapper-{$post_id} .cpd-frontend-section { flex-direction: column; }
                    .cpd-frontend-wrapper-{$post_id} .cpd-frontend-content,
                    .cpd-frontend-wrapper-{$post_id} .cpd-frontend-image { flex-basis: 100%; }
                    .cpd-frontend-wrapper-{$post_id} .cpd-frontend-image img { height: auto; }
                    .cpd-frontend-section.cpd-mobile-text_first .cpd-frontend-content { order: 1; }
                    .cpd-frontend-section.cpd-mobile-text_first .cpd-frontend-image  { order: 2; }
                    .cpd-frontend-section.cpd-mobile-image_first .cpd-frontend-content { order: 2; }
                    .cpd-frontend-section.cpd-mobile-image_first .cpd-frontend-image  { order: 1; }
                }
            ";
            wp_register_style( $style_id, false ); wp_enqueue_style( $style_id ); wp_add_inline_style( $style_id, $custom_css );
        }
        
        $width_class = 'cpd-width-' . esc_attr( $settings['container_width'] );
        
        echo "<div class='cpd-frontend-wrapper {$width_class} cpd-frontend-wrapper-{$post_id}'>";

        if ( ! empty( $settings['header_enable'] ) ) {
            $header_order = explode(',', $settings['header_element_order']);
            foreach ($header_order as $element) {
                switch ($element) {
                    case 'image':
                        if ( ! empty( $settings['header_image_id'] ) ) {
                            echo '<div class="cpd-header-image-wrapper">' . wp_get_attachment_image( $settings['header_image_id'], 'full' ) . '</div>';
                        }
                        break;
                    case 'heading':
                        if ( ! empty( $settings['header_heading_enable'] ) && ! empty( $settings['header_heading_text'] ) ) {
                            echo '<h2 class="cpd-header-heading">' . esc_html( $settings['header_heading_text'] ) . '</h2>';
                        }
                        break;
                    case 'paragraph':
                         if ( ! empty( $settings['header_p_enable'] ) && ! empty( $settings['header_p_text'] ) ) {
                            echo '<div class="cpd-header-p">' . wpautop( esc_html( $settings['header_p_text'] ) ) . '</div>';
                        }
                        break;
                    case 'separator':
                        if ( ! empty( $settings['header_sep_enable'] ) ) {
                            echo '<hr class="cpd-header-sep">';
                        }
                        break;
                }
            }
        }

        if ( ! empty( $descriptions ) ) {
            foreach ( $descriptions as $index => $desc ) {
                $desc = wp_parse_args( $desc, ['mobile_order' => 'text_first'] );
                $desktop_class = 'cpd-desktop-' . esc_attr( $desc['style'] );
                $mobile_class  = 'cpd-mobile-' . esc_attr( $desc['mobile_order'] );
                
                $duration_attr = ' data-aos-duration="' . absint($settings['animation_duration']) . '"';
                $delay_attr = ! empty($settings['animation_delay']) && $settings['animation_delay'] > 0 ? ' data-aos-delay="' . absint($settings['animation_delay']) . '"' : '';
                $content_anim_attr = ( $settings['content_animation'] !== 'none' ) ? 'data-aos="' . esc_attr($settings['content_animation']) . '"' . $duration_attr . $delay_attr : '';
                $image_anim_attr = ( $settings['image_animation'] !== 'none' ) ? 'data-aos="' . esc_attr($settings['image_animation']) . '"' . $duration_attr . $delay_attr : '';

                echo "<div class='cpd-frontend-section {$desktop_class} {$mobile_class}'>";
                echo "<div class='cpd-frontend-content' {$content_anim_attr}>";
                if ( ! empty( $desc['title'] ) ) echo "<h3 class='cpd-frontend-title'>" . esc_html( $desc['title'] ) . "</h3>";
                if ( ! empty( $desc['paragraph'] ) ) echo "<div class='cpd-frontend-paragraph'>" . wpautop( esc_html( $desc['paragraph'] ) ) . "</div>";
                if ( ! empty( $desc['cta_enable'] ) && ! empty( $desc['cta_name'] ) && ! empty( $desc['cta_link'] ) ) echo "<a href='" . esc_url( $desc['cta_link'] ) . "' class='cpd-frontend-cta'>" . esc_html( $desc['cta_name'] ) . "</a>";
                echo "</div>";
                if ( ! empty( $desc['image_id'] ) ) {
                    echo "<div class='cpd-frontend-image' {$image_anim_attr}>";
                    echo wp_get_attachment_image( $desc['image_id'], 'large' );
                    echo "</div>";
                }
                echo "</div>";
            }
        }
        echo "</div>";
    }
    
    private function get_admin_css() { return ".cpd-container{border:1px solid #ccd0d4}.cpd-tabs{display:flex;border-bottom:1px solid #ccd0d4;margin:0;padding:0}.cpd-tabs li{list-style:none;margin:0;border-right:1px solid #ccd0d4}.cpd-tabs li a{display:block;padding:10px 15px;text-decoration:none;color:#0073aa}.cpd-tabs li.active{background-color:#f0f0f1;border-bottom:1px solid #f0f0f1}.cpd-tabs li.active a{color:#23282d;font-weight:600}.cpd-tab-content{display:none;padding:20px}.cpd-tab-content.active{display:block}.cpd-section{border:1px solid #ccd0d4;margin-bottom:15px;background:#fff}.cpd-section-header{display:flex;align-items:center;padding:10px;background:#f0f0f1;border-bottom:1px solid #ccd0d4}.cpd-drag-handle{cursor:move;font-size:1.5em;color:#999;margin-right:10px}.cpd-section-title{flex-grow:1}.cpd-section-content{padding:15px}.cpd-section-content p,.cpd-section-content div{margin-top:0;margin-bottom:15px}.cpd-image-uploader .cpd-image-preview img{max-width:200px;max-height:200px;border:1px solid #ddd;margin-top:5px}#cpd-repeater-container .cpd-section:only-child .cpd-remove-section{display:none}.cpd-actions-bottom{padding-top:10px;border-top:1px solid #ccd0d4}.cpd-cta-fields{padding:10px;border:1px dashed #ccd0d4;margin-top:10px}#cpd-header-order-sortable{display:flex;gap:10px;padding:10px;background:#f9f9f9;border:1px solid #ddd;margin:0 0 20px 0;}#cpd-header-order-sortable li{cursor:move;padding:8px 12px;background:#fff;border:1px solid #ccc;border-radius:4px;list-style:none;margin:0;}"; }
    
    private function get_admin_js() {
        return <<<JS
        jQuery(document).ready(function($) {
            'use strict';

            $('.cpd-tabs a').on('click', function(e) {
                e.preventDefault();
                const target = $(this).attr('href');
                $('.cpd-tabs li').removeClass('active');
                $(this).parent().addClass('active');
                $('.cpd-tab-content').removeClass('active');
                $(target).addClass('active');
            });

            $('.cpd-toggle-trigger').on('change', function() {
                const target = $(this).data('target');
                if ($(this).is(':checked')) {
                    $(target).slideDown();
                } else {
                    $(target).slideUp();
                }
            });

            const repeaterContainer = $('#cpd-repeater-container');

            function reindexSections() {
                repeaterContainer.find('.cpd-section').each(function(index) {
                    $(this).find('.cpd-section-title').text('Section ' + (index + 1));
                    $(this).find('input, textarea, select').each(function() {
                        if (this.name) {
                            this.name = this.name.replace(/\[(\d+|__INDEX__)\]/, '[' + index + ']');
                        }
                    });
                });
            }

            repeaterContainer.sortable({
                handle: '.cpd-drag-handle',
                stop: function() {
                    reindexSections();
                }
            });

            $('#cpd-header-order-sortable').sortable({
                update: function() {
                    const order = $(this).sortable('toArray', { attribute: 'data-element' });
                    $('#cpd_header_element_order_input').val(order.join(','));
                }
            });

            $('#cpd-add-new').on('click', function() {
                let newIndex = repeaterContainer.find('.cpd-section').length;
                let newSectionHTML = $('#cpd-template').html().replace(/__INDEX__/g, newIndex);
                let newSection = $(newSectionHTML);
                newSection.find('input, textarea, select').prop('disabled', false);
                repeaterContainer.append(newSection);
                reindexSections();
            });

            repeaterContainer.on('click', '.cpd-remove-section', function(e) {
                e.preventDefault();
                $(this).closest('.cpd-section').remove();
                reindexSections();
            });

            repeaterContainer.on('click', '.cpd-copy-section', function(e) {
                e.preventDefault();
                const originalSection = $(this).closest('.cpd-section');
                const clonedSection = originalSection.clone();
                clonedSection.find('input, textarea, select').prop('disabled', false);
                clonedSection.find('.cpd-image-preview img').attr('src', '').hide();
                clonedSection.find('.cpd-remove-img-btn').hide();
                clonedSection.find('.cpd-image-id').val('');
                originalSection.after(clonedSection);
                reindexSections();
            });

            repeaterContainer.on('change', '.cpd-cta-enable', function() {
                $(this).closest('.cpd-cta-section').find('.cpd-cta-fields').toggle($(this).is(':checked'));
            });

            let mediaFrame;
            $('body').on('click', '.cpd-upload-btn', function(e) {
                e.preventDefault();
                const button = $(this);
                const imageIdInput = button.siblings('.cpd-image-id');
                const imagePreview = button.siblings('.cpd-image-preview').find('img');
                const removeBtn = button.siblings('.cpd-remove-img-btn');

                mediaFrame = wp.media({
                    title: 'Select an Image',
                    button: { text: 'Use this Image' },
                    multiple: false
                });

                mediaFrame.on('select', function() {
                    const attachment = mediaFrame.state().get('selection').first().toJSON();
                    imageIdInput.val(attachment.id);
                    imagePreview.attr('src', attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url).show();
                    removeBtn.show();
                });

                mediaFrame.open();
            });
            
            $('body').on('click', '.cpd-remove-img-btn', function(e) {
                e.preventDefault();
                const button = $(this);
                const imageIdInput = button.siblings('.cpd-image-id');
                const imagePreview = button.siblings('.cpd-image-preview').find('img');
                
                imageIdInput.val('');
                imagePreview.attr('src', '').hide();
                button.hide();
            });
        });
JS;
    }

    private function get_font_options() {
        return [
            'inherit' => 'Theme Default',
            'Arial, Helvetica, sans-serif' => 'Arial',
            "'Times New Roman', Times, serif" => 'Times New Roman',
            "'Courier New', Courier, monospace" => 'Courier New',
            'Georgia, serif' => 'Georgia',
            'Verdana, Geneva, sans-serif' => 'Verdana',
            'Montserrat' => 'Montserrat (Google Font)',
            'Lato' => 'Lato (Google Font)',
            'Roboto' => 'Roboto (Google Font)',
            'Open Sans' => 'Open Sans (Google Font)',
            'Poppins' => 'Poppins (Google Font)',
        ];
    }

    private function render_font_dropdown( $name, $selected_value ) {
        $fonts = $this->get_font_options();
        echo '<select name="cpd_settings[' . esc_attr($name) . ']">';
        foreach ( $fonts as $value => $label ) {
            echo '<option value="' . esc_attr( $value ) . '" ' . selected( $selected_value, $value, false ) . '>' . esc_html( $label ) . '</option>';
        }
        echo '</select>';
    }

    private function enqueue_google_fonts( $settings ) {
        $google_fonts = [];
        $font_fields = ['header_heading_font', 'header_p_font'];
        
        foreach ( $font_fields as $field ) {
            if ( isset( $settings[$field] ) && !in_array($settings[$field], ['inherit', 'Arial, Helvetica, sans-serif', "'Times New Roman', Times, serif", "'Courier New', Courier, monospace", 'Georgia, serif', 'Verdana, Geneva, sans-serif']) ) {
                $google_fonts[ $settings[$field] ] = urlencode( $settings[$field] );
            }
        }

        if ( ! empty( $google_fonts ) ) {
            $font_url = 'https://fonts.googleapis.com/css2?family=' . implode( '&family=', $google_fonts ) . '&display=swap';
            wp_enqueue_style( 'cpd-google-fonts', $font_url, [], null );
        }
    }
}

new Custom_Product_Description();