<?php
/**
 * Plugin Name: Power Filter
 * Plugin URI: https://github.com/power-filter/power-filter
 * Description: Advanced filtering solution for WordPress and WooCommerce - Filter any content by any criteria with AJAX support, multiple layouts, and SEO-friendly URLs.
 * Version: 1.0.0
 * Author: Power Filter Team
 * Author URI: https://powerfilter.dev
 * Text Domain: power-filter
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 6.0
 * WC tested up to: 8.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * 
 * == Description ==
 * 
 * Power Filter is a powerful WordPress plugin that provides everything you need to filter any content by any criteria.
 * 
 * Features include:
 * - Filter by taxonomies, custom fields, date, author, and more
 * - Multiple view types: checkboxes, dropdowns, color swatches, range sliders
 * - AJAX-powered filtering
 * - WooCommerce integration
 * - SEO-friendly URLs
 * - Mobile-responsive design
 * 
 * == Installation ==
 * 
 * 1. Upload the plugin files to `/wp-content/plugins/power-filter`
 * 2. Activate the plugin
 * 3. Go to Filter Sets > Add New to create your first filter set
 * 4. Use shortcodes or widgets to display filters
 * 
 * == Frequently Asked Questions ==
 * 
 * = Does it work with WooCommerce? =
 * Yes! Power Filter has built-in WooCommerce support.
 * 
 * = Can I filter custom post types? =
 * Yes, any public post type can be filtered.
 * 
 * == Changelog ==
 * 
 * = 1.0.0 =
 * * Initial release
 * 
 * == Upgrade Notice ==
 * 
 * = 1.0.0 =
 * Initial release - enjoy powerful filtering for your WordPress site!
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('POWER_FILTER_VERSION', '1.0.0');
define('POWER_FILTER_FILE', __FILE__);
define('POWER_FILTER_PATH', plugin_dir_path(__FILE__));
define('POWER_FILTER_URL', plugin_dir_url(__FILE__));
define('POWER_FILTER_BASENAME', plugin_basename(__FILE__));

/**
 * Main Power Filter Class
 */
final class Power_Filter {
    
    /**
     * Single instance
     */
    private static $instance = null;
    
    /**
     * Filter sets manager
     */
    public $filter_sets;
    
    /**
     * Query processor
     */
    public $query_processor;
    
    /**
     * AJAX handler
     */
    public $ajax;
    
    /**
     * Frontend renderer
     */
    public $frontend;
    
    /**
     * Admin manager
     */
    public $admin;
    
    /**
     * Get instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    /**
     * Load dependencies
     */
    private function load_dependencies() {
        // Core classes
        require_once POWER_FILTER_PATH . 'includes/class-filter-set.php';
        require_once POWER_FILTER_PATH . 'includes/class-filter-item.php';
        require_once POWER_FILTER_PATH . 'includes/class-query-processor.php';
        require_once POWER_FILTER_PATH . 'includes/class-ajax-handler.php';
        require_once POWER_FILTER_PATH . 'includes/class-frontend.php';
        require_once POWER_FILTER_PATH . 'includes/class-widget.php';
        require_once POWER_FILTER_PATH . 'includes/class-seo.php';
        require_once POWER_FILTER_PATH . 'includes/class-cache.php';
        require_once POWER_FILTER_PATH . 'includes/class-advanced-seo.php';
        require_once POWER_FILTER_PATH . 'includes/helper-functions.php';
        
        // Elementor integration
        if (did_action('elementor/loaded')) {
            require_once POWER_FILTER_PATH . 'includes/integrations/class-elementor.php';
        }
        
        // Admin classes
        if (is_admin()) {
            require_once POWER_FILTER_PATH . 'admin/class-admin.php';
            require_once POWER_FILTER_PATH . 'admin/class-filter-set-editor.php';
            require_once POWER_FILTER_PATH . 'admin/class-settings.php';
        }
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Init
        add_action('init', [$this, 'init']);
        
        // Widgets
        add_action('widgets_init', [$this, 'register_widgets']);
        
        // Scripts and styles
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_action('admin_enqueue_scripts', [$this, 'admin_enqueue_scripts']);
        
        // WooCommerce compatibility
        add_action('woocommerce_loaded', [$this, 'woocommerce_loaded']);
        
        // Shortcodes
        add_shortcode('power_filter', [$this, 'render_filter_shortcode']);
        add_shortcode('power_filter_results', [$this, 'render_results_shortcode']);
        add_shortcode('power_filter_chips', [$this, 'render_chips_shortcode']);
        add_shortcode('power_filter_sorting', [$this, 'render_sorting_shortcode']);
    }
    
    /**
     * Initialize
     */
    public function init() {
        // Initialize components
        $this->filter_sets = new PF_Filter_Set_Manager();
        $this->query_processor = new PF_Query_Processor();
        $this->ajax = new PF_Ajax_Handler();
        $this->frontend = new PF_Frontend();
        $this->seo = new PF_SEO();
        
        if (is_admin()) {
            $this->admin = new PF_Admin();
        }
        
        // Load text domain
        load_plugin_textdomain('power-filter', false, dirname(POWER_FILTER_BASENAME) . '/languages');
        
        // Register post type for filter sets
        $this->register_post_types();
    }
    
    /**
     * Register post types
     */
    private function register_post_types() {
        register_post_type('pf_filter_set', [
            'labels' => [
                'name' => __('Filter Sets', 'power-filter'),
                'singular_name' => __('Filter Set', 'power-filter'),
                'add_new' => __('Add New', 'power-filter'),
                'add_new_item' => __('Add New Filter Set', 'power-filter'),
                'edit_item' => __('Edit Filter Set', 'power-filter'),
                'new_item' => __('New Filter Set', 'power-filter'),
                'view_item' => __('View Filter Set', 'power-filter'),
                'search_items' => __('Search Filter Sets', 'power-filter'),
                'not_found' => __('No filter sets found', 'power-filter'),
                'not_found_in_trash' => __('No filter sets found in trash', 'power-filter'),
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_icon' => 'dashicons-filter',
            'supports' => ['title', 'author'],
            'capability_type' => 'post',
            'rewrite' => false,
        ]);
    }
    
    /**
     * Register widgets
     */
    public function register_widgets() {
        register_widget('PF_Widget');
    }
    
    /**
     * Enqueue frontend scripts and styles
     */
    public function enqueue_scripts() {
        // Styles
        wp_enqueue_style(
            'power-filter',
            POWER_FILTER_URL . 'assets/css/power-filter.css',
            [],
            POWER_FILTER_VERSION
        );
        
        // Check if we need jQuery UI slider
        $needs_slider = $this->needs_range_slider();
        
        // Script dependencies
        $deps = ['jquery'];
        if ($needs_slider) {
            $deps[] = 'jquery-ui-slider';
            // Enqueue jQuery UI CSS
            wp_enqueue_style(
                'jquery-ui',
                'https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css',
                [],
                '1.13.2'
            );
        }
        
        // Scripts
        wp_enqueue_script(
            'power-filter',
            POWER_FILTER_URL . 'assets/js/power-filter.js',
            $deps,
            POWER_FILTER_VERSION,
            true
        );
        
        // Localize script
        wp_localize_script('power-filter', 'powerFilter', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('power_filter_nonce'),
            'spinner' => POWER_FILTER_URL . 'assets/images/spinner.gif',
            'needsSlider' => $needs_slider,
            'i18n' => [
                'noResults' => __('No results found', 'power-filter'),
                'loading' => __('Loading...', 'power-filter'),
                'clearAll' => __('Clear All', 'power-filter'),
                'apply' => __('Apply Filters', 'power-filter'),
            ],
        ]);
    }
    
    /**
     * Check if current page needs range slider
     */
    private function needs_range_slider() {
        // Check if any filter set has a range slider filter
        $filter_sets = power_filter()->filter_sets->get_all();
        
        foreach ($filter_sets as $filter_set) {
            if (!empty($filter_set['filters'])) {
                foreach ($filter_set['filters'] as $filter) {
                    if (isset($filter['view_type']) && 
                        in_array($filter['view_type'], ['range_slider', 'range_input'], true)) {
                        return true;
                    }
                }
            }
        }
        
        return false;
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function admin_enqueue_scripts($hook) {
        $screen = get_current_screen();
        
        if ($screen && $screen->post_type === 'pf_filter_set') {
            wp_enqueue_style(
                'power-filter-admin',
                POWER_FILTER_URL . 'assets/css/admin.css',
                [],
                POWER_FILTER_VERSION
            );
            
            wp_enqueue_script(
                'power-filter-admin',
                POWER_FILTER_URL . 'assets/js/admin.js',
                ['jquery', 'jquery-ui-sortable'],
                POWER_FILTER_VERSION,
                true
            );
            
            wp_localize_script('power-filter-admin', 'powerFilterAdmin', [
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('power_filter_admin_nonce'),
            ]);
        }
    }
    
    /**
     * WooCommerce loaded
     */
    public function woocommerce_loaded() {
        // Add WooCommerce-specific filters
        add_filter('pf_filter_types', [$this, 'add_woocommerce_filter_types']);
    }
    
    /**
     * Add WooCommerce filter types
     */
    public function add_woocommerce_filter_types($types) {
        $types['price'] = __('Price', 'power-filter');
        $types['rating'] = __('Rating', 'power-filter');
        $types['stock_status'] = __('Stock Status', 'power-filter');
        $types['on_sale'] = __('On Sale', 'power-filter');
        
        return $types;
    }
    
    /**
     * Render filter shortcode
     */
    public function render_filter_shortcode($atts) {
        $atts = shortcode_atts([
            'set_id' => 0,
            'layout' => 'vertical',
        ], $atts);
        
        if (empty($atts['set_id'])) {
            return '';
        }
        
        return $this->frontend->render_filter_set($atts['set_id'], $atts);
    }
    
    /**
     * Render results shortcode
     */
    public function render_results_shortcode($atts) {
        $atts = shortcode_atts([
            'set_id' => 0,
        ], $atts);
        
        if (empty($atts['set_id'])) {
            return '';
        }
        
        return $this->frontend->render_results_container($atts['set_id']);
    }
    
    /**
     * Render chips shortcode
     */
    public function render_chips_shortcode($atts) {
        $atts = shortcode_atts([
            'set_id' => 0,
        ], $atts);
        
        if (empty($atts['set_id'])) {
            return '';
        }
        
        return $this->frontend->render_chips($atts['set_id']);
    }
    
    /**
     * Render sorting shortcode
     */
    public function render_sorting_shortcode($atts) {
        $atts = shortcode_atts([
            'set_id' => 0,
        ], $atts);
        
        if (empty($atts['set_id'])) {
            return '';
        }
        
        return $this->frontend->render_sorting($atts['set_id']);
    }
}

/**
 * Initialize plugin
 */
function power_filter() {
    return Power_Filter::get_instance();
}

// Initialize
power_filter();
