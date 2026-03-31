<?php
/**
 * Settings Class
 * 
 * Plugin settings management
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PF_Settings {
    
    /**
     * Settings key
     */
    const OPTION_KEY = 'power_filter_settings';
    
    /**
     * Default settings
     */
    private $defaults = [
        'default_layout' => 'vertical',
        'default_submission_mode' => 'auto',
        'ajax_enabled' => true,
        'show_count' => true,
        'enable_seo' => true,
        'enable_sitemap' => true,
        'cache_enabled' => false,
        'cache_duration' => 3600,
        'mobile_mode' => 'popup',
        'url_mode' => 'query',
    ];
    
    /**
     * Get setting
     */
    public function get($key = null, $default = null) {
        $settings = get_option(self::OPTION_KEY, $this->defaults);
        
        if ($key === null) {
            return $settings;
        }
        
        if (!isset($settings[$key])) {
            return $default !== null ? $default : (isset($this->defaults[$key]) ? $this->defaults[$key] : null);
        }
        
        return $settings[$key];
    }
    
    /**
     * Update setting
     */
    public function set($key, $value) {
        $settings = $this->get();
        $settings[$key] = $value;
        
        return update_option(self::OPTION_KEY, $settings);
    }
    
    /**
     * Get all settings
     */
    public function get_all() {
        return wp_parse_args(get_option(self::OPTION_KEY, []), $this->defaults);
    }
    
    /**
     * Reset to defaults
     */
    public function reset() {
        return update_option(self::OPTION_KEY, $this->defaults);
    }
}
