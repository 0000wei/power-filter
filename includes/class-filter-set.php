<?php
/**
 * Filter Set Manager Class
 * 
 * Manages filter sets and their configurations
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PF_Filter_Set_Manager {
    
    /**
     * Filter sets cache
     */
    private $filter_sets = [];
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('save_post_pf_filter_set', [$this, 'save_filter_set'], 10, 3);
        add_action('delete_post', [$this, 'delete_filter_set']);
    }
    
    /**
     * Get filter set by ID
     */
    public function get($set_id) {
        if (isset($this->filter_sets[$set_id])) {
            return $this->filter_sets[$set_id];
        }
        
        $post = get_post($set_id);
        if (!$post || $post->post_type !== 'pf_filter_set') {
            return null;
        }
        
        $filter_set = $this->build_filter_set($post);
        $this->filter_sets[$set_id] = $filter_set;
        
        return $filter_set;
    }
    
    /**
     * Get all filter sets
     */
    public function get_all() {
        $filter_sets = [];
        
        $posts = get_posts([
            'post_type' => 'pf_filter_set',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);
        
        foreach ($posts as $post) {
            $filter_sets[$post->ID] = $this->build_filter_set($post);
        }
        
        return $filter_sets;
    }
    
    /**
     * Build filter set object from post
     */
    private function build_filter_set($post) {
        $meta = get_post_meta($post->ID);
        
        $filter_set = [
            'id' => $post->ID,
            'title' => $post->post_title,
            'post_type' => $this->get_meta($meta, 'post_type', 'post'),
            'filters' => $this->get_meta($meta, 'filters', []),
            'settings' => [
                'layout' => $this->get_meta($meta, 'layout', 'vertical'),
                'submission_mode' => $this->get_meta($meta, 'submission_mode', 'auto'),
                'ajax_enabled' => $this->get_meta($meta, 'ajax_enabled', true),
                'show_count' => $this->get_meta($meta, 'show_count', true),
                'show_chips' => $this->get_meta($meta, 'show_chips', false),
                'show_search' => $this->get_meta($meta, 'show_search', false),
                'show_sorting' => $this->get_meta($meta, 'show_sorting', false),
                'mobile_mode' => $this->get_meta($meta, 'mobile_mode', 'popup'),
                'url_mode' => $this->get_meta($meta, 'url_mode', 'query'),
            ],
            'display_settings' => [
                'results_selector' => $this->get_meta($meta, 'results_selector', ''),
                'pagination_selector' => $this->get_meta($meta, 'pagination_selector', ''),
                'result_count_selector' => $this->get_meta($meta, 'result_count_selector', ''),
            ],
        ];
        
        return $filter_set;
    }
    
    /**
     * Get meta value
     */
    private function get_meta($meta, $key, $default = '') {
        if (!isset($meta[$key]) || !isset($meta[$key][0])) {
            return $default;
        }
        
        $value = $meta[$key][0];
        
        // Try to unserialize if it looks like an array
        if (is_serialized($value)) {
            $unserialized = @unserialize($value);
            if ($unserialized !== false) {
                return $unserialized;
            }
        }
        
        return $value;
    }
    
    /**
     * Save filter set
     */
    public function save_filter_set($post_id, $post, $update) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Clear cache
        unset($this->filter_sets[$post_id]);
    }
    
    /**
     * Delete filter set
     */
    public function delete_filter_set($post_id) {
        $post = get_post($post_id);
        if ($post && $post->post_type === 'pf_filter_set') {
            unset($this->filter_sets[$post_id]);
        }
    }
    
    /**
     * Get available post types
     */
    public function get_post_types() {
        $post_types = get_post_types(['public' => true], 'objects');
        $options = [];
        
        foreach ($post_types as $post_type) {
            $options[$post_type->name] = $post_type->label;
        }
        
        return $options;
    }
    
    /**
     * Get available taxonomies for post type
     */
    public function get_taxonomies($post_type) {
        $taxonomies = get_object_taxonomies($post_type, 'objects');
        $options = [];
        
        foreach ($taxonomies as $taxonomy) {
            $options[$taxonomy->name] = $taxonomy->label;
        }
        
        return $options;
    }
    
    /**
     * Get filter types
     */
    public function get_filter_types() {
        $types = [
            'taxonomy' => __('Taxonomy', 'power-filter'),
            'meta' => __('Custom Field', 'power-filter'),
            'date' => __('Date', 'power-filter'),
            'author' => __('Author', 'power-filter'),
            'search' => __('Keyword Search', 'power-filter'),
            'sort' => __('Sorting', 'power-filter'),
        ];
        
        return apply_filters('pf_filter_types', $types);
    }
    
    /**
     * Get view types for filters
     */
    public function get_view_types() {
        return [
            'checkbox' => __('Checkboxes', 'power-filter'),
            'radio' => __('Radio Buttons', 'power-filter'),
            'select' => __('Dropdown', 'power-filter'),
            'multi_select' => __('Multi-select', 'power-filter'),
            'label' => __('Labels/Tags', 'power-filter'),
            'color' => __('Color Swatches', 'power-filter'),
            'image' => __('Image Swatches', 'power-filter'),
            'range_slider' => __('Range Slider', 'power-filter'),
            'range_input' => __('Range Input', 'power-filter'),
            'date_range' => __('Date Range', 'power-filter'),
            'rating' => __('Star Rating', 'power-filter'),
        ];
    }
    
    /**
     * Duplicate filter set
     */
    public function duplicate($set_id) {
        $original = $this->get($set_id);
        if (!$original) {
            return false;
        }
        
        $new_post = [
            'post_title' => $original['title'] . ' (Copy)',
            'post_type' => 'pf_filter_set',
            'post_status' => 'publish',
            'post_author' => get_current_user_id(),
        ];
        
        $new_id = wp_insert_post($new_post);
        if (is_wp_error($new_id)) {
            return false;
        }
        
        // Copy meta
        $meta = get_post_meta($set_id);
        foreach ($meta as $key => $values) {
            if (strpos($key, '_') !== 0) {
                foreach ($values as $value) {
                    add_post_meta($new_id, $key, maybe_unserialize($value));
                }
            }
        }
        
        return $new_id;
    }
    
    /**
     * Export filter set
     */
    public function export($set_id) {
        $filter_set = $this->get($set_id);
        if (!$filter_set) {
            return false;
        }
        
        return wp_json_encode($filter_set, JSON_PRETTY_PRINT);
    }
    
    /**
     * Import filter set
     */
    public function import($data) {
        $filter_set = json_decode($data, true);
        if (!$filter_set || !isset($filter_set['title'])) {
            return false;
        }
        
        $new_post = [
            'post_title' => $filter_set['title'],
            'post_type' => 'pf_filter_set',
            'post_status' => 'publish',
            'post_author' => get_current_user_id(),
        ];
        
        $new_id = wp_insert_post($new_post);
        if (is_wp_error($new_id)) {
            return false;
        }
        
        // Save settings
        update_post_meta($new_id, 'post_type', $filter_set['post_type']);
        update_post_meta($new_id, 'filters', $filter_set['filters']);
        update_post_meta($new_id, 'layout', $filter_set['settings']['layout']);
        update_post_meta($new_id, 'submission_mode', $filter_set['settings']['submission_mode']);
        update_post_meta($new_id, 'ajax_enabled', $filter_set['settings']['ajax_enabled']);
        update_post_meta($new_id, 'show_count', $filter_set['settings']['show_count']);
        update_post_meta($new_id, 'show_chips', $filter_set['settings']['show_chips']);
        update_post_meta($new_id, 'show_search', $filter_set['settings']['show_search']);
        update_post_meta($new_id, 'show_sorting', $filter_set['settings']['show_sorting']);
        update_post_meta($new_id, 'mobile_mode', $filter_set['settings']['mobile_mode']);
        update_post_meta($new_id, 'url_mode', $filter_set['settings']['url_mode']);
        update_post_meta($new_id, 'results_selector', $filter_set['display_settings']['results_selector']);
        update_post_meta($new_id, 'pagination_selector', $filter_set['display_settings']['pagination_selector']);
        update_post_meta($new_id, 'result_count_selector', $filter_set['display_settings']['result_count_selector']);
        
        return $new_id;
    }
}
