<?php
/**
 * Filter Set Editor Class
 * 
 * Enhanced editor for filter sets
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PF_Filter_Set_Editor {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('wp_ajax_pf_get_taxonomies', [$this, 'ajax_get_taxonomies']);
        add_action('wp_ajax_pf_get_meta_keys', [$this, 'ajax_get_meta_keys']);
        add_action('wp_ajax_pf_preview_filter', [$this, 'ajax_preview_filter']);
    }
    
    /**
     * Get taxonomies for post type via AJAX
     */
    public function ajax_get_taxonomies() {
        check_ajax_referer('power_filter_admin_nonce', 'nonce');
        
        $post_type = isset($_POST['post_type']) ? sanitize_text_field($_POST['post_type']) : 'post';
        
        $taxonomies = power_filter()->filter_sets->get_taxonomies($post_type);
        
        wp_send_json_success([
            'taxonomies' => $taxonomies,
        ]);
    }
    
    /**
     * Get meta keys for post type via AJAX
     */
    public function ajax_get_meta_keys() {
        check_ajax_referer('power_filter_admin_nonce', 'nonce');
        
        $post_type = isset($_POST['post_type']) ? sanitize_text_field($_POST['post_type']) : 'post';
        
        global $wpdb;
        
        $meta_keys = $wpdb->get_col($wpdb->prepare("
            SELECT DISTINCT pm.meta_key
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE p.post_type = %s
            AND p.post_status = 'publish'
            AND pm.meta_key NOT LIKE '\_%%'
            ORDER BY pm.meta_key ASC
        ", $post_type));
        
        wp_send_json_success([
            'meta_keys' => $meta_keys,
        ]);
    }
    
    /**
     * Preview filter via AJAX
     */
    public function ajax_preview_filter() {
        check_ajax_referer('power_filter_admin_nonce', 'nonce');
        
        $filter_data = isset($_POST['filter']) ? $_POST['filter'] : [];
        
        $filter = new PF_Filter_Item($filter_data);
        
        $html = $filter->render();
        
        wp_send_json_success([
            'html' => $html,
        ]);
    }
}
