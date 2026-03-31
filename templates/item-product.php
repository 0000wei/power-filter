<?php
/**
 * WooCommerce Product Item Template
 * 
 * @var int $post_id - The product ID
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

$product = wc_get_product($post_id);
if (!$product) {
    return;
}
?>
<article class="pf-result-item pf-product-item">
    <div class="pf-item-thumbnail">
        <a href="<?php the_permalink(); ?>">
            <?php 
            if (has_post_thumbnail()) {
                the_post_thumbnail('woocommerce_thumbnail');
            } else {
                echo wc_placeholder_img('woocommerce_thumbnail');
            }
            ?>
        </a>
        
        <?php if ($product->is_on_sale()) : ?>
            <span class="pf-badge pf-sale-badge"><?php _e('Sale!', 'power-filter'); ?></span>
        <?php endif; ?>
        
        <?php if (!$product->is_in_stock()) : ?>
            <span class="pf-badge pf-out-of-stock-badge"><?php _e('Out of Stock', 'power-filter'); ?></span>
        <?php endif; ?>
    </div>
    
    <div class="pf-item-content">
        <h3 class="pf-item-title">
            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
        </h3>
        
        <?php if ($product->get_rating_count() > 0) : ?>
        <div class="pf-item-rating">
            <?php echo wc_get_rating_html($product->get_average_rating()); ?>
            <span class="pf-rating-count">(<?php echo $product->get_rating_count(); ?>)</span>
        </div>
        <?php endif; ?>
        
        <div class="pf-item-price">
            <?php echo $product->get_price_html(); ?>
        </div>
        
        <?php 
        // Show short description if available
        $short_desc = $product->get_short_description();
        if ($short_desc) : 
        ?>
        <div class="pf-item-excerpt">
            <?php echo wp_trim_words($short_desc, 15); ?>
        </div>
        <?php endif; ?>
        
        <div class="pf-item-actions">
            <?php 
            // Simple product add to cart
            if ($product->is_type('simple') && $product->is_purchasable() && $product->is_in_stock()) {
                echo sprintf(
                    '<a href="%s" data-quantity="1" class="button pf-add-to-cart" data-product_id="%d">%s</a>',
                    esc_url($product->add_to_cart_url()),
                    esc_attr($product->get_id()),
                    esc_html($product->add_to_cart_text())
                );
            } else {
                // Link to product page
                echo sprintf(
                    '<a href="%s" class="button pf-view-product">%s</a>',
                    esc_url(get_permalink()),
                    __('View Product', 'power-filter')
                );
            }
            ?>
        </div>
    </div>
</article>
