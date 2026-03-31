<?php
/**
 * Elementor Widget: Sorting
 */

if (!defined('ABSPATH')) exit;

class PF_Elementor_Widget_Sorting extends \Elementor\Widget_Base {
    
    public function get_name() { return 'pf-sorting'; }
    public function get_title() { return __('Power Filter - Sorting', 'power-filter'); }
    public function get_icon() { return 'eicon-sort'; }
    public function get_categories() { return ['power-filter']; }
    
    protected function register_controls() {
        $this->start_controls_section('content_section', [
            'label' => __('Sorting Settings', 'power-filter'),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);
        
        $filter_sets = pf_get_filter_sets();
        $options = ['' => __('Select a filter set', 'power-filter')];
        foreach ($filter_sets as $id => $set) {
            $options[$id] = $set['title'];
        }
        
        $this->add_control('set_id', [
            'label' => __('Filter Set', 'power-filter'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => $options,
            'default' => '',
        ]);
        
        $this->end_controls_section();
        
        $this->start_controls_section('style_section', [
            'label' => __('Style', 'power-filter'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);
        
        $this->add_control('select_bg_color', [
            'label' => __('Background Color', 'power-filter'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .pf-sorting-select' => 'background-color: {{VALUE}};',
            ],
        ]);
        
        $this->add_control('select_border_color', [
            'label' => __('Border Color', 'power-filter'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .pf-sorting-select' => 'border-color: {{VALUE}};',
            ],
        ]);
        
        $this->end_controls_section();
    }
    
    protected function render() {
        $settings = $this->get_settings_for_display();
        if (!empty($settings['set_id'])) {
            echo pf_render_sorting($settings['set_id']);
        }
    }
}
