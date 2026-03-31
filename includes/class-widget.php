<?php
/**
 * Widget Class
 * 
 * WordPress widget for filter sets
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PF_Widget extends WP_Widget {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct(
            'power_filter_widget',
            __('Power Filter', 'power-filter'),
            [
                'classname' => 'pf-widget',
                'description' => __('Display a filter set', 'power-filter'),
            ]
        );
    }
    
    /**
     * Widget output
     */
    public function widget($args, $instance) {
        $set_id = isset($instance['set_id']) ? intval($instance['set_id']) : 0;
        
        if (!$set_id) {
            return;
        }
        
        $filter_set = power_filter()->filter_sets->get($set_id);
        
        if (!$filter_set) {
            return;
        }
        
        echo $args['before_widget'];
        
        if (!empty($instance['title'])) {
            echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        }
        
        echo power_filter()->frontend->render_filter_set($set_id, [
            'layout' => isset($instance['layout']) ? $instance['layout'] : 'vertical',
            'show_search' => isset($instance['show_search']) ? $instance['show_search'] : false,
            'show_sorting' => isset($instance['show_sorting']) ? $instance['show_sorting'] : false,
            'show_chips' => isset($instance['show_chips']) ? $instance['show_chips'] : false,
        ]);
        
        echo $args['after_widget'];
    }
    
    /**
     * Widget form
     */
    public function form($instance) {
        $title = isset($instance['title']) ? $instance['title'] : '';
        $set_id = isset($instance['set_id']) ? intval($instance['set_id']) : 0;
        $layout = isset($instance['layout']) ? $instance['layout'] : 'vertical';
        $show_search = isset($instance['show_search']) ? (bool) $instance['show_search'] : false;
        $show_sorting = isset($instance['show_sorting']) ? (bool) $instance['show_sorting'] : false;
        $show_chips = isset($instance['show_chips']) ? (bool) $instance['show_chips'] : false;
        
        $filter_sets = power_filter()->filter_sets->get_all();
        ?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>">
                <?php _e('Title:', 'power-filter'); ?>
            </label>
            <input class="widefat" id="<?php echo $this->get_field_id('title'); ?>" 
                   name="<?php echo $this->get_field_name('title'); ?>" 
                   type="text" value="<?php echo esc_attr($title); ?>">
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('set_id'); ?>">
                <?php _e('Filter Set:', 'power-filter'); ?>
            </label>
            <select class="widefat" id="<?php echo $this->get_field_id('set_id'); ?>" 
                    name="<?php echo $this->get_field_name('set_id'); ?>">
                <option value=""><?php _e('Select a filter set', 'power-filter'); ?></option>
                <?php foreach ($filter_sets as $id => $set) : ?>
                    <option value="<?php echo esc_attr($id); ?>" <?php selected($set_id, $id); ?>>
                        <?php echo esc_html($set['title']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('layout'); ?>">
                <?php _e('Layout:', 'power-filter'); ?>
            </label>
            <select class="widefat" id="<?php echo $this->get_field_id('layout'); ?>" 
                    name="<?php echo $this->get_field_name('layout'); ?>">
                <option value="vertical" <?php selected($layout, 'vertical'); ?>>
                    <?php _e('Vertical', 'power-filter'); ?>
                </option>
                <option value="horizontal" <?php selected($layout, 'horizontal'); ?>>
                    <?php _e('Horizontal', 'power-filter'); ?>
                </option>
            </select>
        </p>
        
        <p>
            <input class="checkbox" type="checkbox" <?php checked($show_search); ?> 
                   id="<?php echo $this->get_field_id('show_search'); ?>" 
                   name="<?php echo $this->get_field_name('show_search'); ?>">
            <label for="<?php echo $this->get_field_id('show_search'); ?>">
                <?php _e('Show search box', 'power-filter'); ?>
            </label>
        </p>
        
        <p>
            <input class="checkbox" type="checkbox" <?php checked($show_sorting); ?> 
                   id="<?php echo $this->get_field_id('show_sorting'); ?>" 
                   name="<?php echo $this->get_field_name('show_sorting'); ?>">
            <label for="<?php echo $this->get_field_id('show_sorting'); ?>">
                <?php _e('Show sorting dropdown', 'power-filter'); ?>
            </label>
        </p>
        
        <p>
            <input class="checkbox" type="checkbox" <?php checked($show_chips); ?> 
                   id="<?php echo $this->get_field_id('show_chips'); ?>" 
                   name="<?php echo $this->get_field_name('show_chips'); ?>">
            <label for="<?php echo $this->get_field_id('show_chips'); ?>">
                <?php _e('Show active filter chips', 'power-filter'); ?>
            </label>
        </p>
        <?php
    }
    
    /**
     * Save widget
     */
    public function update($new_instance, $old_instance) {
        $instance = [];
        $instance['title'] = sanitize_text_field($new_instance['title']);
        $instance['set_id'] = intval($new_instance['set_id']);
        $instance['layout'] = sanitize_text_field($new_instance['layout']);
        $instance['show_search'] = isset($new_instance['show_search']);
        $instance['show_sorting'] = isset($new_instance['show_sorting']);
        $instance['show_chips'] = isset($new_instance['show_chips']);
        
        return $instance;
    }
}

/**
 * Sorting Widget
 */
class PF_Sorting_Widget extends WP_Widget {
    
    public function __construct() {
        parent::__construct(
            'power_filter_sorting_widget',
            __('Power Filter - Sorting', 'power-filter'),
            [
                'classname' => 'pf-sorting-widget',
                'description' => __('Display sorting options', 'power-filter'),
            ]
        );
    }
    
    public function widget($args, $instance) {
        $set_id = isset($instance['set_id']) ? intval($instance['set_id']) : 0;
        
        if (!$set_id) {
            return;
        }
        
        echo $args['before_widget'];
        
        if (!empty($instance['title'])) {
            echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        }
        
        echo power_filter()->frontend->render_sorting($set_id);
        
        echo $args['after_widget'];
    }
    
    public function form($instance) {
        $title = isset($instance['title']) ? $instance['title'] : '';
        $set_id = isset($instance['set_id']) ? intval($instance['set_id']) : 0;
        $filter_sets = power_filter()->filter_sets->get_all();
        ?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>">
                <?php _e('Title:', 'power-filter'); ?>
            </label>
            <input class="widefat" id="<?php echo $this->get_field_id('title'); ?>" 
                   name="<?php echo $this->get_field_name('title'); ?>" 
                   type="text" value="<?php echo esc_attr($title); ?>">
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('set_id'); ?>">
                <?php _e('Filter Set:', 'power-filter'); ?>
            </label>
            <select class="widefat" id="<?php echo $this->get_field_id('set_id'); ?>" 
                    name="<?php echo $this->get_field_name('set_id'); ?>">
                <option value=""><?php _e('Select a filter set', 'power-filter'); ?></option>
                <?php foreach ($filter_sets as $id => $set) : ?>
                    <option value="<?php echo esc_attr($id); ?>" <?php selected($set_id, $id); ?>>
                        <?php echo esc_html($set['title']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <?php
    }
    
    public function update($new_instance, $old_instance) {
        $instance = [];
        $instance['title'] = sanitize_text_field($new_instance['title']);
        $instance['set_id'] = intval($new_instance['set_id']);
        
        return $instance;
    }
}

/**
 * Chips Widget
 */
class PF_Chips_Widget extends WP_Widget {
    
    public function __construct() {
        parent::__construct(
            'power_filter_chips_widget',
            __('Power Filter - Active Filters', 'power-filter'),
            [
                'classname' => 'pf-chips-widget',
                'description' => __('Display active filter chips', 'power-filter'),
            ]
        );
    }
    
    public function widget($args, $instance) {
        $set_id = isset($instance['set_id']) ? intval($instance['set_id']) : 0;
        
        if (!$set_id) {
            return;
        }
        
        if (!power_filter()->query_processor->has_active_filters()) {
            return;
        }
        
        echo $args['before_widget'];
        
        if (!empty($instance['title'])) {
            echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        }
        
        echo power_filter()->frontend->render_chips($set_id);
        
        echo $args['after_widget'];
    }
    
    public function form($instance) {
        $title = isset($instance['title']) ? $instance['title'] : '';
        $set_id = isset($instance['set_id']) ? intval($instance['set_id']) : 0;
        $filter_sets = power_filter()->filter_sets->get_all();
        ?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>">
                <?php _e('Title:', 'power-filter'); ?>
            </label>
            <input class="widefat" id="<?php echo $this->get_field_id('title'); ?>" 
                   name="<?php echo $this->get_field_name('title'); ?>" 
                   type="text" value="<?php echo esc_attr($title); ?>">
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('set_id'); ?>">
                <?php _e('Filter Set:', 'power-filter'); ?>
            </label>
            <select class="widefat" id="<?php echo $this->get_field_id('set_id'); ?>" 
                    name="<?php echo $this->get_field_name('set_id'); ?>">
                <option value=""><?php _e('Select a filter set', 'power-filter'); ?></option>
                <?php foreach ($filter_sets as $id => $set) : ?>
                    <option value="<?php echo esc_attr($id); ?>" <?php selected($set_id, $id); ?>>
                        <?php echo esc_html($set['title']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <?php
    }
    
    public function update($new_instance, $old_instance) {
        $instance = [];
        $instance['title'] = sanitize_text_field($new_instance['title']);
        $instance['set_id'] = intval($new_instance['set_id']);
        
        return $instance;
    }
}
