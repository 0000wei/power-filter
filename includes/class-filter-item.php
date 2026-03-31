<?php
/**
 * Filter Item Class
 * 
 * Represents a single filter with its configuration
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PF_Filter_Item {
    
    /**
     * Filter ID
     */
    public $id;
    
    /**
     * Filter type
     */
    public $type;
    
    /**
     * Filter source (taxonomy name, meta key, etc.)
     */
    public $source;
    
    /**
     * Filter label
     */
    public $label;
    
    /**
     * View type
     */
    public $view_type;
    
    /**
     * Filter options
     */
    public $options = [];
    
    /**
     * Is hierarchical
     */
    public $hierarchical = false;
    
    /**
     * Order by
     */
    public $order_by = 'name';
    
    /**
     * Order
     */
    public $order = 'ASC';
    
    /**
     * Show count
     */
    public $show_count = false;
    
    /**
     * Hide empty
     */
    public $hide_empty = true;
    
    /**
     * Include terms
     */
    public $include = [];
    
    /**
     * Exclude terms
     */
    public $exclude = [];
    
    /**
     * Min value (for ranges)
     */
    public $min_value;
    
    /**
     * Max value (for ranges)
     */
    public $max_value;
    
    /**
     * Step (for ranges)
     */
    public $step = 1;
    
    /**
     * Prefix
     */
    public $prefix = '';
    
    /**
     * Suffix
     */
    public $suffix = '';
    
    /**
     * Custom CSS class
     */
    public $css_class = '';
    
    /**
     * Is collapsed by default
     */
    public $collapsed = false;
    
    /**
     * Constructor
     */
    public function __construct($args = []) {
        $defaults = [
            'id' => uniqid('pf_'),
            'type' => 'taxonomy',
            'source' => '',
            'label' => '',
            'view_type' => 'checkbox',
            'options' => [],
            'hierarchical' => false,
            'order_by' => 'name',
            'order' => 'ASC',
            'show_count' => false,
            'hide_empty' => true,
            'include' => [],
            'exclude' => [],
            'min_value' => null,
            'max_value' => null,
            'step' => 1,
            'prefix' => '',
            'suffix' => '',
            'css_class' => '',
            'collapsed' => false,
        ];
        
        $args = wp_parse_args($args, $defaults);
        
        foreach ($args as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }
    
    /**
     * Get filter values from current request
     */
    public function get_active_values() {
        $param_name = $this->get_param_name();
        $values = isset($_GET[$param_name]) ? $_GET[$param_name] : '';
        
        if (empty($values)) {
            return [];
        }
        
        if (is_array($values)) {
            return array_map('sanitize_text_field', $values);
        }
        
        return [sanitize_text_field($values)];
    }
    
    /**
     * Get parameter name for URL
     */
    public function get_param_name() {
        if ($this->type === 'taxonomy') {
            return $this->source;
        } elseif ($this->type === 'meta') {
            return 'meta_' . sanitize_key($this->source);
        } elseif ($this->type === 'date') {
            return 'date_' . $this->source;
        } elseif ($this->type === 'author') {
            return 'author';
        } elseif ($this->type === 'search') {
            return 's';
        } elseif ($this->type === 'sort') {
            return 'orderby';
        }
        
        return sanitize_key($this->id);
    }
    
    /**
     * Get available options for this filter
     */
    public function get_options() {
        if (!empty($this->options)) {
            return $this->options;
        }
        
        switch ($this->type) {
            case 'taxonomy':
                return $this->get_taxonomy_options();
            case 'meta':
                return $this->get_meta_options();
            case 'author':
                return $this->get_author_options();
            case 'date':
                return $this->get_date_options();
            default:
                return [];
        }
    }
    
    /**
     * Get taxonomy terms as options
     */
    private function get_taxonomy_options() {
        $args = [
            'taxonomy' => $this->source,
            'orderby' => $this->order_by,
            'order' => $this->order,
            'hide_empty' => $this->hide_empty,
        ];
        
        if (!empty($this->include)) {
            $args['include'] = $this->include;
        }
        
        if (!empty($this->exclude)) {
            $args['exclude'] = $this->exclude;
        }
        
        $terms = get_terms($args);
        
        if (is_wp_error($terms) || empty($terms)) {
            return [];
        }
        
        $options = [];
        foreach ($terms as $term) {
            $options[] = [
                'value' => $term->slug,
                'label' => $term->name,
                'count' => $term->count,
                'color' => get_term_meta($term->term_id, 'color', true),
                'image' => get_term_meta($term->term_id, 'image', true),
                'parent' => $term->parent,
            ];
        }
        
        return $options;
    }
    
    /**
     * Get meta values as options
     */
    private function get_meta_options() {
        // This will be populated dynamically based on the query
        return [];
    }
    
    /**
     * Get authors as options
     */
    private function get_author_options() {
        $args = [
            'orderby' => $this->order_by,
            'order' => $this->order,
        ];
        
        $authors = get_users($args);
        $options = [];
        
        foreach ($authors as $author) {
            $options[] = [
                'value' => $author->ID,
                'label' => $author->display_name,
                'count' => count_user_posts($author->ID),
            ];
        }
        
        return $options;
    }
    
    /**
     * Get date options
     */
    private function get_date_options() {
        // For date, we return predefined ranges
        return [
            ['value' => 'today', 'label' => __('Today', 'power-filter')],
            ['value' => 'week', 'label' => __('This Week', 'power-filter')],
            ['value' => 'month', 'label' => __('This Month', 'power-filter')],
            ['value' => 'quarter', 'label' => __('This Quarter', 'power-filter')],
            ['value' => 'year', 'label' => __('This Year', 'power-filter')],
            ['value' => 'custom', 'label' => __('Custom Range', 'power-filter')],
        ];
    }
    
    /**
     * Check if filter has hierarchical data
     */
    public function is_hierarchical() {
        if ($this->type === 'taxonomy') {
            $taxonomy = get_taxonomy($this->source);
            return $taxonomy && $taxonomy->hierarchical;
        }
        
        return false;
    }
    
    /**
     * Get query arguments for this filter
     */
    public function get_query_args($values = null) {
        if ($values === null) {
            $values = $this->get_active_values();
        }
        
        if (empty($values)) {
            return [];
        }
        
        $args = [];
        
        switch ($this->type) {
            case 'taxonomy':
                $args['tax_query'] = [
                    [
                        'taxonomy' => $this->source,
                        'field' => 'slug',
                        'terms' => $values,
                        'operator' => 'IN',
                    ],
                ];
                break;
                
            case 'meta':
                if ($this->view_type === 'range_slider' || $this->view_type === 'range_input') {
                    $args['meta_query'] = [
                        [
                            'key' => $this->source,
                            'value' => [$values[0], $values[1]],
                            'type' => 'NUMERIC',
                            'compare' => 'BETWEEN',
                        ],
                    ];
                } else {
                    $args['meta_query'] = [
                        [
                            'key' => $this->source,
                            'value' => $values,
                            'compare' => 'IN',
                        ],
                    ];
                }
                break;
                
            case 'author':
                $args['author__in'] = $values;
                break;
                
            case 'date':
                $args = $this->get_date_query_args($values[0]);
                break;
                
            case 'search':
                $args['s'] = $values[0];
                break;
        }
        
        return $args;
    }
    
    /**
     * Get date query arguments
     */
    private function get_date_query_args($range) {
        $now = current_time('timestamp');
        
        switch ($range) {
            case 'today':
                return [
                    'date_query' => [
                        'year' => date('Y', $now),
                        'month' => date('m', $now),
                        'day' => date('d', $now),
                    ],
                ];
                
            case 'week':
                return [
                    'date_query' => [
                        'year' => date('Y', $now),
                        'week' => date('W', $now),
                    ],
                ];
                
            case 'month':
                return [
                    'date_query' => [
                        'year' => date('Y', $now),
                        'month' => date('m', $now),
                    ],
                ];
                
            case 'quarter':
                $quarter = ceil(date('m', $now) / 3);
                return [
                    'date_query' => [
                        'year' => date('Y', $now),
                        'quarter' => $quarter,
                    ],
                ];
                
            case 'year':
                return [
                    'date_query' => [
                        'year' => date('Y', $now),
                    ],
                ];
                
            default:
                return [];
        }
    }
    
    /**
     * Render filter HTML
     */
    public function render() {
        $view_types = [
            'checkbox' => 'render_checkboxes',
            'radio' => 'render_radios',
            'select' => 'render_select',
            'multi_select' => 'render_multi_select',
            'label' => 'render_labels',
            'color' => 'render_colors',
            'image' => 'render_images',
            'range_slider' => 'render_range_slider',
            'range_input' => 'render_range_input',
            'date_range' => 'render_date_range',
            'rating' => 'render_rating',
        ];
        
        $method = isset($view_types[$this->view_type]) ? $view_types[$this->view_type] : 'render_checkboxes';
        
        return $this->$method();
    }
    
    /**
     * Render checkboxes
     */
    private function render_checkboxes() {
        $options = $this->get_options();
        $active = $this->get_active_values();
        
        $html = '<div class="pf-filter pf-filter-checkboxes" data-filter-id="' . esc_attr($this->id) . '">';
        
        if ($this->label) {
            $html .= '<div class="pf-filter-header">';
            $html .= '<span class="pf-filter-label">' . esc_html($this->label) . '</span>';
            $html .= '</div>';
        }
        
        $html .= '<div class="pf-filter-content">';
        
        if ($this->is_hierarchical()) {
            $html .= $this->render_hierarchical_checkboxes($options, $active, 0);
        } else {
            foreach ($options as $option) {
                $checked = in_array($option['value'], $active, true) ? ' checked' : '';
                $count_html = $this->show_count ? ' <span class="pf-count">(' . absint($option['count']) . ')</span>' : '';
                
                $html .= '<label class="pf-checkbox-label">';
                $html .= '<input type="checkbox" name="' . esc_attr($this->get_param_name()) . '[]" value="' . esc_attr($option['value']) . '"' . $checked . '>';
                $html .= '<span class="pf-checkbox-text">' . esc_html($option['label']) . $count_html . '</span>';
                $html .= '</label>';
            }
        }
        
        $html .= '</div></div>';
        
        return $html;
    }
    
    /**
     * Render hierarchical checkboxes
     */
    private function render_hierarchical_checkboxes($options, $active, $parent = 0, $level = 0) {
        $html = '';
        
        foreach ($options as $option) {
            if ($option['parent'] != $parent) {
                continue;
            }
            
            $checked = in_array($option['value'], $active) ? ' checked' : '';
            $count_html = $this->show_count ? ' <span class="pf-count">(' . intval($option['count']) . ')</span>' : '';
            $indent = str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $level);
            
            $html .= '<label class="pf-checkbox-label" style="margin-left: ' . ($level * 15) . 'px;">';
            $html .= '<input type="checkbox" name="' . esc_attr($this->get_param_name()) . '[]" value="' . esc_attr($option['value']) . '"' . $checked . '>';
            $html .= '<span class="pf-checkbox-text">' . $indent . esc_html($option['label']) . $count_html . '</span>';
            $html .= '</label>';
            
            // Check for children
            $has_children = false;
            foreach ($options as $child_check) {
                if ($child_check['parent'] == $option['value']) {
                    $has_children = true;
                    break;
                }
            }
            
            if ($has_children) {
                $html .= $this->render_hierarchical_checkboxes($options, $active, $option['value'], $level + 1);
            }
        }
        
        return $html;
    }
    
    /**
     * Render radio buttons
     */
    private function render_radios() {
        $options = $this->get_options();
        $active = $this->get_active_values();
        
        $html = '<div class="pf-filter pf-filter-radios" data-filter-id="' . esc_attr($this->id) . '">';
        
        if ($this->label) {
            $html .= '<div class="pf-filter-header">';
            $html .= '<span class="pf-filter-label">' . esc_html($this->label) . '</span>';
            $html .= '</div>';
        }
        
        $html .= '<div class="pf-filter-content">';
        
        foreach ($options as $option) {
            $checked = in_array($option['value'], $active) ? ' checked' : '';
            $count_html = $this->show_count ? ' <span class="pf-count">(' . intval($option['count']) . ')</span>' : '';
            
            $html .= '<label class="pf-radio-label">';
            $html .= '<input type="radio" name="' . esc_attr($this->get_param_name()) . '" value="' . esc_attr($option['value']) . '"' . $checked . '>';
            $html .= '<span class="pf-radio-text">' . esc_html($option['label']) . $count_html . '</span>';
            $html .= '</label>';
        }
        
        $html .= '</div></div>';
        
        return $html;
    }
    
    /**
     * Render select dropdown
     */
    private function render_select() {
        $options = $this->get_options();
        $active = $this->get_active_values();
        
        $html = '<div class="pf-filter pf-filter-select" data-filter-id="' . esc_attr($this->id) . '">';
        
        if ($this->label) {
            $html .= '<div class="pf-filter-header">';
            $html .= '<span class="pf-filter-label">' . esc_html($this->label) . '</span>';
            $html .= '</div>';
        }
        
        $html .= '<div class="pf-filter-content">';
        $html .= '<select name="' . esc_attr($this->get_param_name()) . '">';
        $html .= '<option value="">' . __('All', 'power-filter') . '</option>';
        
        foreach ($options as $option) {
            $selected = in_array($option['value'], $active) ? ' selected' : '';
            $count_text = $this->show_count ? ' (' . intval($option['count']) . ')' : '';
            $html .= '<option value="' . esc_attr($option['value']) . '"' . $selected . '>' . esc_html($option['label']) . $count_text . '</option>';
        }
        
        $html .= '</select>';
        $html .= '</div></div>';
        
        return $html;
    }
    
    /**
     * Render multi-select
     */
    private function render_multi_select() {
        $options = $this->get_options();
        $active = $this->get_active_values();
        
        $html = '<div class="pf-filter pf-filter-multi-select" data-filter-id="' . esc_attr($this->id) . '">';
        
        if ($this->label) {
            $html .= '<div class="pf-filter-header">';
            $html .= '<span class="pf-filter-label">' . esc_html($this->label) . '</span>';
            $html .= '</div>';
        }
        
        $html .= '<div class="pf-filter-content">';
        $html .= '<select name="' . esc_attr($this->get_param_name()) . '[]" multiple>';
        
        foreach ($options as $option) {
            $selected = in_array($option['value'], $active) ? ' selected' : '';
            $count_text = $this->show_count ? ' (' . intval($option['count']) . ')' : '';
            $html .= '<option value="' . esc_attr($option['value']) . '"' . $selected . '>' . esc_html($option['label']) . $count_text . '</option>';
        }
        
        $html .= '</select>';
        $html .= '</div></div>';
        
        return $html;
    }
    
    /**
     * Render labels/tags
     */
    private function render_labels() {
        $options = $this->get_options();
        $active = $this->get_active_values();
        
        $html = '<div class="pf-filter pf-filter-labels" data-filter-id="' . esc_attr($this->id) . '">';
        
        if ($this->label) {
            $html .= '<div class="pf-filter-header">';
            $html .= '<span class="pf-filter-label">' . esc_html($this->label) . '</span>';
            $html .= '</div>';
        }
        
        $html .= '<div class="pf-filter-content pf-labels-wrap">';
        
        foreach ($options as $option) {
            $is_active = in_array($option['value'], $active);
            $active_class = $is_active ? ' pf-label-active' : '';
            $count_html = $this->show_count ? ' <span class="pf-count">(' . intval($option['count']) . ')</span>' : '';
            
            $html .= '<button type="button" class="pf-label-btn' . $active_class . '" data-value="' . esc_attr($option['value']) . '" data-filter="' . esc_attr($this->get_param_name()) . '">';
            $html .= esc_html($option['label']) . $count_html;
            $html .= '</button>';
        }
        
        $html .= '</div></div>';
        
        return $html;
    }
    
    /**
     * Render color swatches
     */
    private function render_colors() {
        $options = $this->get_options();
        $active = $this->get_active_values();
        
        $html = '<div class="pf-filter pf-filter-colors" data-filter-id="' . esc_attr($this->id) . '">';
        
        if ($this->label) {
            $html .= '<div class="pf-filter-header">';
            $html .= '<span class="pf-filter-label">' . esc_html($this->label) . '</span>';
            $html .= '</div>';
        }
        
        $html .= '<div class="pf-filter-content pf-colors-wrap">';
        
        foreach ($options as $option) {
            $is_active = in_array($option['value'], $active);
            $active_class = $is_active ? ' pf-color-active' : '';
            $color = !empty($option['color']) ? $option['color'] : '#ccc';
            
            $html .= '<button type="button" class="pf-color-btn' . $active_class . '" ';
            $html .= 'style="background-color: ' . esc_attr($color) . '" ';
            $html .= 'data-value="' . esc_attr($option['value']) . '" ';
            $html .= 'data-filter="' . esc_attr($this->get_param_name()) . '" ';
            $html .= 'title="' . esc_attr($option['label']) . '">';
            $html .= '</button>';
        }
        
        $html .= '</div></div>';
        
        return $html;
    }
    
    /**
     * Render image swatches
     */
    private function render_images() {
        $options = $this->get_options();
        $active = $this->get_active_values();
        
        $html = '<div class="pf-filter pf-filter-images" data-filter-id="' . esc_attr($this->id) . '">';
        
        if ($this->label) {
            $html .= '<div class="pf-filter-header">';
            $html .= '<span class="pf-filter-label">' . esc_html($this->label) . '</span>';
            $html .= '</div>';
        }
        
        $html .= '<div class="pf-filter-content pf-images-wrap">';
        
        foreach ($options as $option) {
            $is_active = in_array($option['value'], $active);
            $active_class = $is_active ? ' pf-image-active' : '';
            $image = !empty($option['image']) ? $option['image'] : '';
            
            $html .= '<button type="button" class="pf-image-btn' . $active_class . '" ';
            $html .= 'data-value="' . esc_attr($option['value']) . '" ';
            $html .= 'data-filter="' . esc_attr($this->get_param_name()) . '" ';
            $html .= 'title="' . esc_attr($option['label']) . '">';
            
            if ($image) {
                $html .= '<img src="' . esc_url($image) . '" alt="' . esc_attr($option['label']) . '">';
            }
            
            $html .= '</button>';
        }
        
        $html .= '</div></div>';
        
        return $html;
    }
    
    /**
     * Render range slider
     */
    private function render_range_slider() {
        $active = $this->get_active_values();
        $min = isset($active[0]) ? $active[0] : $this->min_value;
        $max = isset($active[1]) ? $active[1] : $this->max_value;
        
        $html = '<div class="pf-filter pf-filter-range-slider" data-filter-id="' . esc_attr($this->id) . '">';
        
        if ($this->label) {
            $html .= '<div class="pf-filter-header">';
            $html .= '<span class="pf-filter-label">' . esc_html($this->label) . '</span>';
            $html .= '</div>';
        }
        
        $html .= '<div class="pf-filter-content">';
        $html .= '<div class="pf-range-values">';
        $html .= '<span class="pf-range-min">' . $this->prefix . number_format_i18n($min) . $this->suffix . '</span>';
        $html .= '<span class="pf-range-max">' . $this->prefix . number_format_i18n($max) . $this->suffix . '</span>';
        $html .= '</div>';
        
        $html .= '<div class="pf-range-slider" ';
        $html .= 'data-min="' . esc_attr($this->min_value) . '" ';
        $html .= 'data-max="' . esc_attr($this->max_value) . '" ';
        $html .= 'data-step="' . esc_attr($this->step) . '" ';
        $html .= 'data-current-min="' . esc_attr($min) . '" ';
        $html .= 'data-current-max="' . esc_attr($max) . '" ';
        $html .= 'data-filter="' . esc_attr($this->get_param_name()) . '">';
        $html .= '</div>';
        
        $html .= '<input type="hidden" name="' . esc_attr($this->get_param_name()) . '[min]" value="' . esc_attr($min) . '" class="pf-range-min-input">';
        $html .= '<input type="hidden" name="' . esc_attr($this->get_param_name()) . '[max]" value="' . esc_attr($max) . '" class="pf-range-max-input">';
        
        $html .= '</div></div>';
        
        return $html;
    }
    
    /**
     * Render range input
     */
    private function render_range_input() {
        $active = $this->get_active_values();
        $min = isset($active[0]) ? $active[0] : $this->min_value;
        $max = isset($active[1]) ? $active[1] : $this->max_value;
        
        $html = '<div class="pf-filter pf-filter-range-input" data-filter-id="' . esc_attr($this->id) . '">';
        
        if ($this->label) {
            $html .= '<div class="pf-filter-header">';
            $html .= '<span class="pf-filter-label">' . esc_html($this->label) . '</span>';
            $html .= '</div>';
        }
        
        $html .= '<div class="pf-filter-content">';
        $html .= '<div class="pf-range-inputs">';
        $html .= '<input type="number" name="' . esc_attr($this->get_param_name()) . '[min]" value="' . esc_attr($min) . '" min="' . esc_attr($this->min_value) . '" max="' . esc_attr($this->max_value) . '" step="' . esc_attr($this->step) . '" placeholder="' . esc_attr__('Min', 'power-filter') . '">';
        $html .= '<span class="pf-range-separator">—</span>';
        $html .= '<input type="number" name="' . esc_attr($this->get_param_name()) . '[max]" value="' . esc_attr($max) . '" min="' . esc_attr($this->min_value) . '" max="' . esc_attr($this->max_value) . '" step="' . esc_attr($this->step) . '" placeholder="' . esc_attr__('Max', 'power-filter') . '">';
        $html .= '</div>';
        $html .= '</div></div>';
        
        return $html;
    }
    
    /**
     * Render date range
     */
    private function render_date_range() {
        $html = '<div class="pf-filter pf-filter-date-range" data-filter-id="' . esc_attr($this->id) . '">';
        
        if ($this->label) {
            $html .= '<div class="pf-filter-header">';
            $html .= '<span class="pf-filter-label">' . esc_html($this->label) . '</span>';
            $html .= '</div>';
        }
        
        $html .= '<div class="pf-filter-content">';
        $html .= '<div class="pf-date-inputs">';
        $html .= '<input type="date" name="' . esc_attr($this->get_param_name()) . '[from]" class="pf-date-from" placeholder="' . esc_attr__('From', 'power-filter') . '">';
        $html .= '<span class="pf-date-separator">—</span>';
        $html .= '<input type="date" name="' . esc_attr($this->get_param_name()) . '[to]" class="pf-date-to" placeholder="' . esc_attr__('To', 'power-filter') . '">';
        $html .= '</div>';
        $html .= '</div></div>';
        
        return $html;
    }
    
    /**
     * Render rating stars
     */
    private function render_rating() {
        $active = $this->get_active_values();
        $current = isset($active[0]) ? intval($active[0]) : 0;
        
        $html = '<div class="pf-filter pf-filter-rating" data-filter-id="' . esc_attr($this->id) . '">';
        
        if ($this->label) {
            $html .= '<div class="pf-filter-header">';
            $html .= '<span class="pf-filter-label">' . esc_html($this->label) . '</span>';
            $html .= '</div>';
        }
        
        $html .= '<div class="pf-filter-content pf-rating-wrap">';
        
        for ($i = 5; $i >= 1; $i--) {
            $active_class = ($current === $i) ? ' pf-rating-active' : '';
            $html .= '<button type="button" class="pf-rating-btn' . $active_class . '" data-value="' . $i . '" data-filter="' . esc_attr($this->get_param_name()) . '">';
            $html .= '<span class="pf-stars">';
            for ($s = 1; $s <= 5; $s++) {
                $html .= $s <= $i ? '★' : '☆';
            }
            $html .= '</span>';
            $html .= '<span class="pf-rating-label">' . sprintf(_n('%d star & up', '%d stars & up', $i, 'power-filter'), $i) . '</span>';
            $html .= '</button>';
        }
        
        $html .= '</div></div>';
        
        return $html;
    }
}
