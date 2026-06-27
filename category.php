<?php if(!defined('ABSPATH')) exit; get_header(); ?>
<div class="rh-grid">
    <div class="rh-content">
        <nav class="rh-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url(home_url('/')); ?>">Home</a>
            <span>&rsaquo;</span>
            <span class="rh-bc-current"><?php single_cat_title(); ?></span>
        </nav>

        <h1>Best Websites in <?php single_cat_title(); ?></h1>
        <?php $desc = category_description(); ?>
        <div class="rh-meta">
            <?php if ($desc) echo wp_kses_post($desc);
            else echo 'Our ranked guides to the best websites to buy '.esc_html(strtolower(single_cat_title('',false))).', compared on price, trust, shipping, and selection.'; ?>
        </div>

        <?php echo do_shortcode('[rh_ad slot="category-top"]'); ?>

        <?php if (have_posts()) : ?>
            <div class="rh-archive-grid">
                <?php while (have_posts()) : the_post(); ?>
                    <a class="rh-arch-card" href="<?php the_permalink(); ?>">
                        <span class="rh-arch-thumb">
                            <?php if (has_post_thumbnail()) {
                                the_post_thumbnail('medium_large', array('alt'=>get_the_title(),'loading'=>'lazy'));
                            } else { echo '<span class="rh-fp-thumb-ph"></span>'; } ?>
                        </span>
                        <span class="rh-arch-body">
                            <span class="rh-arch-title"><?php the_title(); ?></span>
                            <span class="rh-arch-meta"><?php echo get_the_date(); ?></span>
                            <span class="rh-arch-ex"><?php echo esc_html(wp_trim_words(get_the_excerpt(),20)); ?></span>
                        </span>
                    </a>
                <?php endwhile; ?>
            </div>
            <div class="rh-meta"><?php posts_nav_link(); ?></div>
        <?php else : ?>
            <p>Guides for this category are being published now, check back shortly.</p>
            <?php
            // show subcategories if any
            $cat = get_queried_object();
            $subs = get_categories(array('parent'=>$cat->term_id,'hide_empty'=>0));
            if ($subs): echo '<h3>Topics in this category</h3><ul>';
                foreach($subs as $s) echo '<li><a href="'.esc_url(get_category_link($s->term_id)).'">'.esc_html($s->name).'</a></li>';
                echo '</ul>';
            endif;
            ?>
        <?php endif; ?>
    </div>
    <?php get_sidebar(); ?>
</div>
<?php get_footer(); ?>
