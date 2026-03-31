<?php
/**
 * Post Item Template
 * 
 * @var int $post_id - The post ID
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>
<article class="pf-result-item pf-post-item">
    <?php if (has_post_thumbnail()) : ?>
    <div class="pf-item-thumbnail">
        <a href="<?php the_permalink(); ?>">
            <?php the_post_thumbnail('medium'); ?>
        </a>
    </div>
    <?php endif; ?>
    
    <div class="pf-item-content">
        <div class="pf-item-meta">
            <span class="pf-item-date">
                <?php echo get_the_date(); ?>
            </span>
            <span class="pf-item-author">
                <?php _e('by', 'power-filter'); ?> <?php the_author(); ?>
            </span>
            <?php 
            // Show categories
            $categories = get_the_category();
            if (!empty($categories)) : 
            ?>
            <span class="pf-item-category">
                <?php echo esc_html($categories[0]->name); ?>
            </span>
            <?php endif; ?>
        </div>
        
        <h3 class="pf-item-title">
            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
        </h3>
        
        <div class="pf-item-excerpt">
            <?php echo get_the_excerpt(); ?>
        </div>
        
        <div class="pf-item-footer">
            <a href="<?php the_permalink(); ?>" class="pf-read-more">
                <?php _e('Read More', 'power-filter'); ?> →
            </a>
        </div>
    </div>
</article>
