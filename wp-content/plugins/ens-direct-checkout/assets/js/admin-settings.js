/**
 * Admin JavaScript for Direct Checkout WooCommerce Settings Page.
 *
 * Initializes the WordPress color picker and handles interactive settings.
 *
 * @version 1.4.0
 */
(function($) {
    // Wait for the document to be ready.
    $(function() {
        // Initialize the color picker fields.
        $('.dcw-color-picker').wpColorPicker();

        // --- NEW: Logic to hide/show the style section ---
        const useThemeStylesCheckbox = $('#dcw_use_theme_styles');
        const styleSection = $('#dcw_style_section');

        /**
         * Toggles the visibility of the style section based on the 'Use Theme Styles' checkbox.
         */
        function toggleStyleSettings() {
            if (useThemeStylesCheckbox.is(':checked')) {
                // If the box is checked, hide the custom styling section with a smooth animation.
                styleSection.slideUp();
            } else {
                // If unchecked, show the custom styling section.
                styleSection.slideDown();
            }
        }

        // Run the function on page load to set the correct initial state.
        toggleStyleSettings();

        // Add an event listener to run the function whenever the checkbox is changed.
        useThemeStylesCheckbox.on('change', toggleStyleSettings);
    });
})(jQuery);
