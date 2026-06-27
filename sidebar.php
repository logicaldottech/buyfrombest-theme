<?php if(!defined('ABSPATH')) exit; ?>
<aside class="rh-sidebar">

    <!-- Store Finder CTA -->
    <div class="rh-side-cta">
        <span class="rh-side-cta-ico"><?php echo reviewshub_icon('compass'); ?></span>
        <h3>Find the best store</h3>
        <p>Search, filter, and compare 100+ stores in our interactive directory.</p>
        <a href="<?php echo esc_url(home_url('/stores/')); ?>" class="rh-side-cta-btn">Open Store Finder</a>
    </div>

    <?php echo do_shortcode('[rh_ad slot="sidebar"]'); ?>

    <!-- Categories -->
    <div class="rh-widget">
        <h3 class="rh-widget-title">Browse categories</h3>
        <ul class="rh-side-cats">
            <?php
            $cats = get_categories(array('parent'=>0,'hide_empty'=>0,'exclude'=>get_cat_ID('Uncategorized'),'number'=>8));
            foreach ($cats as $c){
                echo '<li><a href="'.esc_url(get_category_link($c->term_id)).'">';
                echo '<span class="rh-side-cat-ico">'.reviewshub_cat_icon($c->name).'</span>';
                echo '<span class="rh-side-cat-name">'.esc_html($c->name).'</span>';
                echo '<span class="rh-side-cat-count">'.(int)$c->count.'</span>';
                echo '</a></li>';
            }
            ?>
        </ul>
    </div>

    <!-- Latest guides with thumbnails -->
    <div class="rh-widget">
        <h3 class="rh-widget-title">Latest guides</h3>
        <ul class="rh-side-posts">
            <?php
            $recent = new WP_Query(array('posts_per_page'=>5,'ignore_sticky_posts'=>true,'post__not_in'=>array(get_the_ID())));
            while($recent->have_posts()){ $recent->the_post(); ?>
                <li>
                    <a href="<?php echo esc_url(get_permalink()); ?>">
                        <span class="rh-side-thumb">
                            <?php if (has_post_thumbnail()) the_post_thumbnail('thumbnail',array('alt'=>get_the_title(),'loading'=>'lazy'));
                            else echo '<span class="rh-side-thumb-ph"></span>'; ?>
                        </span>
                        <span class="rh-side-post-body">
                            <span class="rh-side-post-title"><?php echo esc_html(wp_trim_words(get_the_title(),9)); ?></span>
                            <span class="rh-side-post-date"><?php echo get_the_date(); ?></span>
                        </span>
                    </a>
                </li>
            <?php }
            wp_reset_postdata();
            ?>
        </ul>
    </div>

    <?php if (is_active_sidebar('sidebar-1')) dynamic_sidebar('sidebar-1'); ?>
</aside>
