<?php
/**
 * Admin Class
 * 
 * Main admin functionality
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PF_Admin {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', [$this, 'add_menu']);
        add_filter('manage_pf_filter_set_posts_columns', [$this, 'add_columns']);
        add_action('manage_pf_filter_set_posts_custom_column', [$this, 'render_column'], 10, 2);
        add_filter('post_row_actions', [$this, 'add_row_actions'], 10, 2);
        add_action('admin_init', [$this, 'handle_actions']);
        add_action('admin_notices', [$this, 'admin_notices']);
        add_filter('post_updated_messages', [$this, 'updated_messages']);
        
        // Meta boxes
        add_action('add_meta_boxes_pf_filter_set', [$this, 'add_meta_boxes']);
        add_action('save_post_pf_filter_set', [$this, 'save_meta_boxes'], 10, 2);
    }
    
    /**
     * Add menu
     */
    public function add_menu() {
        // Settings submenu
        add_submenu_page(
            'edit.php?post_type=pf_filter_set',
            __('Settings', 'power-filter'),
            __('Settings', 'power-filter'),
            'manage_options',
            'power-filter-settings',
            [$this, 'render_settings_page']
        );
        
        // Import/Export submenu
        add_submenu_page(
            'edit.php?post_type=pf_filter_set',
            __('Import/Export', 'power-filter'),
            __('Import/Export', 'power-filter'),
            'manage_options',
            'power-filter-io',
            [$this, 'render_io_page']
        );
    }
    
    /**
     * Add columns to filter set list
     */
    public function add_columns($columns) {
        $new_columns = [
            'cb' => $columns['cb'],
            'title' => $columns['title'],
            'post_type' => __('Post Type', 'power-filter'),
            'filters_count' => __('Filters', 'power-filter'),
            'shortcode' => __('Shortcode', 'power-filter'),
            'date' => $columns['date'],
        ];
        
        return $new_columns;
    }
    
    /**
     * Render custom column
     */
    public function render_column($column, $post_id) {
        switch ($column) {
            case 'post_type':
                $post_type = get_post_meta($post_id, 'post_type', true);
                $post_types = power_filter()->filter_sets->get_post_types();
                echo isset($post_types[$post_type]) ? esc_html($post_types[$post_type]) : esc_html($post_type);
                break;
                
            case 'filters_count':
                $filters = get_post_meta($post_id, 'filters', true);
                $count = is_array($filters) ? count($filters) : 0;
                echo '<span class="pf-badge">' . intval($count) . '</span>';
                break;
                
            case 'shortcode':
                echo '<code>[power_filter set_id="' . $post_id . '"]</code>';
                echo '<button type="button" class="button button-small pf-copy-shortcode" data-shortcode=\'[power_filter set_id="' . $post_id . '"]\'>';
                echo '<span class="dashicons dashicons-admin-page"></span>';
                echo '</button>';
                break;
        }
    }
    
    /**
     * Add row actions
     */
    public function add_row_actions($actions, $post) {
        if ($post->post_type !== 'pf_filter_set') {
            return $actions;
        }
        
        // Duplicate action
        $duplicate_url = wp_nonce_url(
            add_query_arg([
                'action' => 'pf_duplicate',
                'post' => $post->ID,
            ], admin_url('admin.php')),
            'pf_duplicate_' . $post->ID
        );
        
        $actions['duplicate'] = sprintf(
            '<a href="%s">%s</a>',
            esc_url($duplicate_url),
            __('Duplicate', 'power-filter')
        );
        
        // Export action
        $export_url = wp_nonce_url(
            add_query_arg([
                'action' => 'pf_export',
                'post' => $post->ID,
            ], admin_url('admin.php')),
            'pf_export_' . $post->ID
        );
        
        $actions['export'] = sprintf(
            '<a href="%s">%s</a>',
            esc_url($export_url),
            __('Export', 'power-filter')
        );
        
        return $actions;
    }
    
    /**
     * Handle admin actions
     */
    public function handle_actions() {
        // Duplicate
        if (isset($_GET['action']) && $_GET['action'] === 'pf_duplicate') {
            $post_id = isset($_GET['post']) ? absint($_GET['post']) : 0;
            
            // Verify nonce
            if (empty($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'pf_duplicate_' . $post_id)) {
                wp_die(__('Security check failed', 'power-filter'));
            }
            
            // Check permissions
            if (!current_user_can('edit_post', $post_id)) {
                wp_die(__('You do not have permission to duplicate this filter set.', 'power-filter'));
            }
            
            $new_id = power_filter()->filter_sets->duplicate($post_id);
            
            if ($new_id) {
                wp_safe_redirect(add_query_arg([
                    'post_type' => 'pf_filter_set',
                    'pf_notice' => 'duplicated',
                ], admin_url('edit.php')));
                exit;
            }
        }
        
        // Export
        if (isset($_GET['action']) && $_GET['action'] === 'pf_export') {
            $post_id = isset($_GET['post']) ? absint($_GET['post']) : 0;
            
            // Verify nonce
            if (empty($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'pf_export_' . $post_id)) {
                wp_die(__('Security check failed', 'power-filter'));
            }
            
            // Check permissions
            if (!current_user_can('edit_post', $post_id)) {
                wp_die(__('You do not have permission to export this filter set.', 'power-filter'));
            }
            
            $data = power_filter()->filter_sets->export($post_id);
            
            if ($data) {
                // Sanitize filename
                $filename = sanitize_file_name('filter-set-' . $post_id . '.json');
                
                header('Content-Type: application/json');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Cache-Control: no-cache, must-revalidate');
                header('Expires: 0');
                echo $data;
                exit;
            }
        }
        
        // Import
        if (isset($_POST['pf_import']) && current_user_can('manage_options')) {
            check_admin_referer('pf_import_nonce');
            
            // Validate file upload
            if (empty($_FILES['pf_import_file']['tmp_name'])) {
                wp_die(__('No file uploaded.', 'power-filter'));
            }
            
            // Check file type
            $file_type = wp_check_filetype($_FILES['pf_import_file']['name']);
            if ($file_type['ext'] !== 'json') {
                wp_die(__('Invalid file type. Please upload a JSON file.', 'power-filter'));
            }
            
            // Check file size (max 1MB)
            if ($_FILES['pf_import_file']['size'] > 1048576) {
                wp_die(__('File too large. Maximum size is 1MB.', 'power-filter'));
            }
            
            $data = file_get_contents($_FILES['pf_import_file']['tmp_name']);
            
            // Validate JSON
            $decoded = json_decode($data, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                wp_die(__('Invalid JSON file.', 'power-filter'));
            }
            
            $result = power_filter()->filter_sets->import($data);
            
            if ($result) {
                wp_safe_redirect(add_query_arg([
                    'post_type' => 'pf_filter_set',
                    'pf_notice' => 'imported',
                ], admin_url('edit.php')));
                exit;
            }
        }
    }
    
    /**
     * Admin notices
     */
    public function admin_notices() {
        if (!isset($_GET['pf_notice'])) {
            return;
        }
        
        $notices = [
            'duplicated' => __('Filter set duplicated successfully.', 'power-filter'),
            'imported' => __('Filter set imported successfully.', 'power-filter'),
        ];
        
        $notice = $_GET['pf_notice'];
        
        if (isset($notices[$notice])) {
            echo '<div class="notice notice-success is-dismissible">';
            echo '<p>' . esc_html($notices[$notice]) . '</p>';
            echo '</div>';
        }
    }
    
    /**
     * Updated messages
     */
    public function updated_messages($messages) {
        $messages['pf_filter_set'] = [
            1 => __('Filter set updated.', 'power-filter'),
            4 => __('Filter set updated.', 'power-filter'),
            6 => __('Filter set published.', 'power-filter'),
            7 => __('Filter set saved.', 'power-filter'),
            8 => __('Filter set submitted.', 'power-filter'),
        ];
        
        return $messages;
    }
    
    /**
     * Add meta boxes
     */
    public function add_meta_boxes() {
        // Filter Set Settings
        add_meta_box(
            'pf_filter_set_settings',
            __('Filter Set Settings', 'power-filter'),
            [$this, 'render_settings_meta_box'],
            'pf_filter_set',
            'normal',
            'high'
        );
        
        // Filters
        add_meta_box(
            'pf_filters',
            __('Filters', 'power-filter'),
            [$this, 'render_filters_meta_box'],
            'pf_filter_set',
            'normal',
            'high'
        );
        
        // Display Settings
        add_meta_box(
            'pf_display_settings',
            __('Display Settings', 'power-filter'),
            [$this, 'render_display_meta_box'],
            'pf_filter_set',
            'side',
            'default'
        );
        
        // Shortcodes
        add_meta_box(
            'pf_shortcodes',
            __('Shortcodes', 'power-filter'),
            [$this, 'render_shortcodes_meta_box'],
            'pf_filter_set',
            'side',
            'default'
        );
    }
    
    /**
     * Render settings meta box
     */
    public function render_settings_meta_box($post) {
        wp_nonce_field('pf_save_filter_set', 'pf_nonce');
        
        $post_type_value = get_post_meta($post->ID, 'post_type', true);
        $post_types = power_filter()->filter_sets->get_post_types();
        ?>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="pf_post_type"><?php _e('Post Type', 'power-filter'); ?></label>
                </th>
                <td>
                    <select name="pf_post_type" id="pf_post_type" class="regular-text">
                        <?php foreach ($post_types as $value => $label) : ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($post_type_value, $value); ?>>
                                <?php echo esc_html($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description"><?php _e('Select the post type to filter.', 'power-filter'); ?></p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="pf_layout"><?php _e('Layout', 'power-filter'); ?></label>
                </th>
                <td>
                    <?php $layout = get_post_meta($post->ID, 'layout', true); ?>
                    <select name="pf_layout" id="pf_layout">
                        <option value="vertical" <?php selected($layout, 'vertical'); ?>><?php _e('Vertical', 'power-filter'); ?></option>
                        <option value="horizontal" <?php selected($layout, 'horizontal'); ?>><?php _e('Horizontal', 'power-filter'); ?></option>
                    </select>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="pf_submission_mode"><?php _e('Submission Mode', 'power-filter'); ?></label>
                </th>
                <td>
                    <?php $mode = get_post_meta($post->ID, 'submission_mode', true); ?>
                    <select name="pf_submission_mode" id="pf_submission_mode">
                        <option value="auto" <?php selected($mode, 'auto'); ?>><?php _e('Auto (on change)', 'power-filter'); ?></option>
                        <option value="button" <?php selected($mode, 'button'); ?>><?php _e('Button click', 'power-filter'); ?></option>
                    </select>
                </td>
            </tr>
            
            <tr>
                <th scope="row"><?php _e('Options', 'power-filter'); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="pf_ajax_enabled" value="1" 
                            <?php checked(get_post_meta($post->ID, 'ajax_enabled', true), '1'); ?>>
                        <?php _e('Enable AJAX filtering', 'power-filter'); ?>
                    </label><br>
                    
                    <label>
                        <input type="checkbox" name="pf_show_count" value="1" 
                            <?php checked(get_post_meta($post->ID, 'show_count', true), '1'); ?>>
                        <?php _e('Show filter counts', 'power-filter'); ?>
                    </label><br>
                    
                    <label>
                        <input type="checkbox" name="pf_show_search" value="1" 
                            <?php checked(get_post_meta($post->ID, 'show_search', true), '1'); ?>>
                        <?php _e('Show search box', 'power-filter'); ?>
                    </label><br>
                    
                    <label>
                        <input type="checkbox" name="pf_show_sorting" value="1" 
                            <?php checked(get_post_meta($post->ID, 'show_sorting', true), '1'); ?>>
                        <?php _e('Show sorting dropdown', 'power-filter'); ?>
                    </label><br>
                    
                    <label>
                        <input type="checkbox" name="pf_show_chips" value="1" 
                            <?php checked(get_post_meta($post->ID, 'show_chips', true), '1'); ?>>
                        <?php _e('Show active filter chips', 'power-filter'); ?>
                    </label>
                </td>
            </tr>
        </table>
        <?php
    }
    
    /**
     * Render filters meta box
     */
    public function render_filters_meta_box($post) {
        $filters = get_post_meta($post->ID, 'filters', true);
        if (!is_array($filters)) {
            $filters = [];
        }
        
        $filter_types = power_filter()->filter_sets->get_filter_types();
        $view_types = power_filter()->filter_sets->get_view_types();
        ?>
        <div id="pf-filters-container">
            <div id="pf-filters-list">
                <?php if (!empty($filters)) : ?>
                    <?php foreach ($filters as $index => $filter) : ?>
                        <?php $this->render_filter_item($filter, $index); ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <button type="button" class="button button-secondary" id="pf-add-filter">
                <span class="dashicons dashicons-plus-alt2"></span>
                <?php _e('Add Filter', 'power-filter'); ?>
            </button>
        </div>
        
        <!-- Filter Template -->
        <script type="text/template" id="pf-filter-template">
            <?php $this->render_filter_item([], '{{INDEX}}'); ?>
        </script>
        <?php
    }
    
    /**
     * Render single filter item
     */
    private function render_filter_item($filter, $index) {
        $filter_types = power_filter()->filter_sets->get_filter_types();
        $view_types = power_filter()->filter_sets->get_view_types();
        $is_template = strpos($index, '{{') !== false;
        
        // Get taxonomies based on post type
        $post_type = get_post_meta(get_the_ID(), 'post_type', true);
        if (!$post_type) $post_type = 'post';
        $taxonomies = power_filter()->filter_sets->get_taxonomies($post_type);
        ?>
        <div class="pf-filter-item" data-index="<?php echo esc_attr($index); ?>">
            <div class="pf-filter-header">
                <span class="pf-filter-drag-handle dashicons dashicons-menu"></span>
                <span class="pf-filter-title">
                    <?php echo !empty($filter['label']) ? esc_html($filter['label']) : __('New Filter', 'power-filter'); ?>
                </span>
                <button type="button" class="pf-filter-toggle">
                    <span class="dashicons dashicons-arrow-down"></span>
                </button>
                <button type="button" class="pf-filter-remove">
                    <span class="dashicons dashicons-trash"></span>
                </button>
            </div>
            
            <div class="pf-filter-body">
                <table class="form-table">
                    <tr>
                        <th><?php _e('Label', 'power-filter'); ?></th>
                        <td>
                            <input type="text" name="pf_filters[<?php echo esc_attr($index); ?>][label]" 
                                value="<?php echo isset($filter['label']) ? esc_attr($filter['label']) : ''; ?>" 
                                class="regular-text pf-filter-label-input">
                        </td>
                    </tr>
                    
                    <tr>
                        <th><?php _e('Type', 'power-filter'); ?></th>
                        <td>
                            <select name="pf_filters[<?php echo esc_attr($index); ?>][type]" class="pf-filter-type">
                                <?php foreach ($filter_types as $value => $label) : ?>
                                    <option value="<?php echo esc_attr($value); ?>" 
                                        <?php selected(isset($filter['type']) ? $filter['type'] : '', $value); ?>>
                                        <?php echo esc_html($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    
                    <tr class="pf-taxonomy-source" <?php echo (!isset($filter['type']) || $filter['type'] !== 'taxonomy') ? 'style="display:none;"' : ''; ?>>
                        <th><?php _e('Taxonomy', 'power-filter'); ?></th>
                        <td>
                            <select name="pf_filters[<?php echo esc_attr($index); ?>][source]" class="pf-filter-source pf-taxonomy-select">
                                <?php foreach ($taxonomies as $value => $label) : ?>
                                    <option value="<?php echo esc_attr($value); ?>" 
                                        <?php selected(isset($filter['source']) ? $filter['source'] : '', $value); ?>>
                                        <?php echo esc_html($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    
                    <tr class="pf-meta-source" <?php echo (!isset($filter['type']) || $filter['type'] !== 'meta') ? 'style="display:none;"' : ''; ?>>
                        <th><?php _e('Meta Key', 'power-filter'); ?></th>
                        <td>
                            <input type="text" name="pf_filters[<?php echo esc_attr($index); ?>][source]" 
                                value="<?php echo isset($filter['source']) ? esc_attr($filter['source']) : ''; ?>" 
                                class="regular-text pf-filter-source pf-meta-input"
                                placeholder="<?php esc_attr_e('e.g., price, color', 'power-filter'); ?>">
                        </td>
                    </tr>
                    
                    <tr>
                        <th><?php _e('View Type', 'power-filter'); ?></th>
                        <td>
                            <select name="pf_filters[<?php echo esc_attr($index); ?>][view_type]">
                                <?php foreach ($view_types as $value => $label) : ?>
                                    <option value="<?php echo esc_attr($value); ?>" 
                                        <?php selected(isset($filter['view_type']) ? $filter['view_type'] : 'checkbox', $value); ?>>
                                        <?php echo esc_html($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    
                    <tr>
                        <th><?php _e('Options', 'power-filter'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="pf_filters[<?php echo esc_attr($index); ?>][show_count]" value="1"
                                    <?php checked(isset($filter['show_count']) ? $filter['show_count'] : false); ?>>
                                <?php _e('Show count', 'power-filter'); ?>
                            </label><br>
                            
                            <label>
                                <input type="checkbox" name="pf_filters[<?php echo esc_attr($index); ?>][hierarchical]" value="1"
                                    <?php checked(isset($filter['hierarchical']) ? $filter['hierarchical'] : false); ?>>
                                <?php _e('Hierarchical', 'power-filter'); ?>
                            </label><br>
                            
                            <label>
                                <input type="checkbox" name="pf_filters[<?php echo esc_attr($index); ?>][hide_empty]" value="1"
                                    <?php checked(isset($filter['hide_empty']) ? $filter['hide_empty'] : true); ?>>
                                <?php _e('Hide empty', 'power-filter'); ?>
                            </label>
                        </td>
                    </tr>
                    
                    <tr class="pf-range-options" <?php echo (!isset($filter['view_type']) || !in_array($filter['view_type'], ['range_slider', 'range_input'])) ? 'style="display:none;"' : ''; ?>>
                        <th><?php _e('Range', 'power-filter'); ?></th>
                        <td>
                            <input type="number" name="pf_filters[<?php echo esc_attr($index); ?>][min_value]" 
                                value="<?php echo isset($filter['min_value']) ? esc_attr($filter['min_value']) : '0'; ?>" 
                                placeholder="<?php esc_attr_e('Min', 'power-filter'); ?>" style="width: 80px;">
                            <input type="number" name="pf_filters[<?php echo esc_attr($index); ?>][max_value]" 
                                value="<?php echo isset($filter['max_value']) ? esc_attr($filter['max_value']) : '100'; ?>" 
                                placeholder="<?php esc_attr_e('Max', 'power-filter'); ?>" style="width: 80px;">
                            <input type="number" name="pf_filters[<?php echo esc_attr($index); ?>][step]" 
                                value="<?php echo isset($filter['step']) ? esc_attr($filter['step']) : '1'; ?>" 
                                placeholder="<?php esc_attr_e('Step', 'power-filter'); ?>" style="width: 60px;">
                        </td>
                    </tr>
                </table>
                
                <input type="hidden" name="pf_filters[<?php echo esc_attr($index); ?>][id]" 
                    value="<?php echo isset($filter['id']) ? esc_attr($filter['id']) : uniqid('pf_'); ?>">
            </div>
        </div>
        <?php
    }
    
    /**
     * Render display meta box
     */
    public function render_display_meta_box($post) {
        ?>
        <p>
            <label for="pf_results_selector"><?php _e('Results Container Selector', 'power-filter'); ?></label>
            <input type="text" id="pf_results_selector" name="pf_results_selector" 
                value="<?php echo esc_attr(get_post_meta($post->ID, 'results_selector', true)); ?>" 
                class="widefat" placeholder=".products, .posts-container">
            <span class="description"><?php _e('CSS selector for results container (for AJAX)', 'power-filter'); ?></span>
        </p>
        
        <p>
            <label for="pf_pagination_selector"><?php _e('Pagination Selector', 'power-filter'); ?></label>
            <input type="text" id="pf_pagination_selector" name="pf_pagination_selector" 
                value="<?php echo esc_attr(get_post_meta($post->ID, 'pagination_selector', true)); ?>" 
                class="widefat" placeholder=".pagination, .nav-links">
        </p>
        
        <p>
            <label for="pf_mobile_mode"><?php _e('Mobile Mode', 'power-filter'); ?></label>
            <select id="pf_mobile_mode" name="pf_mobile_mode" class="widefat">
                <?php $mobile_mode = get_post_meta($post->ID, 'mobile_mode', true); ?>
                <option value="popup" <?php selected($mobile_mode, 'popup'); ?>><?php _e('Popup', 'power-filter'); ?></option>
                <option value="drawer" <?php selected($mobile_mode, 'drawer'); ?>><?php _e('Side Drawer', 'power-filter'); ?></option>
                <option value="inline" <?php selected($mobile_mode, 'inline'); ?>><?php _e('Inline (same as desktop)', 'power-filter'); ?></option>
            </select>
        </p>
        
        <p>
            <label for="pf_url_mode"><?php _e('URL Mode', 'power-filter'); ?></label>
            <select id="pf_url_mode" name="pf_url_mode" class="widefat">
                <?php $url_mode = get_post_meta($post->ID, 'url_mode', true); ?>
                <option value="query" <?php selected($url_mode, 'query'); ?>><?php _e('Query params (?category=...)', 'power-filter'); ?></option>
                <option value="pretty" <?php selected($url_mode, 'pretty'); ?>><?php _e('Pretty URLs (/category/...)', 'power-filter'); ?></option>
            </select>
        </p>
        <?php
    }
    
    /**
     * Render shortcodes meta box
     */
    public function render_shortcodes_meta_box($post) {
        ?>
        <p>
            <label><?php _e('Filters', 'power-filter'); ?></label>
            <code class="pf-shortcode-display">[power_filter set_id="<?php echo $post->ID; ?>"]</code>
        </p>
        
        <p>
            <label><?php _e('Results', 'power-filter'); ?></label>
            <code class="pf-shortcode-display">[power_filter_results set_id="<?php echo $post->ID; ?>"]</code>
        </p>
        
        <p>
            <label><?php _e('Sorting', 'power-filter'); ?></label>
            <code class="pf-shortcode-display">[power_filter_sorting set_id="<?php echo $post->ID; ?>"]</code>
        </p>
        
        <p>
            <label><?php _e('Active Filters', 'power-filter'); ?></label>
            <code class="pf-shortcode-display">[power_filter_chips set_id="<?php echo $post->ID; ?>"]</code>
        </p>
        <?php
    }
    
    /**
     * Save meta boxes
     */
    public function save_meta_boxes($post_id, $post) {
        if (!isset($_POST['pf_nonce']) || !wp_verify_nonce($_POST['pf_nonce'], 'pf_save_filter_set')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Save post type
        if (isset($_POST['pf_post_type'])) {
            update_post_meta($post_id, 'post_type', sanitize_text_field($_POST['pf_post_type']));
        }
        
        // Save layout
        if (isset($_POST['pf_layout'])) {
            update_post_meta($post_id, 'layout', sanitize_text_field($_POST['pf_layout']));
        }
        
        // Save submission mode
        if (isset($_POST['pf_submission_mode'])) {
            update_post_meta($post_id, 'submission_mode', sanitize_text_field($_POST['pf_submission_mode']));
        }
        
        // Save checkboxes
        $checkboxes = [
            'ajax_enabled' => 'pf_ajax_enabled',
            'show_count' => 'pf_show_count',
            'show_search' => 'pf_show_search',
            'show_sorting' => 'pf_show_sorting',
            'show_chips' => 'pf_show_chips',
        ];
        
        foreach ($checkboxes as $meta_key => $post_key) {
            update_post_meta($post_id, $meta_key, isset($_POST[$post_key]) ? '1' : '0');
        }
        
        // Save display settings
        if (isset($_POST['pf_results_selector'])) {
            update_post_meta($post_id, 'results_selector', sanitize_text_field($_POST['pf_results_selector']));
        }
        
        if (isset($_POST['pf_pagination_selector'])) {
            update_post_meta($post_id, 'pagination_selector', sanitize_text_field($_POST['pf_pagination_selector']));
        }
        
        if (isset($_POST['pf_mobile_mode'])) {
            update_post_meta($post_id, 'mobile_mode', sanitize_text_field($_POST['pf_mobile_mode']));
        }
        
        if (isset($_POST['pf_url_mode'])) {
            update_post_meta($post_id, 'url_mode', sanitize_text_field($_POST['pf_url_mode']));
        }
        
        // Save filters
        if (isset($_POST['pf_filters']) && is_array($_POST['pf_filters'])) {
            $filters = [];
            
            foreach ($_POST['pf_filters'] as $filter) {
                $filters[] = [
                    'id' => sanitize_text_field($filter['id']),
                    'type' => sanitize_text_field($filter['type']),
                    'source' => sanitize_text_field($filter['source']),
                    'label' => sanitize_text_field($filter['label']),
                    'view_type' => sanitize_text_field($filter['view_type']),
                    'show_count' => isset($filter['show_count']),
                    'hierarchical' => isset($filter['hierarchical']),
                    'hide_empty' => isset($filter['hide_empty']),
                    'min_value' => isset($filter['min_value']) ? floatval($filter['min_value']) : 0,
                    'max_value' => isset($filter['max_value']) ? floatval($filter['max_value']) : 100,
                    'step' => isset($filter['step']) ? floatval($filter['step']) : 1,
                ];
            }
            
            update_post_meta($post_id, 'filters', $filters);
        }
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        if (isset($_POST['pf_save_settings']) && current_user_can('manage_options')) {
            check_admin_referer('pf_settings_nonce');
            
            $settings = [
                'default_layout' => sanitize_text_field($_POST['pf_default_layout']),
                'default_submission_mode' => sanitize_text_field($_POST['pf_default_submission_mode']),
                'enable_seo' => isset($_POST['pf_enable_seo']),
                'enable_sitemap' => isset($_POST['pf_enable_sitemap']),
                'cache_enabled' => isset($_POST['pf_cache_enabled']),
            ];
            
            update_option('power_filter_settings', $settings);
            
            echo '<div class="notice notice-success is-dismissible"><p>' . __('Settings saved.', 'power-filter') . '</p></div>';
        }
        
        $settings = get_option('power_filter_settings', [
            'default_layout' => 'vertical',
            'default_submission_mode' => 'auto',
            'enable_seo' => true,
            'enable_sitemap' => true,
            'cache_enabled' => true,
        ]);
        ?>
        <div class="wrap">
            <h1><?php _e('Power Filter Settings', 'power-filter'); ?></h1>
            
            <form method="post">
                <?php wp_nonce_field('pf_settings_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th><?php _e('Default Layout', 'power-filter'); ?></th>
                        <td>
                            <select name="pf_default_layout">
                                <option value="vertical" <?php selected($settings['default_layout'], 'vertical'); ?>><?php _e('Vertical', 'power-filter'); ?></option>
                                <option value="horizontal" <?php selected($settings['default_layout'], 'horizontal'); ?>><?php _e('Horizontal', 'power-filter'); ?></option>
                            </select>
                        </td>
                    </tr>
                    
                    <tr>
                        <th><?php _e('Default Submission Mode', 'power-filter'); ?></th>
                        <td>
                            <select name="pf_default_submission_mode">
                                <option value="auto" <?php selected($settings['default_submission_mode'], 'auto'); ?>><?php _e('Auto', 'power-filter'); ?></option>
                                <option value="button" <?php selected($settings['default_submission_mode'], 'button'); ?>><?php _e('Button', 'power-filter'); ?></option>
                            </select>
                        </td>
                    </tr>
                    
                    <tr>
                        <th><?php _e('SEO Features', 'power-filter'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="pf_enable_seo" <?php checked($settings['enable_seo']); ?>>
                                <?php _e('Enable SEO features (title, meta description)', 'power-filter'); ?>
                            </label><br>
                            
                            <label>
                                <input type="checkbox" name="pf_enable_sitemap" <?php checked($settings['enable_sitemap']); ?>>
                                <?php _e('Enable filter sitemap', 'power-filter'); ?>
                            </label>
                        </td>
                    </tr>
                    
                    <tr>
                        <th><?php _e('Performance', 'power-filter'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="pf_cache_enabled" <?php checked($settings['cache_enabled']); ?>>
                                <?php _e('Enable filter caching', 'power-filter'); ?>
                            </label>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <input type="submit" name="pf_save_settings" class="button button-primary" value="<?php esc_attr_e('Save Settings', 'power-filter'); ?>">
                </p>
            </form>
        </div>
        <?php
    }
    
    /**
     * Render import/export page
     */
    public function render_io_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Import/Export Filter Sets', 'power-filter'); ?></h1>
            
            <div class="pf-io-section">
                <h2><?php _e('Export All Filter Sets', 'power-filter'); ?></h2>
                <p><?php _e('Export all your filter sets to a JSON file for backup or migration.', 'power-filter'); ?></p>
                
                <form method="post" action="<?php echo admin_url('admin-ajax.php'); ?>">
                    <input type="hidden" name="action" value="pf_export_all">
                    <?php wp_nonce_field('pf_export_all'); ?>
                    <button type="submit" class="button button-secondary">
                        <?php _e('Export All', 'power-filter'); ?>
                    </button>
                </form>
            </div>
            
            <div class="pf-io-section">
                <h2><?php _e('Import Filter Sets', 'power-filter'); ?></h2>
                <p><?php _e('Import filter sets from a JSON file.', 'power-filter'); ?></p>
                
                <form method="post" enctype="multipart/form-data">
                    <?php wp_nonce_field('pf_import_nonce'); ?>
                    <input type="file" name="pf_import_file" accept=".json">
                    <button type="submit" name="pf_import" class="button button-secondary">
                        <?php _e('Import', 'power-filter'); ?>
                    </button>
                </form>
            </div>
        </div>
        
        <style>
            .pf-io-section {
                background: #fff;
                padding: 20px;
                margin: 20px 0;
                border: 1px solid #ccc;
                border-radius: 4px;
            }
        </style>
        <?php
    }
}
