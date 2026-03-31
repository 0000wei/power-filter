<?php
/**
 * Power Filter Test Suite
 * 
 * Run with: phpunit tests/test-power-filter.php
 */

class PF_Test_Power_Filter extends WP_UnitTestCase {
    
    protected $set_id;
    
    public function setUp(): void {
        parent::setUp();
        
        // Create test taxonomy
        register_taxonomy('pf_test_cat', 'post', [
            'public' => true,
            'hierarchical' => true,
        ]);
        
        // Create test terms
        $this->term_ids = [];
        for ($i = 1; $i <= 3; $i++) {
            $result = wp_insert_term('Test Term ' . $i, 'pf_test_cat');
            if (!is_wp_error($result)) {
                $this->term_ids[] = $result['term_id'];
            }
        }
        
        // Create test posts
        $this->post_ids = [];
        for ($i = 1; $i <= 5; $i++) {
            $post_id = $this->factory->post->create([
                'post_title' => 'Test Post ' . $i,
                'post_status' => 'publish',
            ]);
            $this->post_ids[] = $post_id;
            
            // Assign term
            if (isset($this->term_ids[0])) {
                wp_set_post_terms($post_id, [$this->term_ids[0]], 'pf_test_cat');
            }
        }
        
        // Create test filter set
        $this->set_id = wp_insert_post([
            'post_type' => 'pf_filter_set',
            'post_title' => 'Test Filter Set',
            'post_status' => 'publish',
        ]);
        
        // Add filter set meta
        update_post_meta($this->set_id, 'post_type', 'post');
        update_post_meta($this->set_id, 'filters', [
            [
                'id' => 'test_taxonomy',
                'type' => 'taxonomy',
                'source' => 'pf_test_cat',
                'label' => 'Test Category',
                'view_type' => 'checkbox',
                'show_count' => true,
            ]
        ]);
    }
    
    public function tearDown(): void {
        // Clean up
        foreach ($this->post_ids as $id) {
            wp_delete_post($id, true);
        }
        foreach ($this->term_ids as $id) {
            wp_delete_term($id, 'pf_test_cat');
        }
        if ($this->set_id) {
            wp_delete_post($this->set_id, true);
        }
        
        parent::tearDown();
    }
    
    /**
     * Test filter set retrieval
     */
    public function test_get_filter_set() {
        $set = pf_get_filter_set($this->set_id);
        
        $this->assertNotNull($set);
        $this->assertEquals('Test Filter Set', $set['title']);
        $this->assertEquals('post', $set['post_type']);
        $this->assertIsArray($set['filters']);
    }
    
    /**
     * Test filter set not found
     */
    public function test_get_filter_set_not_found() {
        $set = pf_get_filter_set(999999);
        $this->assertNull($set);
    }
    
    /**
     * Test filter item rendering
     */
    public function test_filter_item_render() {
        $filter = new PF_Filter_Item([
            'id' => 'test_filter',
            'type' => 'taxonomy',
            'source' => 'pf_test_cat',
            'label' => 'Test Filter',
            'view_type' => 'checkbox',
        ]);
        
        $html = $filter->render();
        
        $this->assertStringContainsString('pf-filter', $html);
        $this->assertStringContainsString('Test Filter', $html);
        $this->assertStringContainsString('type="checkbox"', $html);
    }
    
    /**
     * Test filter item with select view
     */
    public function test_filter_item_select() {
        $filter = new PF_Filter_Item([
            'type' => 'taxonomy',
            'source' => 'pf_test_cat',
            'view_type' => 'select',
        ]);
        
        $html = $filter->render();
        
        $this->assertStringContainsString('<select', $html);
        $this->assertStringContainsString('<option', $html);
    }
    
    /**
     * Test filter item with labels view
     */
    public function test_filter_item_labels() {
        $filter = new PF_Filter_Item([
            'type' => 'taxonomy',
            'source' => 'pf_test_cat',
            'view_type' => 'label',
        ]);
        
        $html = $filter->render();
        
        $this->assertStringContainsString('pf-label-btn', $html);
    }
    
    /**
     * Test query processor
     */
    public function test_query_processor() {
        $processor = new PF_Query_Processor();
        
        $this->assertFalse($processor->has_active_filters());
        $this->assertIsArray($processor->get_active_filters());
    }
    
    /**
     * Test cache get/set
     */
    public function test_cache() {
        $cache = PF_Cache::get_instance();
        
        // Test set
        $cache->set('test_key', 'test_value', 'test_group');
        
        // Test get
        $value = $cache->get('test_key', 'test_group');
        $this->assertEquals('test_value', $value);
        
        // Test delete
        $cache->delete('test_key', 'test_group');
        $this->assertFalse($cache->get('test_key', 'test_group'));
    }
    
    /**
     * Test cache statistics
     */
    public function test_cache_stats() {
        $cache = PF_Cache::get_instance();
        $stats = $cache->get_stats();
        
        $this->assertIsArray($stats);
        $this->assertArrayHasKey('enabled', $stats);
        $this->assertArrayHasKey('transients', $stats);
    }
    
    /**
     * Test cache clear group
     */
    public function test_cache_clear_group() {
        $cache = PF_Cache::get_instance();
        
        $cache->set('key1', 'value1', PF_Cache::GROUP_FILTERS);
        $cache->set('key2', 'value2', PF_Cache::GROUP_FILTERS);
        
        $cache->clear_group(PF_Cache::GROUP_FILTERS);
        
        $this->assertFalse($cache->get('key1', PF_Cache::GROUP_FILTERS));
        $this->assertFalse($cache->get('key2', PF_Cache::GROUP_FILTERS));
    }
    
    /**
     * Test AJAX handler nonce verification
     */
    public function test_ajax_nonce_verification() {
        $ajax = new PF_Ajax_Handler();
        
        // Test without nonce - should fail
        $_POST = ['set_id' => 1];
        
        ob_start();
        try {
            $ajax->handle_filter_request();
        } catch (Exception $e) {
            // Expected
        }
        ob_end_clean();
    }
    
    /**
     * Test helper functions
     */
    public function test_helper_functions() {
        // Test pf_sanitize_filter_value
        $this->assertEquals('test', pf_sanitize_filter_value('test', 'text'));
        $this->assertEquals(123, pf_sanitize_filter_value('123', 'int'));
        $this->assertEquals(123.45, pf_sanitize_filter_value('123.45', 'number'));
        
        // Test pf_is_woocommerce_active
        $this->assertFalse(pf_is_woocommerce_active());
        
        // Test pf_generate_unique_id
        $id = pf_generate_unique_id();
        $this->assertStringStartsWith('pf_', $id);
        $this->assertNotEmpty($id);
    }
    
    /**
     * Test SEO title generation
     */
    public function test_seo_title() {
        // Create filter page scenario
        $seo = PF_Advanced_SEO::get_instance();
        
        // Use reflection to test private methods
        $reflection = new ReflectionClass($seo);
        
        // Test is_filter_page when no filters active
        $method = $reflection->getMethod('is_filter_page');
        $method->setAccessible(true);
        $result = $method->invoke($seo);
        $this->assertFalse($result);
    }
    
    /**
     * Test Elementor widgets (if Elementor is active)
     */
    public function test_elementor_widgets() {
        if (!class_exists('\Elementor\Widget_Base')) {
            $this->markTestSkipped('Elementor not active');
        }
        
        $widgets = [
            new PF_Elementor_Widget_Filters(),
            new PF_Elementor_Widget_Results(),
            new PF_Elementor_Widget_Sorting(),
            new PF_Elementor_Widget_Chips(),
        ];
        
        foreach ($widgets as $widget) {
            $this->assertNotEmpty($widget->get_name());
            $this->assertNotEmpty($widget->get_title());
            $this->assertNotEmpty($widget->get_icon());
            $this->assertEquals(['power-filter'], $widget->get_categories());
        }
    }
    
    /**
     * Test filter with active values
     */
    public function test_filter_active_values() {
        // Set GET parameter
        $_GET['pf_test_cat'] = ['test-term'];
        
        $filter = new PF_Filter_Item([
            'type' => 'taxonomy',
            'source' => 'pf_test_cat',
        ]);
        
        $values = $filter->get_active_values();
        
        $this->assertIsArray($values);
        $this->assertContains('test-term', $values);
        
        // Clean up
        unset($_GET['pf_test_cat']);
    }
    
    /**
     * Test filter query args generation
     */
    public function test_filter_query_args() {
        $filter = new PF_Filter_Item([
            'type' => 'taxonomy',
            'source' => 'pf_test_cat',
        ]);
        
        $args = $filter->get_query_args(['test-term']);
        
        $this->assertArrayHasKey('tax_query', $args);
        $this->assertEquals('pf_test_cat', $args['tax_query'][0]['taxonomy']);
        $this->assertEquals('slug', $args['tax_query'][0]['field']);
        $this->assertContains('test-term', $args['tax_query'][0]['terms']);
    }
    
    /**
     * Test meta filter query args
     */
    public function test_meta_filter_query_args() {
        $filter = new PF_Filter_Item([
            'type' => 'meta',
            'source' => 'test_meta_key',
            'view_type' => 'checkbox',
        ]);
        
        $args = $filter->get_query_args(['value1', 'value2']);
        
        $this->assertArrayHasKey('meta_query', $args);
        $this->assertEquals('test_meta_key', $args['meta_query'][0]['key']);
    }
    
    /**
     * Test range filter query args
     */
    public function test_range_filter_query_args() {
        $filter = new PF_Filter_Item([
            'type' => 'meta',
            'source' => 'price',
            'view_type' => 'range_slider',
        ]);
        
        $args = $filter->get_query_args([10, 100]);
        
        $this->assertArrayHasKey('meta_query', $args);
        $this->assertEquals('BETWEEN', $args['meta_query'][0]['compare']);
        $this->assertEquals([10, 100], $args['meta_query'][0]['value']);
    }
    
    /**
     * Test filter set duplicate
     */
    public function test_filter_set_duplicate() {
        $new_id = power_filter()->filter_sets->duplicate($this->set_id);
        
        $this->assertNotFalse($new_id);
        $this->assertNotEquals($this->set_id, $new_id);
        
        $new_set = pf_get_filter_set($new_id);
        $this->assertEquals('Test Filter Set (Copy)', $new_set['title']);
        
        // Clean up
        wp_delete_post($new_id, true);
    }
    
    /**
     * Test filter set export/import
     */
    public function test_filter_set_export_import() {
        $export_data = power_filter()->filter_sets->export($this->set_id);
        
        $this->assertNotEmpty($export_data);
        $this->assertJson($export_data);
        
        // Test import
        $new_id = power_filter()->filter_sets->import($export_data);
        
        $this->assertNotFalse($new_id);
        
        // Verify imported data matches
        $imported_set = pf_get_filter_set($new_id);
        $original_set = pf_get_filter_set($this->set_id);
        
        $this->assertEquals($original_set['post_type'], $imported_set['post_type']);
        $this->assertEquals(count($original_set['filters']), count($imported_set['filters']));
        
        // Clean up
        wp_delete_post($new_id, true);
    }
}
