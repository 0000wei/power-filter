<?php
/**
 * Elementor Widget: Filters
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PF_Elementor_Widget_Filters extends \Elementor\Widget_Base {
    
    /**
     * Get widget name
     */
    public function get_name() {
        return 'pf-filters';
    }
    
    /**
     * Get widget title
     */
    public function get_title() {
        return __('Power Filter - Filters', 'power-filter');
    }
    
    /**
     * Get widget icon
     */
    public function get_icon() {
        return 'eicon-filter';
    }
    
    /**
     * Get widget categories
     */
    public function get_categories() {
        return ['power-filter'];
    }
    
    /**
     * Get widget keywords
     */
    public function get_keywords() {
        return ['filter', 'search', 'woocommerce', 'products', 'posts'];
    }
    
    /**
     * Register controls
     */
    protected function register_controls() {
        // Content Section
        $this->start_controls_section(
            'content_section',
            [
                'label' => __('Filter Settings', 'power-filter'),
                'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );
        
        // Filter Set
        $filter_sets = pf_get_filter_sets();
        $options = ['' => __('Select a filter set', 'power-filter')];
        
        foreach ($filter_sets as $id => $set) {
            $options[$id] = $set['title'];
        }
        
        $this->add_control(
            'set_id',
            [
                'label' => __('Filter Set', 'power-filter'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => $options,
                'default' => '',
                'description' => __('Select which filter set to display.', 'power-filter'),
            ]
        );
        
        // Layout
        $this->add_control(
            'layout',
            [
                'label' => __('Layout', 'power-filter'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    'vertical' => __('Vertical', 'power-filter'),
                    'horizontal' => __('Horizontal', 'power-filter'),
                ],
                'default' => 'vertical',
            ]
        );
        
        // Show Search
        $this->add_control(
            'show_search',
            [
                'label' => __('Show Search Box', 'power-filter'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => __('Yes', 'power-filter'),
                'label_off' => __('No', 'power-filter'),
                'default' => 'no',
            ]
        );
        
        // Show Chips
        $this->add_control(
            'show_chips',
            [
                'label' => __('Show Active Filter Chips', 'power-filter'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => __('Yes', 'power-filter'),
                'label_off' => __('No', 'power-filter'),
                'default' => 'no',
            ]
        );
        
        $this->end_controls_section();
        
        // Style Section
        $this->start_controls_section(
            'style_section',
            [
                'label' => __('Filter Style', 'power-filter'),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );
        
        // Background Color
        $this->add_control(
            'bg_color',
            [
                'label' => __('Background Color', 'power-filter'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .pf-filter-wrapper' => 'background-color: {{VALUE}};',
                ],
            ]
        );
        
        // Border Color
        $this->add_control(
            'border_color',
            [
                'label' => __('Border Color', 'power-filter'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .pf-filter' => 'border-color: {{VALUE}};',
                ],
            ]
        );
        
        // Label Color
        $this->add_control(
            'label_color',
            [
                'label' => __('Label Color', 'power-filter'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .pf-filter-label' => 'color: {{VALUE}};',
                ],
            ]
        );
        
        // Accent Color
        $this->add_control(
            'accent_color',
            [
                'label' => __('Accent Color (Active State)', 'power-filter'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#0073aa',
                'selectors' => [
                    '{{WRAPPER}} .pf-label-btn.pf-label-active' => 'background-color: {{VALUE}}; border-color: {{VALUE}};',
                    '{{WRAPPER}} .pf-apply-button' => 'background-color: {{VALUE}};',
                ],
            ]
        );
        
        $this->end_controls_section();
    }
    
    /**
     * Render widget
     */
    protected function render() {
        $settings = $this->get_settings_for_display();
        
        if (empty($settings['set_id'])) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div class="elementor-placeholder">' . 
                     __('Please select a filter set.', 'power-filter') . 
                     '</div>';
            }
            return;
        }
        
        echo pf_render_filters($settings['set_id'], [
            'layout' => $settings['layout'],
            'show_search' => $settings['show_search'] === 'yes',
            'show_chips' => $settings['show_chips'] === 'yes',
        ]);
    }
}
