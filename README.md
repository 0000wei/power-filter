# Power Filter

**Advanced filtering solution for WordPress and WooCommerce**

Power Filter is a powerful WordPress plugin that provides everything you need to filter any content by any criteria. Inspired by Filter Everything PRO, this plugin offers comprehensive filtering capabilities for your WordPress site.

## Features

### Core Filtering Features
- ✅ Filter any post type (posts, pages, WooCommerce products, custom post types)
- ✅ Unlimited filter sets
- ✅ Filter by taxonomies (categories, tags, custom taxonomies)
- ✅ Filter by custom fields (including ACF fields)
- ✅ Filter by date, author, and search keywords
- ✅ WooCommerce-specific filters (price, rating, stock status)

### Filter Display Options
- ✅ Checkboxes
- ✅ Radio buttons
- ✅ Dropdowns (select/multi-select)
- ✅ Labels/Tags
- ✅ Color swatches
- ✅ Image swatches
- ✅ Range sliders
- ✅ Range inputs
- ✅ Date range pickers
- ✅ Star ratings

### User Experience
- ✅ AJAX filtering (instant results without page reload)
- ✅ Multiple submission modes (auto or button click)
- ✅ Active filter chips (breadcrumbs)
- ✅ Built-in search box
- ✅ Sorting widget
- ✅ Horizontal or vertical layouts
- ✅ Mobile-friendly with popup/drawer modes

### SEO Features
- ✅ SEO-friendly filter URLs
- ✅ Custom page titles for filter pages
- ✅ Meta descriptions
- ✅ XML sitemap for filter pages
- ✅ Canonical URLs

### Developer Features
- ✅ Shortcodes for easy integration
- ✅ Widget support
- ✅ Hooks and filters for customization
- ✅ Import/Export filter sets
- ✅ Duplicate filter sets

## Installation

### Manual Installation
1. Download the plugin zip file
2. Go to WordPress Admin > Plugins > Add New
3. Click "Upload Plugin" and select the zip file
4. Activate the plugin

### Via FTP
1. Upload the `power-filter` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress

## Usage

### Creating a Filter Set
1. Go to **Filter Sets > Add New**
2. Enter a title for your filter set
3. Select the post type to filter
4. Add filters using the "Add Filter" button
5. Configure each filter (type, source, view type, options)
6. Configure display settings
7. Save the filter set

### Displaying Filters

#### Using Shortcodes
```
// Display filters
[power_filter set_id="123"]

// Display results
[power_filter_results set_id="123"]

// Display sorting
[power_filter_sorting set_id="123"]

// Display active filter chips
[power_filter_chips set_id="123"]
```

#### Using Widgets
1. Go to **Appearance > Widgets**
2. Drag "Power Filter" widget to your sidebar
3. Select the filter set and configure options

### Supported Filter Types

| Type | Description |
|------|-------------|
| Taxonomy | Filter by categories, tags, or any custom taxonomy |
| Custom Field | Filter by post meta/ACF fields |
| Date | Filter by date ranges |
| Author | Filter by post author |
| Search | Keyword search |
| Sort | Sorting options |

### View Types

| View | Best For |
|------|----------|
| Checkboxes | Multiple selections (categories, tags) |
| Radio Buttons | Single selection (sort order) |
| Dropdown | Space-saving, many options |
| Labels/Tags | Visual selection, few options |
| Color Swatches | Colors |
| Image Swatches | Images/patterns |
| Range Slider | Prices, numeric ranges |
| Rating | Star ratings |

## WooCommerce Integration

Power Filter works seamlessly with WooCommerce:

- **Price filter** - Built-in price range filtering
- **Rating filter** - Filter by star ratings
- **Stock status** - Show in-stock/out-of-stock
- **Product attributes** - Filter by any WooCommerce attribute
- **Variation filtering** - Filter by product variation values

## Developer Hooks

### Actions
```php
// Before filter is applied
do_action('pf_before_filter', $set_id, $filters);

// After filter is applied
do_action('pf_after_filter', $set_id, $query);
```

### Filters
```php
// Modify filter types
add_filter('pf_filter_types', function($types) {
    $types['custom'] = 'Custom Filter';
    return $types;
});

// Modify query arguments
add_filter('pf_query_args', function($args, $set_id) {
    // Customize query
    return $args;
}, 10, 2);
```

## Frequently Asked Questions

### Can I filter custom post types?
Yes! Power Filter supports any public post type, including custom post types.

### Does it work with page builders?
Yes, you can use shortcodes with Elementor, Divi, WPBakery, and other page builders.

### Is it compatible with WooCommerce?
Yes, Power Filter has built-in WooCommerce support with special features for products.

### Can I customize the appearance?
Yes, you can customize CSS or use template overrides in your theme.

## Changelog

### 1.0.0
- Initial release
- Core filtering functionality
- WooCommerce integration
- SEO features
- Mobile support

## Credits

Developed based on the feature set of Filter Everything PRO.

## License

GPL v2 or later
