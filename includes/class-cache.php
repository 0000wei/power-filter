<?php
/**
 * Advanced Cache Class
 * 
 * Caching system for filter queries and results
 */

if (!defined('ABSPATH')) exit;

class PF_Cache {
    
    private static $instance = null;
    
    // Cache groups
    const GROUP_FILTERS = 'pf_filters';
    const GROUP_COUNTS = 'pf_counts';
    const GROUP_RESULTS = 'pf_results';
    const GROUP_OPTIONS = 'pf_options';
    
    // Cache settings
    private $enabled = true;
    private $transient_prefix = 'pf_cache_';
    private $default_ttl = 3600; // 1 hour
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->enabled = pf_get_option('cache_enabled', true);
        $this->default_ttl = (int) pf_get_option('cache_duration', 3600);
        
        // Clear cache hooks
        add_action('save_post', [$this, 'clear_post_cache'], 10, 2);
        add_action('delete_post', [$this, 'clear_post_cache'], 10, 2);
        add_action('created_term', [$this, 'clear_term_cache']);
        add_action('edited_term', [$this, 'clear_term_cache']);
        add_action('delete_term', [$this, 'clear_term_cache']);
        add_action('pf_filter_set_updated', [$this, 'clear_set_cache']);
        
        // Clear all cache on product stock changes
        add_action('woocommerce_product_set_stock', [$this, 'clear_stock_cache']);
        add_action('woocommerce_variation_set_stock', [$this, 'clear_stock_cache']);
        
        // Schedule periodic cache cleanup
        add_action('init', [$this, 'schedule_cleanup']);
        add_action('pf_cache_cleanup', [$this, 'cleanup_expired_cache']);
    }
    
    /**
     * Get cached value
     */
    public function get($key, $group = self::GROUP_FILTERS) {
        if (!$this->enabled) {
            return false;
        }
        
        // Try object cache first
        $cached = wp_cache_get($key, $group);
        
        if (false !== $cached) {
            return $cached;
        }
        
        // Fall back to transient
        $transient_key = $this->transient_prefix . $group . '_' . $key;
        $cached = get_transient($transient_key);
        
        if (false !== $cached) {
            // Store in object cache for faster access
            wp_cache_set($key, $cached, $group, $this->default_ttl);
            return $cached;
        }
        
        return false;
    }
    
    /**
     * Set cached value
     */
    public function set($key, $value, $group = self::GROUP_FILTERS, $ttl = null) {
        if (!$this->enabled) {
            return false;
        }
        
        if (null === $ttl) {
            $ttl = $this->get_ttl_for_group($group);
        }
        
        // Set in object cache
        wp_cache_set($key, $value, $group, $ttl);
        
        // Set in transient (persistent cache)
        $transient_key = $this->transient_prefix . $group . '_' . $key;
        set_transient($transient_key, $value, $ttl);
        
        return true;
    }
    
    /**
     * Delete cached value
     */
    public function delete($key, $group = self::GROUP_FILTERS) {
        wp_cache_delete($key, $group);
        
        $transient_key = $this->transient_prefix . $group . '_' . $key;
        delete_transient($transient_key);
        
        return true;
    }
    
    /**
     * Clear all cache for a group
     */
    public function clear_group($group) {
        global $wpdb;
        
        // Delete transients
        $pattern = '_transient_' . $this->transient_prefix . $group . '_%';
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            $pattern
        ));
        
        // Object cache doesn't have group clear, use increment hack
        $increment_key = $this->transient_prefix . $group . '_increment';
        $increment = (int) get_option($increment_key, 0);
        update_option($increment_key, $increment + 1);
        
        return true;
    }
    
    /**
     * Clear all plugin cache
     */
    public function clear_all() {
        $this->clear_group(self::GROUP_FILTERS);
        $this->clear_group(self::GROUP_COUNTS);
        $this->clear_group(self::GROUP_RESULTS);
        $this->clear_group(self::GROUP_OPTIONS);
        
        // Clear any remaining transients
        global $wpdb;
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_pf_%'");
        
        return true;
    }
    
    /**
     * Get filter set cache
     */
    public function get_filter_set($set_id) {
        return $this->get('set_' . $set_id, self::GROUP_FILTERS);
    }
    
    /**
     * Set filter set cache
     */
    public function set_filter_set($set_id, $data) {
        return $this->set('set_' . $set_id, $data, self::GROUP_FILTERS, DAY_IN_SECONDS);
    }
    
    /**
     * Get filter counts cache
     */
    public function get_filter_counts($set_id, $filter_hash) {
        return $this->get('counts_' . $set_id . '_' . $filter_hash, self::GROUP_COUNTS);
    }
    
    /**
     * Set filter counts cache
     */
    public function set_filter_counts($set_id, $filter_hash, $counts) {
        return $this->set(
            'counts_' . $set_id . '_' . $filter_hash,
            $counts,
            self::GROUP_COUNTS,
            5 * MINUTE_IN_SECONDS // Short TTL for counts
        );
    }
    
    /**
     * Get query results cache
     */
    public function get_results($query_hash) {
        return $this->get('results_' . $query_hash, self::GROUP_RESULTS);
    }
    
    /**
     * Set query results cache
     */
    public function set_results($query_hash, $results, $ttl = null) {
        return $this->set('results_' . $query_hash, $results, self::GROUP_RESULTS, $ttl);
    }
    
    /**
     * Generate cache key from query args
     */
    public function generate_query_key($args) {
        return md5(serialize($args) . get_current_user_id());
    }
    
    /**
     * Generate cache key for filter counts
     */
    public function generate_counts_key($set_id, $active_filters = []) {
        $hash_parts = [$set_id];
        
        if (!empty($active_filters)) {
            ksort($active_filters);
            $hash_parts[] = serialize($active_filters);
        }
        
        return md5(implode('|', $hash_parts));
    }
    
    /**
     * Get TTL for cache group
     */
    private function get_ttl_for_group($group) {
        $ttls = [
            self::GROUP_FILTERS => DAY_IN_SECONDS,
            self::GROUP_COUNTS => 5 * MINUTE_IN_SECONDS,
            self::GROUP_RESULTS => $this->default_ttl,
            self::GROUP_OPTIONS => DAY_IN_SECONDS,
        ];
        
        return isset($ttls[$group]) ? $ttls[$group] : $this->default_ttl;
    }
    
    /**
     * Clear cache when post is updated
     */
    public function clear_post_cache($post_id, $post = null) {
        if ($post && $post->post_status !== 'publish') {
            return;
        }
        
        // Clear results cache for this post type
        $post_type = $post ? $post->post_type : get_post_type($post_id);
        
        // Clear counts cache (filter counts may have changed)
        $this->clear_group(self::GROUP_COUNTS);
        
        // Clear results cache
        $this->clear_group(self::GROUP_RESULTS);
    }
    
    /**
     * Clear cache when term is updated
     */
    public function clear_term_cache($term_id) {
        // Clear all counts cache
        $this->clear_group(self::GROUP_COUNTS);
    }
    
    /**
     * Clear cache when filter set is updated
     */
    public function clear_set_cache($set_id) {
        $this->delete('set_' . $set_id, self::GROUP_FILTERS);
        $this->clear_group(self::GROUP_COUNTS);
        $this->clear_group(self::GROUP_RESULTS);
    }
    
    /**
     * Clear cache when stock changes
     */
    public function clear_stock_cache($product) {
        // Clear counts for product filters
        $this->clear_group(self::GROUP_COUNTS);
        $this->clear_group(self::GROUP_RESULTS);
    }
    
    /**
     * Schedule periodic cleanup
     */
    public function schedule_cleanup() {
        if (!wp_next_scheduled('pf_cache_cleanup')) {
            wp_schedule_event(time(), 'hourly', 'pf_cache_cleanup');
        }
    }
    
    /**
     * Cleanup expired transients
     */
    public function cleanup_expired_cache() {
        global $wpdb;
        
        // Delete expired transients
        $time = time();
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} 
            WHERE option_name LIKE %s 
            AND option_value < %d",
            '_transient_timeout_' . $this->transient_prefix . '%',
            $time
        ));
        
        // Also cleanup orphaned transients
        $wpdb->query(
            "DELETE t1 FROM {$wpdb->options} t1
            LEFT JOIN {$wpdb->options} t2 ON REPLACE(t1.option_name, '_transient_timeout_', '_transient_') = t2.option_name
            WHERE t1.option_name LIKE '_transient_timeout_{$this->transient_prefix}%'
            AND t2.option_id IS NULL"
        );
    }
    
    /**
     * Get cache statistics
     */
    public function get_stats() {
        global $wpdb;
        
        $stats = [
            'enabled' => $this->enabled,
            'transients' => 0,
            'size' => 0,
            'groups' => [],
        ];
        
        // Count transients
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
            '_transient_' . $this->transient_prefix . '%'
        ));
        $stats['transients'] = (int) $count;
        
        // Get size
        $size = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE option_name LIKE %s",
            '_transient_' . $this->transient_prefix . '%'
        ));
        $stats['size'] = size_format((int) $size);
        
        // Count per group
        foreach ([self::GROUP_FILTERS, self::GROUP_COUNTS, self::GROUP_RESULTS, self::GROUP_OPTIONS] as $group) {
            $group_count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
                '_transient_' . $this->transient_prefix . $group . '_%'
            ));
            $stats['groups'][$group] = (int) $group_count;
        }
        
        return $stats;
    }
    
    /**
     * Warmup cache for filter set
     */
    public function warmup($set_id) {
        $filter_set = pf_get_filter_set($set_id);
        
        if (!$filter_set) {
            return false;
        }
        
        // Cache the filter set
        $this->set_filter_set($set_id, $filter_set);
        
        // Pre-populate counts for all filters
        foreach ($filter_set['filters'] as $filter_data) {
            $filter = new PF_Filter_Item($filter_data);
            $counts = power_filter()->query_processor->get_filter_counts($filter, $set_id);
            
            $hash = $this->generate_counts_key($set_id);
            $this->set_filter_counts($set_id, $hash, $counts);
        }
        
        return true;
    }
    
    /**
     * Enable/disable cache
     */
    public function set_enabled($enabled) {
        $this->enabled = (bool) $enabled;
        pf_update_option('cache_enabled', $this->enabled);
        
        return $this->enabled;
    }
    
    /**
     * Check if cache is enabled
     */
    public function is_enabled() {
        return $this->enabled;
    }
}

// Initialize
PF_Cache::get_instance();

/**
 * Helper functions
 */
function pf_cache() {
    return PF_Cache::get_instance();
}
