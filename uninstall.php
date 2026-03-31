<?php
/**
 * Power Filter Uninstall
 * 
 * Clean up plugin data on uninstall
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

// Delete filter set posts
$filter_sets = get_posts([
    'post_type' => 'pf_filter_set',
    'numberposts' => -1,
    'post_status' => 'any',
]);

foreach ($filter_sets as $filter_set) {
    wp_delete_post($filter_set->ID, true);
}

// Delete plugin options
delete_option('power_filter_settings');
delete_option('power_filter_options');

// Clear any cached data
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_pf_%'");
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_site_transient_pf_%'");

// Clear rewrite rules
flush_rewrite_rules();
