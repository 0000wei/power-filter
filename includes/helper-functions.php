<?php
/**
 * Helper Functions
 * 
 * Utility functions for Power Filter
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get filter set
 */
function pf_get_filter_set($set_id) {
    return power_filter()->filter_sets->get($set_id);
}

/**
 * Get all filter sets
 */
function pf_get_filter_sets() {
    return power_filter()->filter_sets->get_all();
}

/**
 * Render filter set
 */
function pf_render_filters($set_id, $args = []) {
    return power_filter()->frontend->render_filter_set($set_id, $args);
}

/**
 * Render results container
 */
function pf_render_results($set_id) {
    return power_filter()->frontend->render_results_container($set_id);
}

/**
 * Render sorting
 */
function pf_render_sorting($set_id) {
    return power_filter()->frontend->render_sorting($set_id);
}

/**
 * Render chips
 */
function pf_render_chips($set_id) {
    return power_filter()->frontend->render_chips($set_id);
}

/**
 * Check if has active filters
 */
function pf_has_active_filters() {
    return power_filter()->query_processor->has_active_filters();
}

/**
 * Get active filters
 */
function pf_get_active_filters() {
    return power_filter()->query_processor->get_active_filters();
}

/**
 * Get filtered posts
 */
function pf_get_filtered_posts($set_id, $args = []) {
    return apply_filters('pf_get_filtered_posts', null, $set_id, $args);
}

/**
 * Get price range for products
 */
function pf_get_price_range($post_type = 'product') {
    return power_filter()->query_processor->get_price_range($post_type);
}

/**
 * Get meta value range
 */
function pf_get_meta_range($meta_key, $post_type = 'post') {
    return power_filter()->query_processor->get_meta_range($meta_key, $post_type);
}

/**
 * Get distinct meta values
 */
function pf_get_distinct_meta_values($meta_key, $post_type = 'post') {
    return power_filter()->query_processor->get_distinct_meta_values($meta_key, $post_type);
}

/**
 * Build filter URL
 */
function pf_build_filter_url($set_id, $args = []) {
    $filter_set = pf_get_filter_set($set_id);
    
    if (!$filter_set) {
        return '';
    }
    
    return power_filter()->query_processor->build_filter_url($filter_set, $args);
}

/**
 * Duplicate filter set
 */
function pf_duplicate_filter_set($set_id) {
    return power_filter()->filter_sets->duplicate($set_id);
}

/**
 * Export filter set
 */
function pf_export_filter_set($set_id) {
    return power_filter()->filter_sets->export($set_id);
}

/**
 * Import filter set
 */
function pf_import_filter_set($data) {
    return power_filter()->filter_sets->import($data);
}

/**
 * Get filter types
 */
function pf_get_filter_types() {
    return power_filter()->filter_sets->get_filter_types();
}

/**
 * Get view types
 */
function pf_get_view_types() {
    return power_filter()->filter_sets->get_view_types();
}

/**
 * Get post types
 */
function pf_get_post_types() {
    return power_filter()->filter_sets->get_post_types();
}

/**
 * Get taxonomies for post type
 */
function pf_get_taxonomies($post_type) {
    return power_filter()->filter_sets->get_taxonomies($post_type);
}

/**
 * Sanitize filter value
 */
function pf_sanitize_filter_value($value, $type = 'text') {
    switch ($type) {
        case 'number':
            return floatval($value);
            
        case 'int':
            return intval($value);
            
        case 'url':
            return esc_url_raw($value);
            
        case 'email':
            return sanitize_email($value);
            
        case 'text':
        default:
            return sanitize_text_field($value);
    }
}

/**
 * Get current filter values from URL
 */
function pf_get_current_filter_values($filter_id) {
    $filter_set_id = power_filter()->query_processor->get_current_set_id();
    
    if (!$filter_set_id) {
        return [];
    }
    
    $filter_set = pf_get_filter_set($filter_set_id);
    
    if (!$filter_set) {
        return [];
    }
    
    foreach ($filter_set['filters'] as $filter_data) {
        if ($filter_data['id'] === $filter_id) {
            $filter = new PF_Filter_Item($filter_data);
            return $filter->get_active_values();
        }
    }
    
    return [];
}

/**
 * Check if filter is active
 */
function pf_is_filter_active($filter_id, $value = null) {
    $values = pf_get_current_filter_values($filter_id);
    
    if (empty($values)) {
        return false;
    }
    
    if ($value === null) {
        return true;
    }
    
    return in_array($value, $values);
}

/**
 * Get filter count badge
 */
function pf_get_filter_count($filter_id) {
    $values = pf_get_current_filter_values($filter_id);
    return count($values);
}

/**
 * Format price for display
 */
function pf_format_price($price, $currency = '') {
    if (class_exists('WooCommerce')) {
        return wc_price($price);
    }
    
    if (empty($currency)) {
        $currency = get_option('woocommerce_currency', 'USD');
    }
    
    $symbol = pf_get_currency_symbol($currency);
    
    return $symbol . number_format_i18n($price, 2);
}

/**
 * Get currency symbol
 */
function pf_get_currency_symbol($currency) {
    $symbols = [
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'JPY' => '¥',
        'CNY' => '¥',
        'AUD' => 'A$',
        'CAD' => 'C$',
        'CHF' => 'CHF',
        'HKD' => 'HK$',
        'NZD' => 'NZ$',
        'SGD' => 'S$',
    ];
    
    return isset($symbols[$currency]) ? $symbols[$currency] : $currency;
}

/**
 * Debug helper - log to error log
 */
function pf_debug_log($message, $data = []) {
    if (WP_DEBUG === true) {
        $log = '[Power Filter] ' . $message;
        
        if (!empty($data)) {
            $log .= ' | Data: ' . print_r($data, true);
        }
        
        error_log($log);
    }
}

/**
 * Check if WooCommerce is active
 */
function pf_is_woocommerce_active() {
    return class_exists('WooCommerce');
}

/**
 * Get WooCommerce attributes
 */
function pf_get_wc_attributes() {
    if (!pf_is_woocommerce_active()) {
        return [];
    }
    
    $attributes = wc_get_attribute_taxonomies();
    $options = [];
    
    foreach ($attributes as $attribute) {
        $options['pa_' . $attribute->attribute_name] = $attribute->attribute_label;
    }
    
    return $options;
}

/**
 * Get ACF fields
 */
function pf_get_acf_fields($post_type = '') {
    if (!function_exists('acf_get_field_groups')) {
        return [];
    }
    
    $fields = [];
    
    $args = [];
    if ($post_type) {
        $args['post_type'] = $post_type;
    }
    
    $groups = acf_get_field_groups($args);
    
    foreach ($groups as $group) {
        $group_fields = acf_get_fields($group['key']);
        
        foreach ($group_fields as $field) {
            $fields[$field['name']] = $field['label'] . ' (' . $group['title'] . ')';
        }
    }
    
    return $fields;
}

/**
 * Check if current user can manage filters
 */
function pf_current_user_can_manage() {
    return current_user_can('edit_posts');
}

/**
 * Get plugin option
 */
function pf_get_option($key, $default = '') {
    $options = get_option('power_filter_options', []);
    
    return isset($options[$key]) ? $options[$key] : $default;
}

/**
 * Update plugin option
 */
function pf_update_option($key, $value) {
    $options = get_option('power_filter_options', []);
    $options[$key] = $value;
    
    return update_option('power_filter_options', $options);
}

/**
 * Generate unique ID
 */
function pf_generate_unique_id($prefix = 'pf_') {
    return $prefix . uniqid() . '_' . wp_rand(1000, 9999);
}

/**
 * Check if request is AJAX
 */
function pf_is_ajax() {
    return defined('DOING_AJAX') && DOING_AJAX;
}

/**
 * Get current URL
 */
function pf_get_current_url() {
    global $wp;
    
    return home_url(add_query_arg([], $wp->request));
}

/**
 * Get URL without filter parameters
 */
function pf_get_base_url() {
    $current_url = pf_get_current_url();
    
    // Remove filter parameters
    $filter_set_id = power_filter()->query_processor->get_current_set_id();
    
    if (!$filter_set_id) {
        return $current_url;
    }
    
    $filter_set = pf_get_filter_set($filter_set_id);
    
    if (!$filter_set) {
        return $current_url;
    }
    
    $remove_args = ['s', 'orderby', 'order', 'paged'];
    
    foreach ($filter_set['filters'] as $filter_data) {
        $filter = new PF_Filter_Item($filter_data);
        $remove_args[] = $filter->get_param_name();
    }
    
    return remove_query_arg($remove_args, $current_url);
}
