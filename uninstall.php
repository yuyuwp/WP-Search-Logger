<?php
/**
 * Uninstall script for WP Search Logger plugin
 * 
 * This file is called when the plugin is deleted from WordPress.
 * It removes all plugin data from the database.
 */

// Exit if uninstall not called from WordPress
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

// Define table name
$table_name = $wpdb->prefix . 'search_log';

// Drop the custom table
$wpdb->query("DROP TABLE IF EXISTS $table_name");

// Clean up any options if we add them in the future
// delete_option('search_log_option_name');
