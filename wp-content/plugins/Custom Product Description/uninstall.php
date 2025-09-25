<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package   Custom_Product_Description
 * @author    Ravi Raj
 * @link      https://raviverse.com
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Define the meta keys used by the plugin
$meta_keys = [
    '_cpd_descriptions',
    '_cpd_settings'
];

// Prepare the placeholders for the SQL IN clause
$placeholders = implode( ', ', array_fill( 0, count( $meta_keys ), '%s' ) );

// Prepare the SQL query to delete all post meta associated with this plugin.
// This is more efficient than looping through every product, especially on sites with many products.
$sql = $wpdb->prepare(
    "DELETE FROM {$wpdb->postmeta} WHERE meta_key IN ( $placeholders )",
    $meta_keys
);

// Execute the query
$wpdb->query( $sql );