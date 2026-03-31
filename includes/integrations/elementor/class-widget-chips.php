<?php
/**
 * Elementor Widget: Active Filter Chips
 */

if (!defined('ABSPATH')) exit;

class PF_Elementor_Widget_Chips extends \Elementor\Widget_Base {
    
    public function get_name() { return 'pf-chips'; }
    public function get_title() { return __('Power Filter - Active Chips', 'power-filter'); }
    public function get_icon() { return 'eicon-tags'; }
    public function get_categories() { return ['power-filter']; }
    
    protected function register_controls() {
        $this->start_controls_section('content_section', [
            'label' => __('Chips Settings', 'power-filter'),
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
        
        $this->add_control('show_clear_all', [
            'label' => __('Show Clear All Button', 'power-filter'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'label_on' => __('Yes', 'power-filter'),
            'label_off' => __('No', 'power-filter'),
            'default' => 'yes',
        ]);
        
        $this->end_controls_section();
        
        $this->start_controls_section('style_section', [
            'label' => __('Chip Style', 'power-filter'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);
        
        $this->add_control('chip_bg_color', [
            'label' => __('Background Color', 'power-filter'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#e7f4ff',
            'selectors' => [
                '{{WRAPPER}} .pf-chip' => 'background-color: {{VALUE}};',
            ],
        ]);
        
        $this->add_control('chip_text_color', [
            'label' => __('Text Color', 'power-filter'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#0073aa',
            'selectors' => [
                '{{WRAPPER}} .pf-chip' => 'color: {{VALUE}};',
            ],
        ]);
        
        $this->add_control('chip_border_radius', [
            'label' => __('Border Radius', 'power-filter'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'range' => ['px' => ['min' => 0, 'max' => 50]],
            'default' => ['size' => 20],
            'selectors' => [
                '{{WRAPPER}} .pf-chip' => 'border-radius: {{SIZE}}{{UNIT}};',
            ],
        ]);
        
        $this->end_controls_section();
    }
    
    protected function render() {
        $settings = $this->get_settings_for_display();
        if (!empty($settings['set_id'])) {
            echo pf_render_chips($settings['set_id']);
        }
    }
}
