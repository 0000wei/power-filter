<?php
/**
 * Frontend Class
 * 
 * Renders filter UI on the frontend
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PF_Frontend {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('wp_footer', [$this, 'render_mobile_popup']);
    }
    
    /**
     * Render filter set
     */
    public function render_filter_set($set_id, $args = []) {
        $filter_set = power_filter()->filter_sets->get($set_id);
        
        if (!$filter_set) {
            return '';
        }
        
        $defaults = [
            'layout' => $filter_set['settings']['layout'],
            'show_search' => $filter_set['settings']['show_search'],
            'show_sorting' => $filter_set['settings']['show_sorting'],
            'show_chips' => $filter_set['settings']['show_chips'],
        ];
        
        $args = wp_parse_args($args, $defaults);
        
        // Start output
        ob_start();
        
        echo '<div class="pf-filter-wrapper" data-set-id="' . esc_attr($set_id) . '">';
        
        // Mobile toggle
        echo '<button class="pf-mobile-toggle" style="display: none;">';
        echo '<span class="dashicons dashicons-filter"></span>';
        echo '<span class="pf-mobile-toggle-text">' . __('Filters', 'power-filter') . '</span>';
        if (power_filter()->query_processor->has_active_filters()) {
            echo '<span class="pf-mobile-badge">' . count(power_filter()->query_processor->get_active_filters()) . '</span>';
        }
        echo '</button>';
        
        echo '<form class="pf-filter-form pf-layout-' . esc_attr($args['layout']) . '" method="get" action="">';
        
        // Search box
        if ($args['show_search']) {
            echo $this->render_search_box($set_id);
        }
        
        // Active filters chips
        if ($args['show_chips']) {
            echo $this->render_chips($set_id);
        }
        
        // Filters
        echo '<div class="pf-filters-container">';
        
        foreach ($filter_set['filters'] as $filter_data) {
            $filter = new PF_Filter_Item($filter_data);
            echo $filter->render();
        }
        
        echo '</div>';
        
        // Action buttons
        echo '<div class="pf-filter-actions">';
        
        if ($filter_set['settings']['submission_mode'] === 'button') {
            echo '<button type="submit" class="pf-apply-button">' . __('Apply Filters', 'power-filter') . '</button>';
        }
        
        echo '<button type="button" class="pf-clear-button">' . __('Clear All', 'power-filter') . '</button>';
        echo '</div>';
        
        echo '</form>';
        echo '</div>';
        
        return ob_get_clean();
    }
    
    /**
     * Render search box
     */
    public function render_search_box($set_id) {
        $search_value = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        
        $html = '<div class="pf-search-box">';
        $html .= '<input type="text" name="s" value="' . esc_attr($search_value) . '" placeholder="' . esc_attr__('Search...', 'power-filter') . '" class="pf-search-input">';
        $html .= '<button type="submit" class="pf-search-button">';
        $html .= '<span class="dashicons dashicons-search"></span>';
        $html .= '</button>';
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Render chips (active filters)
     */
    public function render_chips($set_id) {
        $active_filters = power_filter()->query_processor->get_active_filters();
        
        if (empty($active_filters)) {
            return '';
        }
        
        $html = '<div class="pf-chips">';
        
        foreach ($active_filters as $filter_id => $data) {
            $filter = $data['filter'];
            $values = $data['values'];
            
            foreach ($values as $value) {
                $label = $filter->label . ': ' . $this->get_value_label($filter, $value);
                
                $html .= '<span class="pf-chip" data-filter="' . esc_attr($filter->get_param_name()) . '" data-value="' . esc_attr($value) . '">';
                $html .= esc_html($label);
                $html .= '<button type="button" class="pf-chip-remove">&times;</button>';
                $html .= '</span>';
            }
        }
        
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Get human-readable value label
     */
    private function get_value_label($filter, $value) {
        if ($filter->type === 'taxonomy') {
            $term = get_term_by('slug', $value, $filter->source);
            return $term ? $term->name : $value;
        }
        
        if ($filter->type === 'author') {
            $user = get_user_by('id', $value);
            return $user ? $user->display_name : $value;
        }
        
        return $value;
    }
    
    /**
     * Render sorting widget
     */
    public function render_sorting($set_id) {
        $orderby = isset($_GET['orderby']) ? sanitize_text_field($_GET['orderby']) : '';
        $order = isset($_GET['order']) ? sanitize_text_field($_GET['order']) : 'DESC';
        
        $options = [
            'date' => __('Newest', 'power-filter'),
            'date_asc' => __('Oldest', 'power-filter'),
            'title_asc' => __('Title A-Z', 'power-filter'),
            'title_desc' => __('Title Z-A', 'power-filter'),
        ];
        
        // WooCommerce options
        if (class_exists('WooCommerce')) {
            $options = [
                'date' => __('Newest', 'power-filter'),
                'price_asc' => __('Price: Low to High', 'power-filter'),
                'price_desc' => __('Price: High to Low', 'power-filter'),
                'popularity' => __('Best Selling', 'power-filter'),
                'rating' => __('Top Rated', 'power-filter'),
            ];
        }
        
        $html = '<div class="pf-sorting" data-set-id="' . esc_attr($set_id) . '">';
        $html .= '<label class="pf-sorting-label">' . __('Sort by:', 'power-filter') . '</label>';
        $html .= '<select name="pf_sorting" class="pf-sorting-select">';
        
        foreach ($options as $value => $label) {
            $selected = ($orderby . '_' . $order === $value || ($orderby === '' && $value === 'date')) ? ' selected' : '';
            $html .= '<option value="' . esc_attr($value) . '"' . $selected . '>' . esc_html($label) . '</option>';
        }
        
        $html .= '</select>';
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Render results container
     */
    public function render_results_container($set_id) {
        $filter_set = power_filter()->filter_sets->get($set_id);
        
        if (!$filter_set) {
            return '';
        }
        
        $html = '<div class="pf-results-container" data-set-id="' . esc_attr($set_id) . '">';
        
        // Result count
        $html .= '<div class="pf-result-count"></div>';
        
        // Results grid
        $html .= '<div class="pf-results">';
        
        // Get initial results
        $args = [
            'post_type' => $filter_set['post_type'],
            'post_status' => 'publish',
            'posts_per_page' => get_option('posts_per_page', 10),
            'paged' => max(1, get_query_var('paged')),
        ];
        
        $query = new WP_Query($args);
        
        if ($query->have_posts()) {
            $html .= '<div class="pf-results-grid">';
            
            while ($query->have_posts()) {
                $query->the_post();
                $html .= $this->render_result_item(get_the_ID(), $filter_set['post_type']);
            }
            
            $html .= '</div>';
            
            // Pagination
            $html .= $this->render_pagination($query);
        } else {
            $html .= '<div class="pf-no-results">' . __('No results found', 'power-filter') . '</div>';
        }
        
        wp_reset_postdata();
        
        $html .= '</div>';
        
        // Loading overlay
        $html .= '<div class="pf-loading-overlay" style="display: none;">';
        $html .= '<div class="pf-spinner"></div>';
        $html .= '</div>';
        
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Render single result item
     */
    private function render_result_item($post_id, $post_type) {
        $html = '<article class="pf-result-item">';
        
        // Thumbnail
        if (has_post_thumbnail($post_id)) {
            $html .= '<div class="pf-item-thumbnail">';
            $html .= '<a href="' . get_permalink($post_id) . '">';
            $html .= get_the_post_thumbnail($post_id, 'medium');
            $html .= '</a>';
            $html .= '</div>';
        }
        
        $html .= '<div class="pf-item-content">';
        
        // Title
        $html .= '<h3 class="pf-item-title">';
        $html .= '<a href="' . get_permalink($post_id) . '">' . get_the_title($post_id) . '</a>';
        $html .= '</h3>';
        
        // Excerpt
        $html .= '<div class="pf-item-excerpt">';
        $html .= get_the_excerpt($post_id);
        $html .= '</div>';
        
        // WooCommerce specific
        if (class_exists('WooCommerce') && $post_type === 'product') {
            $product = wc_get_product($post_id);
            
            // Price
            $html .= '<div class="pf-item-price">';
            $html .= $product->get_price_html();
            $html .= '</div>';
            
            // Rating
            $rating = $product->get_average_rating();
            if ($rating > 0) {
                $html .= '<div class="pf-item-rating">';
                $html .= wc_get_rating_html($rating);
                $html .= '</div>';
            }
            
            // Add to cart
            $html .= '<div class="pf-item-actions">';
            $html .= do_shortcode('[add_to_cart id="' . $post_id . '" show_price="false" style="none"]');
            $html .= '</div>';
        }
        
        $html .= '</div>';
        $html .= '</article>';
        
        return $html;
    }
    
    /**
     * Render pagination
     */
    private function render_pagination($query) {
        if ($query->max_num_pages <= 1) {
            return '';
        }
        
        $current = max(1, get_query_var('paged'));
        
        $html = '<div class="pf-pagination" data-current="' . $current . '" data-max="' . $query->max_num_pages . '">';
        
        // Previous
        if ($current > 1) {
            $html .= '<button class="pf-pagination-prev" data-page="' . ($current - 1) . '">';
            $html .= '<span class="dashicons dashicons-arrow-left-alt2"></span>';
            $html .= '</button>';
        }
        
        // Page numbers
        $start = max(1, $current - 2);
        $end = min($query->max_num_pages, $current + 2);
        
        if ($start > 1) {
            $html .= '<button class="pf-pagination-num" data-page="1">1</button>';
            if ($start > 2) {
                $html .= '<span class="pf-pagination-dots">...</span>';
            }
        }
        
        for ($i = $start; $i <= $end; $i++) {
            $active = ($i === $current) ? ' pf-pagination-active' : '';
            $html .= '<button class="pf-pagination-num' . $active . '" data-page="' . $i . '">' . $i . '</button>';
        }
        
        if ($end < $query->max_num_pages) {
            if ($end < $query->max_num_pages - 1) {
                $html .= '<span class="pf-pagination-dots">...</span>';
            }
            $html .= '<button class="pf-pagination-num" data-page="' . $query->max_num_pages . '">' . $query->max_num_pages . '</button>';
        }
        
        // Next
        if ($current < $query->max_num_pages) {
            $html .= '<button class="pf-pagination-next" data-page="' . ($current + 1) . '">';
            $html .= '<span class="dashicons dashicons-arrow-right-alt2"></span>';
            $html .= '</button>';
        }
        
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Render mobile popup
     */
    public function render_mobile_popup() {
        if (!is_admin()) {
            echo '<div class="pf-mobile-popup" id="pf-mobile-popup" style="display: none;">';
            echo '<div class="pf-mobile-popup-overlay"></div>';
            echo '<div class="pf-mobile-popup-content">';
            echo '<div class="pf-mobile-popup-header">';
            echo '<h3>' . __('Filters', 'power-filter') . '</h3>';
            echo '<button type="button" class="pf-mobile-close">&times;</button>';
            echo '</div>';
            echo '<div class="pf-mobile-popup-body">';
            echo '</div>';
            echo '<div class="pf-mobile-popup-footer">';
            echo '<button type="button" class="pf-mobile-apply">' . __('Apply Filters', 'power-filter') . '</button>';
            echo '</div>';
            echo '</div>';
            echo '</div>';
        }
    }
    
    /**
     * Render horizontal toolbar
     */
    public function render_horizontal_toolbar($set_id) {
        $filter_set = power_filter()->filter_sets->get($set_id);
        
        if (!$filter_set) {
            return '';
        }
        
        $html = '<div class="pf-horizontal-toolbar" data-set-id="' . esc_attr($set_id) . '">';
        
        // Search
        if ($filter_set['settings']['show_search']) {
            $html .= $this->render_search_box($set_id);
        }
        
        // Filters as dropdowns
        foreach ($filter_set['filters'] as $filter_data) {
            $filter = new PF_Filter_Item($filter_data);
            $filter->view_type = 'select'; // Force dropdown for horizontal layout
            $html .= $filter->render();
        }
        
        // Sorting
        if ($filter_set['settings']['show_sorting']) {
            $html .= $this->render_sorting($set_id);
        }
        
        // Clear button
        if (power_filter()->query_processor->has_active_filters()) {
            $html .= '<button type="button" class="pf-clear-button">' . __('Clear', 'power-filter') . '</button>';
        }
        
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Get filter set data for JS
     */
    public function get_filter_set_js_data($set_id) {
        $filter_set = power_filter()->filter_sets->get($set_id);
        
        if (!$filter_set) {
            return [];
        }
        
        return [
            'id' => $set_id,
            'postType' => $filter_set['post_type'],
            'settings' => $filter_set['settings'],
            'displaySettings' => $filter_set['display_settings'],
            'ajaxEnabled' => $filter_set['settings']['ajax_enabled'],
            'submissionMode' => $filter_set['settings']['submission_mode'],
        ];
    }
}
