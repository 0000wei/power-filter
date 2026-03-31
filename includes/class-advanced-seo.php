<?php
/**
 * Advanced SEO Class
 * 
 * Enhanced SEO features for filter pages
 */

if (!defined('ABSPATH')) exit;

class PF_Advanced_SEO {
    
    private static $instance = null;
    private $filter_page_data = [];
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('wp_head', [$this, 'add_schema_markup'], 5);
        add_action('wp_head', [$this, 'add_open_graph_tags'], 6);
        add_action('wp_head', [$this, 'add_twitter_card_tags'], 7);
        add_action('wp_head', [$this, 'add_hreflang_tags'], 8);
        
        // Robots meta
        add_filter('wp_robots', [$this, 'modify_robots']);
        
        // Pagination rel links
        add_action('wp_head', [$this, 'add_pagination_rel_links'], 9);
        
        // Yoast SEO compatibility
        add_filter('wpseo_title', [$this, 'yoast_title']);
        add_filter('wpseo_metadesc', [$this, 'yoast_description']);
        add_filter('wpseo_canonical', [$this, 'yoast_canonical']);
        
        // Rank Math compatibility
        add_filter('rank_math/frontend/title', [$this, 'rankmath_title']);
        add_filter('rank_math/frontend/description', [$this, 'rankmath_description']);
        add_filter('rank_math/frontend/canonical', [$this, 'rankmath_canonical']);
    }
    
    /**
     * Add Schema.org structured data
     */
    public function add_schema_markup() {
        if (!$this->is_filter_page()) {
            return;
        }
        
        $data = $this->get_filter_page_data();
        
        // CollectionPage schema
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $data['title'],
            'description' => $data['description'],
            'url' => $data['url'],
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $data['total_items'],
                'itemListElement' => $this->get_schema_items($data),
            ],
        ];
        
        // Add breadcrumb
        $schema['breadcrumb'] = $this->get_breadcrumb_schema($data);
        
        // Add Organization/Website reference
        $schema['isPartOf'] = [
            '@type' => 'WebSite',
            'name' => get_bloginfo('name'),
            'url' => home_url(),
        ];
        
        // WooCommerce Product schema
        if ($data['post_type'] === 'product' && class_exists('WooCommerce')) {
            $schema['@type'] = ['CollectionPage', 'ItemList'];
            
            // Add offers aggregate
            if ($data['price_range']) {
                $schema['offers'] = [
                    '@type' => 'AggregateOffer',
                    'priceCurrency' => get_woocommerce_currency(),
                    'lowPrice' => $data['price_range']['min'],
                    'highPrice' => $data['price_range']['max'],
                    'offerCount' => $data['total_items'],
                ];
            }
        }
        
        printf(
            '<script type="application/ld+json" class="pf-schema">%s</script>',
            wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }
    
    /**
     * Get items for schema
     */
    private function get_schema_items($data) {
        $items = [];
        $position = 1;
        
        // Get current query results
        $query = $GLOBALS['wp_query'];
        
        if ($query && $query->have_posts()) {
            while ($query->have_posts() && $position <= 10) {
                $query->the_post();
                
                $item = [
                    '@type' => 'ListItem',
                    'position' => $position,
                    'url' => get_permalink(),
                    'name' => get_the_title(),
                ];
                
                // Add product-specific data
                if (class_exists('WooCommerce') && get_post_type() === 'product') {
                    $product = wc_get_product(get_the_ID());
                    if ($product) {
                        $item['offers'] = [
                            '@type' => 'Offer',
                            'price' => $product->get_price(),
                            'priceCurrency' => get_woocommerce_currency(),
                            'availability' => $product->is_in_stock() 
                                ? 'https://schema.org/InStock' 
                                : 'https://schema.org/OutOfStock',
                        ];
                    }
                }
                
                $items[] = $item;
                $position++;
            }
            wp_reset_postdata();
        }
        
        return $items;
    }
    
    /**
     * Get breadcrumb schema
     */
    private function get_breadcrumb_schema($data) {
        $breadcrumbs = [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => __('Home', 'power-filter'),
                    'item' => home_url(),
                ],
            ],
        ];
        
        // Add post type archive
        $post_type_obj = get_post_type_object($data['post_type']);
        if ($post_type_obj) {
            $breadcrumbs['itemListElement'][] = [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => $post_type_obj->labels->name,
                'item' => get_post_type_archive_link($data['post_type']),
            ];
        }
        
        // Add active filters as breadcrumbs
        $position = 3;
        foreach ($data['active_filters'] as $filter) {
            foreach ($filter['values'] as $value) {
                $breadcrumbs['itemListElement'][] = [
                    '@type' => 'ListItem',
                    'position' => $position,
                    'name' => $value['label'],
                ];
                $position++;
            }
        }
        
        return $breadcrumbs;
    }
    
    /**
     * Add Open Graph tags
     */
    public function add_open_graph_tags() {
        if (!$this->is_filter_page()) {
            return;
        }
        
        $data = $this->get_filter_page_data();
        
        $og_tags = [
            'og:type' => 'website',
            'og:title' => $data['title'],
            'og:description' => $data['description'],
            'og:url' => $data['url'],
            'og:site_name' => get_bloginfo('name'),
            'og:locale' => get_locale(),
        ];
        
        // Add image if available
        if ($data['image']) {
            $og_tags['og:image'] = $data['image'];
        }
        
        // Product-specific OG tags
        if ($data['post_type'] === 'product') {
            $og_tags['og:type'] = 'product.group';
            
            if ($data['price_range']) {
                $og_tags['product:price:amount'] = $data['price_range']['min'];
                $og_tags['product:price:currency'] = get_woocommerce_currency();
            }
        }
        
        foreach ($og_tags as $property => $content) {
            printf(
                '<meta property="%s" content="%s" />' . "\n",
                esc_attr($property),
                esc_attr($content)
            );
        }
    }
    
    /**
     * Add Twitter Card tags
     */
    public function add_twitter_card_tags() {
        if (!$this->is_filter_page()) {
            return;
        }
        
        $data = $this->get_filter_page_data();
        
        $twitter_tags = [
            'twitter:card' => 'summary_large_image',
            'twitter:title' => $data['title'],
            'twitter:description' => wp_trim_words($data['description'], 30),
        ];
        
        if ($data['image']) {
            $twitter_tags['twitter:image'] = $data['image'];
        }
        
        foreach ($twitter_tags as $name => $content) {
            printf(
                '<meta name="%s" content="%s" />' . "\n",
                esc_attr($name),
                esc_attr($content)
            );
        }
    }
    
    /**
     * Add hreflang tags for multilingual
     */
    public function add_hreflang_tags() {
        if (!$this->is_filter_page()) {
            return;
        }
        
        // Check if WPML or Polylang is active
        if (function_exists('icl_get_languages')) {
            // WPML
            $languages = apply_filters('wpml_active_languages', null, ['skip_missing' => 1]);
        } elseif (function_exists('pll_the_languages')) {
            // Polylang
            $languages = pll_the_languages(['raw' => 1]);
        } else {
            return;
        }
        
        if (empty($languages)) {
            return;
        }
        
        $data = $this->get_filter_page_data();
        $base_url = $data['base_url'];
        
        foreach ($languages as $lang) {
            if (isset($lang['url']) && isset($lang['language_code'])) {
                $url = add_query_arg($_GET, $lang['url']);
                printf(
                    '<link rel="alternate" hreflang="%s" href="%s" />' . "\n",
                    esc_attr($lang['language_code']),
                    esc_url($url)
                );
            }
        }
    }
    
    /**
     * Modify robots meta
     */
    public function modify_robots($robots) {
        if (!$this->is_filter_page()) {
            return $robots;
        }
        
        $data = $this->get_filter_page_data();
        
        // Noindex if too many filters or empty results
        if ($data['filter_count'] > 3 || $data['total_items'] === 0) {
            $robots['noindex'] = true;
            $robots['nofollow'] = true;
            return $robots;
        }
        
        // Allow indexing for SEO-friendly filter pages
        $robots['index'] = true;
        $robots['follow'] = true;
        $robots['max-snippet'] = 'max-snippet:320';
        $robots['max-image-preview'] = 'max-image-preview:large';
        
        return $robots;
    }
    
    /**
     * Add pagination rel links
     */
    public function add_pagination_rel_links() {
        if (!$this->is_filter_page() || !is_paged()) {
            return;
        }
        
        $current = get_query_var('paged') ?: 1;
        $url = $this->get_current_filter_url();
        
        // Previous page
        if ($current > 1) {
            printf(
                '<link rel="prev" href="%s" />' . "\n",
                esc_url(add_query_arg('paged', $current - 1, $url))
            );
        }
        
        // Next page
        if ($current < $GLOBALS['wp_query']->max_num_pages) {
            printf(
                '<link rel="next" href="%s" />' . "\n",
                esc_url(add_query_arg('paged', $current + 1, $url))
            );
        }
    }
    
    /**
     * Yoast SEO compatibility
     */
    public function yoast_title($title) {
        if (!$this->is_filter_page()) {
            return $title;
        }
        return $this->get_seo_title();
    }
    
    public function yoast_description($description) {
        if (!$this->is_filter_page()) {
            return $description;
        }
        return $this->get_seo_description();
    }
    
    public function yoast_canonical($canonical) {
        if (!$this->is_filter_page()) {
            return $canonical;
        }
        return $this->get_canonical_url();
    }
    
    /**
     * Rank Math compatibility
     */
    public function rankmath_title($title) {
        if (!$this->is_filter_page()) {
            return $title;
        }
        return $this->get_seo_title();
    }
    
    public function rankmath_description($description) {
        if (!$this->is_filter_page()) {
            return $description;
        }
        return $this->get_seo_description();
    }
    
    public function rankmath_canonical($canonical) {
        if (!$this->is_filter_page()) {
            return $canonical;
        }
        return $this->get_canonical_url();
    }
    
    /**
     * Get SEO title
     */
    private function get_seo_title() {
        $data = $this->get_filter_page_data();
        
        // Check for custom SEO rule
        $custom_title = $this->get_custom_seo_title($data);
        if ($custom_title) {
            return $custom_title;
        }
        
        // Generate default title
        $title_parts = [];
        
        // Add filter values
        foreach ($data['active_filters'] as $filter) {
            $title_parts[] = implode(', ', array_column($filter['values'], 'label'));
        }
        
        if (!empty($title_parts)) {
            $filter_title = implode(' | ', $title_parts);
            return sprintf(
                __('%s - %s', 'power-filter'),
                $filter_title,
                get_bloginfo('name')
            );
        }
        
        return wp_get_document_title();
    }
    
    /**
     * Get SEO description
     */
    private function get_seo_description() {
        $data = $this->get_filter_page_data();
        
        // Check for custom SEO rule
        $custom_desc = $this->get_custom_seo_description($data);
        if ($custom_desc) {
            return $custom_desc;
        }
        
        // Generate default description
        $desc_parts = [];
        $desc_parts[] = sprintf(
            _n('%d item', '%d items', $data['total_items'], 'power-filter'),
            $data['total_items']
        );
        
        foreach ($data['active_filters'] as $filter) {
            $values = implode(', ', array_column($filter['values'], 'label'));
            $desc_parts[] = sprintf('%s: %s', $filter['label'], $values);
        }
        
        return sprintf(
            __('Browse %s filtered by %s. %s', 'power-filter'),
            $desc_parts[0],
            implode('; ', array_slice($desc_parts, 1)),
            get_bloginfo('description')
        );
    }
    
    /**
     * Get canonical URL
     */
    private function get_canonical_url() {
        $url = $this->get_current_filter_url();
        
        // Remove pagination from canonical (first page)
        $url = remove_query_arg('paged', $url);
        
        // Sort query parameters for consistency
        $parsed = parse_url($url);
        if (!empty($parsed['query'])) {
            parse_str($parsed['query'], $params);
            ksort($params);
            $parsed['query'] = http_build_query($params);
            $url = $parsed['scheme'] . '://' . $parsed['host'] . $parsed['path'];
            if (!empty($parsed['query'])) {
                $url .= '?' . $parsed['query'];
            }
        }
        
        return $url;
    }
    
    /**
     * Get custom SEO title from rules
     */
    private function get_custom_seo_title($data) {
        $rules = get_option('pf_seo_rules', []);
        
        foreach ($rules as $rule) {
            if ($this->rule_matches($rule, $data)) {
                return $this->apply_seo_template($rule['title_template'], $data);
            }
        }
        
        return null;
    }
    
    /**
     * Get custom SEO description from rules
     */
    private function get_custom_seo_description($data) {
        $rules = get_option('pf_seo_rules', []);
        
        foreach ($rules as $rule) {
            if ($this->rule_matches($rule, $data)) {
                return $this->apply_seo_template($rule['description_template'], $data);
            }
        }
        
        return null;
    }
    
    /**
     * Check if SEO rule matches current page
     */
    private function rule_matches($rule, $data) {
        // Check filter set
        if (!empty($rule['set_id']) && $rule['set_id'] != $data['set_id']) {
            return false;
        }
        
        // Check required filters
        if (!empty($rule['required_filters'])) {
            foreach ($rule['required_filters'] as $filter_key => $required_values) {
                $active_values = $this->get_filter_values($data, $filter_key);
                if (empty(array_intersect($required_values, $active_values))) {
                    return false;
                }
            }
        }
        
        return true;
    }
    
    /**
     * Apply SEO template with placeholders
     */
    private function apply_seo_template($template, $data) {
        $placeholders = [
            '{site_name}' => get_bloginfo('name'),
            '{site_description}' => get_bloginfo('description'),
            '{total_items}' => $data['total_items'],
            '{page_number}' => get_query_var('paged') ?: 1,
        ];
        
        // Add filter placeholders
        foreach ($data['active_filters'] as $filter) {
            $key = '{' . sanitize_key($filter['key']) . '}';
            $placeholders[$key] = implode(', ', array_column($filter['values'], 'label'));
        }
        
        // Add first filter value
        if (!empty($data['active_filters'])) {
            $first_filter = reset($data['active_filters']);
            $first_value = reset($first_filter['values']);
            $placeholders['{filter_value}'] = $first_value['label'];
            $placeholders['{filter_name}'] = $first_filter['label'];
        }
        
        return str_replace(array_keys($placeholders), array_values($placeholders), $template);
    }
    
    /**
     * Check if current page is a filter page
     */
    private function is_filter_page() {
        return power_filter()->query_processor->has_active_filters();
    }
    
    /**
     * Get filter page data
     */
    private function get_filter_page_data() {
        if (!empty($this->filter_page_data)) {
            return $this->filter_page_data;
        }
        
        $active_filters = power_filter()->query_processor->get_active_filters();
        $set_id = power_filter()->query_processor->get_current_set_id();
        $filter_set = $set_id ? pf_get_filter_set($set_id) : null;
        
        $query = $GLOBALS['wp_query'];
        
        $this->filter_page_data = [
            'set_id' => $set_id,
            'post_type' => $filter_set ? $filter_set['post_type'] : 'post',
            'active_filters' => $this->format_active_filters($active_filters),
            'total_items' => $query ? $query->found_posts : 0,
            'filter_count' => count($active_filters),
            'title' => $this->get_seo_title(),
            'description' => $this->get_seo_description(),
            'url' => $this->get_current_filter_url(),
            'base_url' => pf_get_base_url(),
            'image' => $this->get_page_image(),
            'price_range' => $this->get_price_range($filter_set),
        ];
        
        return $this->filter_page_data;
    }
    
    /**
     * Format active filters for SEO
     */
    private function format_active_filters($active_filters) {
        $formatted = [];
        
        foreach ($active_filters as $filter_id => $data) {
            $filter = $data['filter'];
            $values = $data['values'];
            
            $formatted[] = [
                'key' => $filter->get_param_name(),
                'label' => $filter->label,
                'values' => array_map(function($value) use ($filter) {
                    return [
                        'value' => $value,
                        'label' => $this->get_value_label($filter, $value),
                    ];
                }, $values),
            ];
        }
        
        return $formatted;
    }
    
    /**
     * Get value label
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
     * Get current filter URL
     */
    private function get_current_filter_url() {
        global $wp;
        return home_url(add_query_arg([], $wp->request));
    }
    
    /**
     * Get page image for OG
     */
    private function get_page_image() {
        $query = $GLOBALS['wp_query'];
        
        if ($query && $query->have_posts()) {
            $query->the_post();
            if (has_post_thumbnail()) {
                $image = get_the_post_thumbnail_url(null, 'large');
                wp_reset_postdata();
                return $image;
            }
            wp_reset_postdata();
        }
        
        return null;
    }
    
    /**
     * Get price range for products
     */
    private function get_price_range($filter_set) {
        if (!$filter_set || $filter_set['post_type'] !== 'product') {
            return null;
        }
        
        return power_filter()->query_processor->get_price_range('product');
    }
    
    /**
     * Get filter values by key
     */
    private function get_filter_values($data, $key) {
        foreach ($data['active_filters'] as $filter) {
            if ($filter['key'] === $key) {
                return array_column($filter['values'], 'value');
            }
        }
        return [];
    }
}

// Initialize
PF_Advanced_SEO::get_instance();
