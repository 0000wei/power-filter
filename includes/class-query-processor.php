<?php
/**
 * Query Processor Class
 * 
 * Processes filter requests and modifies WordPress queries
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PF_Query_Processor {
    
    /**
     * Current filter set ID
     */
    private $current_set_id;
    
    /**
     * Active filters
     */
    private $active_filters = [];
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('pre_get_posts', [$this, 'process_main_query'], 999);
        add_filter('pf_get_filtered_posts', [$this, 'get_filtered_posts'], 10, 3);
    }
    
    /**
     * Process main query
     */
    public function process_main_query($query) {
        // Don't affect admin queries
        if (is_admin() || !$query->is_main_query()) {
            return;
        }
        
        // Check if this query should be filtered
        $set_id = $this->detect_filter_set($query);
        if (!$set_id) {
            return;
        }
        
        $this->current_set_id = $set_id;
        $filter_set = power_filter()->filter_sets->get($set_id);
        
        if (!$filter_set) {
            return;
        }
        
        // Apply filters to the query
        $this->apply_filters($query, $filter_set);
    }
    
    /**
     * Detect which filter set applies to current query
     */
    private function detect_filter_set($query) {
        $post_type = $query->get('post_type');
        if (empty($post_type)) {
            $post_type = 'post';
        }
        
        // Get all filter sets
        $filter_sets = power_filter()->filter_sets->get_all();
        
        foreach ($filter_sets as $set_id => $filter_set) {
            if ($filter_set['post_type'] === $post_type) {
                return $set_id;
            }
        }
        
        return null;
    }
    
    /**
     * Apply filters to query
     */
    private function apply_filters($query, $filter_set) {
        $filters = $filter_set['filters'];
        
        if (empty($filters)) {
            return;
        }
        
        // Process each filter
        foreach ($filters as $filter_data) {
            $filter = new PF_Filter_Item($filter_data);
            $values = $filter->get_active_values();
            
            if (empty($values)) {
                continue;
            }
            
            $filter_args = $filter->get_query_args($values);
            
            if (empty($filter_args)) {
                continue;
            }
            
            $this->active_filters[$filter->id] = [
                'filter' => $filter,
                'values' => $values,
            ];
            
            // Merge query args
            foreach ($filter_args as $key => $value) {
                if ($key === 'tax_query' || $key === 'meta_query' || $key === 'date_query') {
                    $existing = $query->get($key);
                    if (!empty($existing)) {
                        $value = array_merge($existing, $value);
                    }
                }
                $query->set($key, $value);
            }
        }
        
        // Handle sorting
        $this->apply_sorting($query);
    }
    
    /**
     * Apply sorting to query
     */
    private function apply_sorting($query) {
        $orderby = isset($_GET['orderby']) ? sanitize_text_field($_GET['orderby']) : '';
        $order = isset($_GET['order']) ? sanitize_text_field($_GET['order']) : 'DESC';
        
        if (empty($orderby)) {
            return;
        }
        
        // WooCommerce specific sorting
        if (class_exists('WooCommerce')) {
            switch ($orderby) {
                case 'price':
                    $query->set('meta_key', '_price');
                    $query->set('orderby', 'meta_value_num');
                    $query->set('order', $order);
                    break;
                    
                case 'popularity':
                    $query->set('meta_key', 'total_sales');
                    $query->set('orderby', 'meta_value_num');
                    $query->set('order', 'DESC');
                    break;
                    
                case 'rating':
                    $query->set('meta_key', '_wc_average_rating');
                    $query->set('orderby', 'meta_value_num');
                    $query->set('order', 'DESC');
                    break;
                    
                case 'date':
                    $query->set('orderby', 'date');
                    $query->set('order', $order);
                    break;
            }
        }
        
        // Default WordPress sorting
        $valid_orderby = ['date', 'title', 'name', 'author', 'modified', 'comment_count'];
        if (in_array($orderby, $valid_orderby)) {
            $query->set('orderby', $orderby);
            $query->set('order', $order);
        }
    }
    
    /**
     * Get filtered posts
     */
    public function get_filtered_posts($set_id, $args = [], $filters = null) {
        $filter_set = power_filter()->filter_sets->get($set_id);
        
        if (!$filter_set) {
            return new WP_Query();
        }
        
        $default_args = [
            'post_type' => $filter_set['post_type'],
            'post_status' => 'publish',
            'posts_per_page' => get_option('posts_per_page', 10),
            'paged' => max(1, get_query_var('paged')),
        ];
        
        $args = wp_parse_args($args, $default_args);
        
        // Apply active filters
        if ($filters === null) {
            $filters = $filter_set['filters'];
        }
        
        foreach ($filters as $filter_data) {
            $filter = new PF_Filter_Item($filter_data);
            $values = $filter->get_active_values();
            
            if (empty($values)) {
                continue;
            }
            
            $filter_args = $filter->get_query_args($values);
            
            foreach ($filter_args as $key => $value) {
                if ($key === 'tax_query' || $key === 'meta_query' || $key === 'date_query') {
                    if (!isset($args[$key])) {
                        $args[$key] = [];
                    }
                    $args[$key] = array_merge($args[$key], $value);
                } else {
                    $args[$key] = $value;
                }
            }
        }
        
        return new WP_Query($args);
    }
    
    /**
     * Get active filters for current request
     */
    public function get_active_filters() {
        return $this->active_filters;
    }
    
    /**
     * Clear active filters
     */
    public function clear_active_filters() {
        $this->active_filters = [];
    }
    
    /**
     * Get filter counts (for showing count badges)
     */
    public function get_filter_counts($filter_item, $filter_set_id) {
        $filter_set = power_filter()->filter_sets->get($filter_set_id);
        
        if (!$filter_set) {
            return [];
        }
        
        // Check cache
        $cache_key = 'pf_filter_counts_' . $filter_set_id . '_' . md5(serialize($filter_item));
        $cached = wp_cache_get($cache_key, 'power-filter');
        
        if (false !== $cached) {
            return $cached;
        }
        
        $options = $filter_item->get_options();
        $counts = [];
        
        // Batch query optimization: get counts in single query if possible
        if ($filter_item->type === 'taxonomy' && !empty($options)) {
            global $wpdb;
            
            $taxonomy = $filter_item->source;
            $slugs = wp_list_pluck($options, 'value');
            $slugs = array_map('sanitize_title', $slugs);
            $slugs_placeholders = implode(',', array_fill(0, count($slugs), '%s'));
            
            $post_status = 'publish';
            $post_type = $filter_set['post_type'];
            
            // Single optimized query for all terms
            $query = $wpdb->prepare(
                "SELECT t.slug, COUNT(DISTINCT tr.object_id) as count
                FROM {$wpdb->terms} t
                INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
                INNER JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
                INNER JOIN {$wpdb->posts} p ON tr.object_id = p.ID
                WHERE tt.taxonomy = %s
                AND t.slug IN ({$slugs_placeholders})
                AND p.post_type = %s
                AND p.post_status = %s
                GROUP BY t.slug",
                array_merge([$taxonomy], $slugs, [$post_type, $post_status])
            );
            
            $results = $wpdb->get_results($query);
            
            foreach ($results as $row) {
                $counts[$row->slug] = (int) $row->count;
            }
            
            // Set 0 for terms with no posts
            foreach ($slugs as $slug) {
                if (!isset($counts[$slug])) {
                    $counts[$slug] = 0;
                }
            }
        } else {
            // Fallback to individual queries
            foreach ($options as $option) {
                $args = [
                    'post_type' => $filter_set['post_type'],
                    'post_status' => 'publish',
                    'posts_per_page' => 1, // Only need found_posts
                    'fields' => 'ids',
                    'update_post_meta_cache' => false,
                    'update_post_term_cache' => false,
                ];
                
                $filter_args = $filter_item->get_query_args([$option['value']]);
                
                foreach ($filter_args as $key => $value) {
                    $args[$key] = $value;
                }
                
                $query = new WP_Query($args);
                $counts[$option['value']] = $query->found_posts;
            }
        }
        
        // Cache for 5 minutes
        wp_cache_set($cache_key, $counts, 'power-filter', 5 * MINUTE_IN_SECONDS);
        
        return $counts;
    }
    
    /**
     * Get price range for WooCommerce products
     */
    public function get_price_range($post_type = 'product') {
        if (!class_exists('WooCommerce') || $post_type !== 'product') {
            return null;
        }
        
        // Check cache first
        $cache_key = 'pf_price_range_' . $post_type;
        $cached = wp_cache_get($cache_key, 'power-filter');
        
        if (false !== $cached) {
            return $cached;
        }
        
        global $wpdb;
        
        // Use prepare for safety
        $min_price = $wpdb->get_var($wpdb->prepare(
            "SELECT MIN(CAST(meta_value AS UNSIGNED))
            FROM {$wpdb->postmeta}
            WHERE meta_key = %s
            AND meta_value != ''",
            '_price'
        ));
        
        $max_price = $wpdb->get_var($wpdb->prepare(
            "SELECT MAX(CAST(meta_value AS UNSIGNED))
            FROM {$wpdb->postmeta}
            WHERE meta_key = %s
            AND meta_value != ''",
            '_price'
        ));
        
        $result = [
            'min' => (float) $min_price,
            'max' => (float) $max_price,
        ];
        
        // Cache for 1 hour
        wp_cache_set($cache_key, $result, 'power-filter', HOUR_IN_SECONDS);
        
        return $result;
    }
    
    /**
     * Get meta value range
     */
    public function get_meta_range($meta_key, $post_type = 'post') {
        global $wpdb;
        
        $min = $wpdb->get_var($wpdb->prepare("
            SELECT MIN(CAST(meta_value AS DECIMAL))
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE pm.meta_key = %s
            AND p.post_type = %s
            AND p.post_status = 'publish'
            AND pm.meta_value != ''
        ", $meta_key, $post_type));
        
        $max = $wpdb->get_var($wpdb->prepare("
            SELECT MAX(CAST(meta_value AS DECIMAL))
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE pm.meta_key = %s
            AND p.post_type = %s
            AND p.post_status = 'publish'
            AND pm.meta_value != ''
        ", $meta_key, $post_type));
        
        return [
            'min' => (float) $min,
            'max' => (float) $max,
        ];
    }
    
    /**
     * Get distinct meta values
     */
    public function get_distinct_meta_values($meta_key, $post_type = 'post') {
        global $wpdb;
        
        $values = $wpdb->get_col($wpdb->prepare("
            SELECT DISTINCT meta_value
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE pm.meta_key = %s
            AND p.post_type = %s
            AND p.post_status = 'publish'
            AND pm.meta_value != ''
            ORDER BY meta_value ASC
        ", $meta_key, $post_type));
        
        return $values;
    }
    
    /**
     * Check if current request has active filters
     */
    public function has_active_filters() {
        return !empty($this->active_filters);
    }
    
    /**
     * Get current filter set ID
     */
    public function get_current_set_id() {
        return $this->current_set_id;
    }
    
    /**
     * Build SEO-friendly URL
     */
    public function build_filter_url($filter_set, $additional_args = []) {
        $base_url = get_permalink();
        
        // Get current filter parameters
        $filter_params = [];
        
        foreach ($filter_set['filters'] as $filter_data) {
            $filter = new PF_Filter_Item($filter_data);
            $param_name = $filter->get_param_name();
            
            if (isset($_GET[$param_name])) {
                $filter_params[$param_name] = $_GET[$param_name];
            }
        }
        
        // Merge with additional args
        $filter_params = array_merge($filter_params, $additional_args);
        
        // Build URL
        if (!empty($filter_params)) {
            return add_query_arg($filter_params, $base_url);
        }
        
        return $base_url;
    }
}
