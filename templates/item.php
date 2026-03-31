<?php
/**
 * Default Result Item Template
 * 
 * @var int $post_id - The post ID
 * @var string $post_type - The post type
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>
<article class="pf-result-item">
    <?php if (has_post_thumbnail()) : ?>
    <div class="pf-item-thumbnail">
        <a href="<?php the_permalink(); ?>">
            <?php the_post_thumbnail('medium'); ?>
        </a>
    </div>
    <?php endif; ?>
    
    <div class="pf-item-content">
        <h3 class="pf-item-title">
            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
        </h3>
        
        <div class="pf-item-meta">
            <span class="pf-item-date">
                <?php echo get_the_date(); ?>
            </span>
            <span class="pf-item-author">
                <?php echo get_the_author(); ?>
            </span>
        </div>
        
        <div class="pf-item-excerpt">
            <?php the_excerpt(); ?>
        </div>
        
        <?php if (class_exists('WooCommerce') && get_post_type() === 'product') : 
            $product = wc_get_product(get_the_ID());
        ?>
        <div class="pf-item-price">
            <?php echo $product->get_price_html(); ?>
        </div>
        
        <?php if ($product->get_average_rating() > 0) : ?>
        <div class="pf-item-rating">
            <?php echo wc_get_rating_html($product->get_average_rating()); ?>
            <span class="pf-rating-count">(<?php echo $product->get_rating_count(); ?>)</span>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</article>
