<?php
/**
 * Elementor Widget: Results
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PF_Elementor_Widget_Results extends \Elementor\Widget_Base {
    
    public function get_name() {
        return 'pf-results';
    }
    
    public function get_title() {
        return __('Power Filter - Results', 'power-filter');
    }
    
    public function get_icon() {
        return 'eicon-posts-grid';
    }
    
    public function get_categories() {
        return ['power-filter'];
    }
    
    public function get_keywords() {
        return ['filter', 'results', 'grid', 'products', 'posts'];
    }
    
    protected function register_controls() {
        $this->start_controls_section(
            'content_section',
            [
                'label' => __('Results Settings', 'power-filter'),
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
            ]
        );
        
        // Columns
        $this->add_responsive_control(
            'columns',
            [
                'label' => __('Columns', 'power-filter'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    '1' => '1',
                    '2' => '2',
                    '3' => '3',
                    '4' => '4',
                    '5' => '5',
                    '6' => '6',
                ],
                'default' => '3',
                'selectors' => [
                    '{{WRAPPER}} .pf-results-grid' => 'grid-template-columns: repeat({{VALUE}}, 1fr);',
                ],
            ]
        );
        
        // Posts Per Page
        $this->add_control(
            'posts_per_page',
            [
                'label' => __('Posts Per Page', 'power-filter'),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'default' => 12,
                'min' => 1,
                'max' => 100,
            ]
        );
        
        // Show Pagination
        $this->add_control(
            'show_pagination',
            [
                'label' => __('Show Pagination', 'power-filter'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => __('Yes', 'power-filter'),
                'label_off' => __('No', 'power-filter'),
                'default' => 'yes',
            ]
        );
        
        // Show Result Count
        $this->add_control(
            'show_count',
            [
                'label' => __('Show Result Count', 'power-filter'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => __('Yes', 'power-filter'),
                'label_off' => __('No', 'power-filter'),
                'default' => 'yes',
            ]
        );
        
        $this->end_controls_section();
        
        // Item Style Section
        $this->start_controls_section(
            'item_style_section',
            [
                'label' => __('Item Style', 'power-filter'),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );
        
        $this->add_control(
            'item_bg_color',
            [
                'label' => __('Item Background', 'power-filter'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .pf-result-item' => 'background-color: {{VALUE}};',
                ],
            ]
        );
        
        $this->add_control(
            'item_border_color',
            [
                'label' => __('Item Border Color', 'power-filter'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .pf-result-item' => 'border-color: {{VALUE}};',
                ],
            ]
        );
        
        $this->add_control(
            'item_border_radius',
            [
                'label' => __('Border Radius', 'power-filter'),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors' => [
                    '{{WRAPPER}} .pf-result-item' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );
        
        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'title_typography',
                'label' => __('Title Typography', 'power-filter'),
                'selector' => '{{WRAPPER}} .pf-item-title',
            ]
        );
        
        $this->add_control(
            'title_color',
            [
                'label' => __('Title Color', 'power-filter'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .pf-item-title a' => 'color: {{VALUE}};',
                ],
            ]
        );
        
        $this->add_control(
            'price_color',
            [
                'label' => __('Price Color', 'power-filter'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .pf-item-price' => 'color: {{VALUE}};',
                ],
            ]
        );
        
        $this->end_controls_section();
        
        // Pagination Style
        $this->start_controls_section(
            'pagination_style_section',
            [
                'label' => __('Pagination Style', 'power-filter'),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );
        
        $this->add_control(
            'pagination_bg_color',
            [
                'label' => __('Background Color', 'power-filter'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .pf-pagination button' => 'background-color: {{VALUE}};',
                ],
            ]
        );
        
        $this->add_control(
            'pagination_active_color',
            [
                'label' => __('Active Color', 'power-filter'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#0073aa',
                'selectors' => [
                    '{{WRAPPER}} .pf-pagination button.pf-pagination-active' => 'background-color: {{VALUE}};',
                ],
            ]
        );
        
        $this->end_controls_section();
    }
    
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
        
        // Add custom columns class
        $this->add_render_attribute('wrapper', 'class', 'pf-elementor-results');
        $this->add_render_attribute('wrapper', 'data-columns', $settings['columns']);
        $this->add_render_attribute('wrapper', 'data-posts-per-page', $settings['posts_per_page']);
        
        echo '<div ' . $this->get_render_attribute_string('wrapper') . '>';
        echo pf_render_results($settings['set_id']);
        echo '</div>';
    }
}
