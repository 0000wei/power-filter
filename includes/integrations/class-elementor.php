<?php
/**
 * Elementor Integration Class
 * 
 * Provides Elementor widgets for Power Filter
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Check if Elementor is installed and active
 */
function pf_is_elementor_active() {
    return did_action('elementor/loaded');
}

// Only load if Elementor is active
add_action('plugins_loaded', function() {
    if (!pf_is_elementor_active()) {
        return;
    }
    
    // Initialize Elementor integration
    PF_Elementor_Integration::get_instance();
});

/**
 * Elementor Integration Class
 */
class PF_Elementor_Integration {
    
    /**
     * Single instance
     */
    private static $instance = null;
    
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
        add_action('elementor/widgets/register', [$this, 'register_widgets']);
        add_action('elementor/elements/categories_registered', [$this, 'register_category']);
        add_action('elementor/frontend/after_register_scripts', [$this, 'register_scripts']);
        add_action('elementor/editor/after_enqueue_scripts', [$this, 'editor_scripts']);
    }
    
    /**
     * Register Elementor category
     */
    public function register_category($elements_manager) {
        $elements_manager->add_category(
            'power-filter',
            [
                'title' => __('Power Filter', 'power-filter'),
                'icon' => 'fas fa-filter',
            ]
        );
    }
    
    /**
     * Register widgets
     */
    public function register_widgets($widgets_manager) {
        // Load widget classes
        require_once POWER_FILTER_PATH . 'includes/integrations/elementor/class-widget-filters.php';
        require_once POWER_FILTER_PATH . 'includes/integrations/elementor/class-widget-results.php';
        require_once POWER_FILTER_PATH . 'includes/integrations/elementor/class-widget-sorting.php';
        require_once POWER_FILTER_PATH . 'includes/integrations/elementor/class-widget-chips.php';
        
        // Register widgets
        $widgets_manager->register(new \PF_Elementor_Widget_Filters());
        $widgets_manager->register(new \PF_Elementor_Widget_Results());
        $widgets_manager->register(new \PF_Elementor_Widget_Sorting());
        $widgets_manager->register(new \PF_Elementor_Widget_Chips());
    }
    
    /**
     * Register scripts for Elementor frontend
     */
    public function register_scripts() {
        // Power Filter scripts are already registered in main plugin
        // Just ensure they're enqueued when Elementor widgets are used
    }
    
    /**
     * Editor scripts
     */
    public function editor_scripts() {
        wp_enqueue_style(
            'power-filter-elementor-editor',
            POWER_FILTER_URL . 'assets/css/elementor-editor.css',
            [],
            POWER_FILTER_VERSION
        );
    }
}
