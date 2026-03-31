<?php
/**
 * AJAX Handler Class
 * 
 * Handles AJAX requests for filtering
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PF_Ajax_Handler {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('wp_ajax_pf_filter', [$this, 'handle_filter_request']);
        add_action('wp_ajax_nopriv_pf_filter', [$this, 'handle_filter_request']);
        add_action('wp_ajax_pf_get_filter_options', [$this, 'get_filter_options']);
        add_action('wp_ajax_nopriv_pf_get_filter_options', [$this, 'get_filter_options']);
        add_action('wp_ajax_pf_load_more', [$this, 'handle_load_more']);
        add_action('wp_ajax_nopriv_pf_load_more', [$this, 'handle_load_more']);
    }
    
    /**
     * Handle filter request
     */
    public function handle_filter_request() {
        // Verify nonce first
        if (!check_ajax_referer('power_filter_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => __('Security verification failed', 'power-filter')], 403);
        }
        
        // Sanitize and validate inputs
        $set_id = isset($_POST['set_id']) ? absint($_POST['set_id']) : 0;
        $page = isset($_POST['page']) ? max(1, absint($_POST['page'])) : 1;
        $filters = isset($_POST['filters']) && is_array($_POST['filters']) ? $_POST['filters'] : [];
        $orderby = isset($_POST['orderby']) ? sanitize_key($_POST['orderby']) : '';
        $order = isset($_POST['order']) ? sanitize_key($_POST['order']) : 'DESC';
        
        // Validate order direction
        if (!in_array($order, ['ASC', 'DESC'], true)) {
            $order = 'DESC';
        }
        
        if (!$set_id) {
            wp_send_json_error(['message' => __('Invalid filter set', 'power-filter')]);
        }
        
        $filter_set = power_filter()->filter_sets->get($set_id);
        
        if (!$filter_set) {
            wp_send_json_error(['message' => __('Filter set not found', 'power-filter')]);
        }
        
        // Build query args
        $args = [
            'post_type' => $filter_set['post_type'],
            'post_status' => 'publish',
            'posts_per_page' => get_option('posts_per_page', 10),
            'paged' => $page,
        ];
        
        // Apply filters
        $tax_query = [];
        $meta_query = [];
        $date_query = [];
        
        foreach ($filters as $key => $value) {
            if (empty($value)) {
                continue;
            }
            
            // Check if it's a taxonomy filter
            if (strpos($key, 'meta_') !== 0 && strpos($key, 'date_') !== 0 && $key !== 's' && $key !== 'author') {
                if (!is_array($value)) {
                    $value = [$value];
                }
                
                $tax_query[] = [
                    'taxonomy' => $key,
                    'field' => 'slug',
                    'terms' => array_map('sanitize_text_field', $value),
                    'operator' => 'IN',
                ];
            }
            
            // Check if it's a meta filter
            if (strpos($key, 'meta_') === 0) {
                $meta_key = str_replace('meta_', '', $key);
                
                if (is_array($value) && isset($value['min']) && isset($value['max'])) {
                    // Range filter
                    $meta_query[] = [
                        'key' => $meta_key,
                        'value' => [floatval($value['min']), floatval($value['max'])],
                        'type' => 'NUMERIC',
                        'compare' => 'BETWEEN',
                    ];
                } else {
                    // Regular meta filter
                    if (!is_array($value)) {
                        $value = [$value];
                    }
                    
                    $meta_query[] = [
                        'key' => $meta_key,
                        'value' => array_map('sanitize_text_field', $value),
                        'compare' => 'IN',
                    ];
                }
            }
            
            // Author filter
            if ($key === 'author') {
                if (!is_array($value)) {
                    $value = [$value];
                }
                $args['author__in'] = array_map('intval', $value);
            }
            
            // Search filter
            if ($key === 's') {
                $args['s'] = sanitize_text_field($value);
            }
        }
        
        // Add tax query
        if (!empty($tax_query)) {
            $tax_query['relation'] = 'AND';
            $args['tax_query'] = $tax_query;
        }
        
        // Add meta query
        if (!empty($meta_query)) {
            $meta_query['relation'] = 'AND';
            $args['meta_query'] = $meta_query;
        }
        
        // Add date query
        if (!empty($date_query)) {
            $args['date_query'] = $date_query;
        }
        
        // Apply sorting
        if (!empty($orderby)) {
            $this->apply_sorting($args, $orderby, $order);
        }
        
        // Run query
        $query = new WP_Query($args);
        
        // Render results
        $html = $this->render_results($query, $filter_set);
        
        // Get pagination
        $pagination = $this->get_pagination($query, $page);
        
        // Get result count
        $result_count = sprintf(
            __('Showing %d-%d of %d results', 'power-filter'),
            ($page - 1) * $args['posts_per_page'] + 1,
            min($page * $args['posts_per_page'], $query->found_posts),
            $query->found_posts
        );
        
        wp_send_json_success([
            'html' => $html,
            'pagination' => $pagination,
            'result_count' => $result_count,
            'found_posts' => $query->found_posts,
            'max_num_pages' => $query->max_num_pages,
        ]);
    }
    
    /**
     * Get filter options (for dynamic filtering)
     */
    public function get_filter_options() {
        check_ajax_referer('power_filter_nonce', 'nonce');
        
        $set_id = isset($_POST['set_id']) ? intval($_POST['set_id']) : 0;
        $filter_id = isset($_POST['filter_id']) ? sanitize_text_field($_POST['filter_id']) : '';
        $active_filters = isset($_POST['active_filters']) ? $_POST['active_filters'] : [];
        
        if (!$set_id || !$filter_id) {
            wp_send_json_error(['message' => __('Invalid parameters', 'power-filter')]);
        }
        
        $filter_set = power_filter()->filter_sets->get($set_id);
        
        if (!$filter_set) {
            wp_send_json_error(['message' => __('Filter set not found', 'power-filter')]);
        }
        
        // Find the filter
        $filter_data = null;
        foreach ($filter_set['filters'] as $filter) {
            if ($filter['id'] === $filter_id) {
                $filter_data = $filter;
                break;
            }
        }
        
        if (!$filter_data) {
            wp_send_json_error(['message' => __('Filter not found', 'power-filter')]);
        }
        
        // Build base query with active filters (excluding current filter)
        $args = [
            'post_type' => $filter_set['post_type'],
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
        ];
        
        // Apply other active filters
        foreach ($active_filters as $key => $value) {
            if ($key === $filter_id || empty($value)) {
                continue;
            }
            
            // Apply filter logic here
            // (similar to handle_filter_request)
        }
        
        // Get options with counts
        $filter = new PF_Filter_Item($filter_data);
        $options = $filter->get_options();
        $counts = power_filter()->query_processor->get_filter_counts($filter, $set_id);
        
        $formatted_options = [];
        foreach ($options as $option) {
            $formatted_options[] = [
                'value' => $option['value'],
                'label' => $option['label'],
                'count' => isset($counts[$option['value']]) ? $counts[$option['value']] : 0,
            ];
        }
        
        wp_send_json_success([
            'options' => $formatted_options,
        ]);
    }
    
    /**
     * Handle load more
     */
    public function handle_load_more() {
        check_ajax_referer('power_filter_nonce', 'nonce');
        
        $set_id = isset($_POST['set_id']) ? intval($_POST['set_id']) : 0;
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        
        // Re-use filter request handler
        $_POST['filters'] = isset($_POST['filters']) ? $_POST['filters'] : [];
        $this->handle_filter_request();
    }
    
    /**
     * Apply sorting to args
     */
    private function apply_sorting(&$args, $orderby, $order) {
        // WooCommerce specific sorting
        if (class_exists('WooCommerce')) {
            switch ($orderby) {
                case 'price':
                    $args['meta_key'] = '_price';
                    $args['orderby'] = 'meta_value_num';
                    $args['order'] = $order;
                    break;
                    
                case 'popularity':
                    $args['meta_key'] = 'total_sales';
                    $args['orderby'] = 'meta_value_num';
                    $args['order'] = 'DESC';
                    break;
                    
                case 'rating':
                    $args['meta_key'] = '_wc_average_rating';
                    $args['orderby'] = 'meta_value_num';
                    $args['order'] = 'DESC';
                    break;
            }
        }
        
        // Default sorting
        $valid_orderby = ['date', 'title', 'name', 'author', 'modified', 'comment_count'];
        if (in_array($orderby, $valid_orderby)) {
            $args['orderby'] = $orderby;
            $args['order'] = $order;
        }
    }
    
    /**
     * Render results
     */
    private function render_results($query, $filter_set) {
        if (!$query->have_posts()) {
            return '<div class="pf-no-results">' . esc_html__('No results found', 'power-filter') . '</div>';
        }
        
        $post_type = $filter_set['post_type'];
        $template = $this->get_item_template($post_type);
        $html = '<div class="pf-results-grid">';
        
        while ($query->have_posts()) {
            $query->the_post();
            
            if ($template && file_exists($template)) {
                ob_start();
                include $template;
                $html .= ob_get_clean();
            } else {
                // Inline fallback template - no file creation
                $html .= $this->render_inline_item();
            }
        }
        
        $html .= '</div>';
        
        wp_reset_postdata();
        
        return $html;
    }
    
    /**
     * Render inline fallback item
     */
    private function render_inline_item() {
        ob_start();
        ?>
        <article class="pf-result-item">
            <div class="pf-item-thumbnail">
                <?php if (has_post_thumbnail()) : ?>
                    <a href="<?php the_permalink(); ?>">
                        <?php the_post_thumbnail('medium'); ?>
                    </a>
                <?php endif; ?>
            </div>
            <div class="pf-item-content">
                <h3 class="pf-item-title">
                    <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                </h3>
                <div class="pf-item-excerpt">
                    <?php the_excerpt(); ?>
                </div>
                <?php if (class_exists('WooCommerce') && get_post_type() === 'product') : 
                    $price = get_post_meta(get_the_ID(), '_price', true);
                    if ($price) : ?>
                    <div class="pf-item-price">
                        <?php echo wc_price($price); ?>
                    </div>
                <?php endif; endif; ?>
            </div>
        </article>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Get item template
     */
    private function get_item_template($post_type) {
        // Check theme overrides first
        $theme_templates = [
            'power-filter/item-' . $post_type . '.php',
            'power-filter/item.php',
        ];
        
        $theme_template = locate_template($theme_templates);
        if ($theme_template) {
            return $theme_template;
        }
        
        // Then plugin templates
        $templates = [
            POWER_FILTER_PATH . 'templates/item-' . $post_type . '.php',
            POWER_FILTER_PATH . 'templates/item.php',
        ];
        
        foreach ($templates as $template) {
            if (file_exists($template)) {
                return $template;
            }
        }
        
        // No template found - will use inline fallback
        return null;
    }
    
    /**
     * Get pagination HTML
     */
    private function get_pagination($query, $current_page) {
        if ($query->max_num_pages <= 1) {
            return '';
        }
        
        $max_pages = (int) $query->max_num_pages;
        $current_page = (int) $current_page;
        $html = '<div class="pf-pagination">';
        
        // Previous
        if ($current_page > 1) {
            $prev_page = (int) ($current_page - 1);
            $html .= '<button class="pf-pagination-prev" data-page="' . esc_attr($prev_page) . '">&larr; ' . esc_html__('Previous', 'power-filter') . '</button>';
        }
        
        // Numbers
        $start = max(1, $current_page - 2);
        $end = min($max_pages, $current_page + 2);
        
        for ($i = $start; $i <= $end; $i++) {
            $page_num = (int) $i;
            $active = ($page_num === $current_page) ? ' pf-pagination-active' : '';
            $html .= '<button class="pf-pagination-num' . esc_attr($active) . '" data-page="' . esc_attr($page_num) . '">' . esc_html($page_num) . '</button>';
        }
        
        // Next
        if ($current_page < $max_pages) {
            $next_page = (int) ($current_page + 1);
            $html .= '<button class="pf-pagination-next" data-page="' . esc_attr($next_page) . '">' . esc_html__('Next', 'power-filter') . ' &rarr;</button>';
        }
        
        $html .= '</div>';
        
        return $html;
    }
}
