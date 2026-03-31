<?php
/**
 * SEO Class
 * 
 * Handles SEO for filter pages
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PF_SEO {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_filter('document_title_parts', [$this, 'modify_title']);
        add_filter('wp_title', [$this, 'modify_wp_title'], 999, 2);
        add_action('wp_head', [$this, 'add_meta_description'], 1);
        add_action('wp_head', [$this, 'add_canonical_url'], 2);
        add_action('wp_head', [$this, 'add_noindex_if_needed'], 3);
        
        // Sitemap
        add_filter('init', [$this, 'register_sitemap_rewrite']);
        add_action('template_redirect', [$this, 'handle_sitemap_request']);
    }
    
    /**
     * Modify page title
     */
    public function modify_title($title_parts) {
        if (!$this->is_filter_page()) {
            return $title_parts;
        }
        
        $filter_title = $this->get_filter_page_title();
        
        if (!empty($filter_title)) {
            $title_parts['title'] = $filter_title;
        }
        
        return $title_parts;
    }
    
    /**
     * Modify wp_title
     */
    public function modify_wp_title($title, $sep = '') {
        if (!$this->is_filter_page()) {
            return $title;
        }
        
        $filter_title = $this->get_filter_page_title();
        
        if (!empty($filter_title)) {
            return $filter_title . ' ' . $sep . ' ' . get_bloginfo('name');
        }
        
        return $title;
    }
    
    /**
     * Add meta description
     */
    public function add_meta_description() {
        if (!$this->is_filter_page()) {
            return;
        }
        
        $description = $this->get_filter_page_description();
        
        if (!empty($description)) {
            echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
        }
    }
    
    /**
     * Add canonical URL
     */
    public function add_canonical_url() {
        if (!$this->is_filter_page()) {
            return;
        }
        
        $canonical = $this->get_canonical_url();
        
        if (!empty($canonical)) {
            echo '<link rel="canonical" href="' . esc_url($canonical) . '">' . "\n";
        }
    }
    
    /**
     * Add noindex if needed
     */
    public function add_noindex_if_needed() {
        if (!$this->is_filter_page()) {
            return;
        }
        
        // Check if we should noindex this page
        if ($this->should_noindex()) {
            echo '<meta name="robots" content="noindex, nofollow">' . "\n";
        }
    }
    
    /**
     * Check if current page is a filter page
     */
    private function is_filter_page() {
        return power_filter()->query_processor->has_active_filters();
    }
    
    /**
     * Get filter page title
     */
    private function get_filter_page_title() {
        $active_filters = power_filter()->query_processor->get_active_filters();
        
        if (empty($active_filters)) {
            return '';
        }
        
        // Get base title (current page/post title)
        $base_title = single_term_title('', false);
        if (empty($base_title)) {
            $base_title = get_the_title();
        }
        if (empty($base_title)) {
            $base_title = get_bloginfo('name');
        }
        
        // Build title from active filters
        $filter_parts = [];
        
        foreach ($active_filters as $data) {
            $filter = $data['filter'];
            $values = $data['values'];
            
            $labels = [];
            foreach ($values as $value) {
                $labels[] = $this->get_value_label($filter, $value);
            }
            
            if (!empty($labels)) {
                $filter_parts[] = implode(', ', $labels);
            }
        }
        
        if (!empty($filter_parts)) {
            return $base_title . ' - ' . implode(' | ', $filter_parts);
        }
        
        return $base_title;
    }
    
    /**
     * Get filter page description
     */
    private function get_filter_page_description() {
        $active_filters = power_filter()->query_processor->get_active_filters();
        
        if (empty($active_filters)) {
            return '';
        }
        
        // Build description from active filters
        $desc_parts = [];
        
        foreach ($active_filters as $data) {
            $filter = $data['filter'];
            $values = $data['values'];
            
            $labels = [];
            foreach ($values as $value) {
                $labels[] = $this->get_value_label($filter, $value);
            }
            
            if (!empty($labels)) {
                $desc_parts[] = $filter->label . ': ' . implode(', ', $labels);
            }
        }
        
        if (!empty($desc_parts)) {
            $base_desc = get_bloginfo('description');
            return sprintf(
                __('Browse products filtered by %1$s. %2$s', 'power-filter'),
                implode('; ', $desc_parts),
                $base_desc
            );
        }
        
        return '';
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
     * Get canonical URL
     */
    private function get_canonical_url() {
        global $wp;
        
        $current_url = home_url(add_query_arg([], $wp->request));
        
        // Remove pagination from canonical
        $current_url = remove_query_arg('paged', $current_url);
        
        return $current_url;
    }
    
    /**
     * Check if we should noindex this page
     */
    private function should_noindex() {
        // Noindex pages with too many filters
        $active_filters = power_filter()->query_processor->get_active_filters();
        
        if (count($active_filters) > 5) {
            return true;
        }
        
        // Check if any filter has too many values
        foreach ($active_filters as $data) {
            if (count($data['values']) > 10) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Register sitemap rewrite rules
     */
    public function register_sitemap_rewrite() {
        add_rewrite_rule('^pf-sitemap\.xml$', 'index.php?pf_sitemap=1', 'top');
        add_rewrite_tag('%pf_sitemap%', '([^&]+)');
    }
    
    /**
     * Handle sitemap request
     */
    public function handle_sitemap_request() {
        if (!get_query_var('pf_sitemap')) {
            return;
        }
        
        header('Content-Type: application/xml; charset=UTF-8');
        
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?xml-stylesheet type="text/xsl" href="' . esc_url(POWER_FILTER_URL . 'assets/xml/sitemap.xsl') . '"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        
        // Get popular filter combinations
        $urls = $this->get_sitemap_urls();
        
        foreach ($urls as $url_data) {
            echo "\t<url>\n";
            echo "\t\t<loc>" . esc_url($url_data['loc']) . "</loc>\n";
            echo "\t\t<lastmod>" . esc_html($url_data['lastmod']) . "</lastmod>\n";
            echo "\t\t<changefreq>" . esc_html($url_data['changefreq']) . "</changefreq>\n";
            echo "\t\t<priority>" . esc_html($url_data['priority']) . "</priority>\n";
            echo "\t</url>\n";
        }
        
        echo '</urlset>';
        
        exit;
    }
    
    /**
     * Get sitemap URLs
     */
    private function get_sitemap_urls() {
        $urls = [];
        
        // Get all filter sets
        $filter_sets = power_filter()->filter_sets->get_all();
        
        foreach ($filter_sets as $set_id => $filter_set) {
            // Get main taxonomies for this filter set
            foreach ($filter_set['filters'] as $filter_data) {
                if ($filter_data['type'] !== 'taxonomy') {
                    continue;
                }
                
                // Get terms for this taxonomy
                $terms = get_terms([
                    'taxonomy' => $filter_data['source'],
                    'hide_empty' => true,
                    'number' => 100, // Limit to top 100 terms
                    'orderby' => 'count',
                    'order' => 'DESC',
                ]);
                
                if (is_wp_error($terms) || empty($terms)) {
                    continue;
                }
                
                foreach ($terms as $term) {
                    $url = add_query_arg(
                        $filter_data['source'],
                        $term->slug,
                        get_post_type_archive_link($filter_set['post_type'])
                    );
                    
                    $urls[] = [
                        'loc' => $url,
                        'lastmod' => date('Y-m-d'),
                        'changefreq' => 'weekly',
                        'priority' => '0.6',
                    ];
                }
            }
        }
        
        return $urls;
    }
    
    /**
     * Generate SEO-friendly URL slug
     */
    public function generate_seo_url($filter_set, $active_filters) {
        $base_url = get_post_type_archive_link($filter_set['post_type']);
        
        $path_parts = [];
        $query_args = [];
        
        foreach ($active_filters as $data) {
            $filter = $data['filter'];
            $values = $data['values'];
            
            // For single value taxonomy filters, add to path
            if ($filter->type === 'taxonomy' && count($values) === 1) {
                $path_parts[] = sanitize_title($values[0]);
            } else {
                // Add to query args
                $query_args[$filter->get_param_name()] = $values;
            }
        }
        
        // Build URL
        if (!empty($path_parts)) {
            $base_url = trailingslashit($base_url) . implode('/', $path_parts) . '/';
        }
        
        if (!empty($query_args)) {
            $base_url = add_query_arg($query_args, $base_url);
        }
        
        return $base_url;
    }
    
    /**
     * Parse SEO-friendly URL
     */
    public function parse_seo_url($url) {
        // This would parse SEO URLs back to filter parameters
        // Implementation depends on URL structure chosen
        
        return [];
    }
}
