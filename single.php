<?php if(!defined('ABSPATH')) exit; get_header(); ?>
<div class="rh-grid">
    <div class="rh-content">
        <?php while (have_posts()) : the_post(); ?>
            <article <?php post_class(); ?>>
                <nav class="rh-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo esc_url(home_url('/')); ?>">Home</a>
                    <?php $cc = get_the_category(); if ($cc): ?>
                        <span>&rsaquo;</span>
                        <a href="<?php echo esc_url(get_category_link($cc[0]->term_id)); ?>"><?php echo esc_html($cc[0]->name); ?></a>
                    <?php endif; ?>
                    <span>&rsaquo;</span>
                    <span class="rh-bc-current"><?php the_title(); ?></span>
                </nav>
                <h1><?php the_title(); ?></h1>

                <div class="rh-byline">
                    <?php echo get_avatar(get_the_author_meta('ID'), 44, '', get_the_author(), array('class'=>'rh-byline-img')); ?>
                    <div class="rh-byline-txt">
                        <span class="rh-byline-name">By <a href="<?php echo esc_url(get_author_posts_url(get_the_author_meta('ID'))); ?>"><?php the_author(); ?></a></span>
                        <span class="rh-byline-date">Updated <?php echo get_the_modified_date(); ?> &middot; <?php echo max(1,(int)round(str_word_count(wp_strip_all_tags(get_the_content()))/200)); ?> min read</span>
                    </div>
                </div>

                <?php if (has_post_thumbnail()) : ?>
                    <figure class="rh-featured">
                        <?php the_post_thumbnail('large', array('alt'=>get_the_title())); ?>
                    </figure>
                <?php endif; ?>

                <?php
                // Auto sponsored spotlight at the top of the article (if a sponsor exists for this category)
                if (function_exists('rh_sc_sponsored')) echo do_shortcode('[rh_sponsored]');
                ?>

                <div class="rh-entry"><?php the_content(); ?></div>

                <?php
                // tags
                $tags = get_the_tags();
                if ($tags) {
                    echo '<div class="rh-tags"><span class="rh-tags-label">Tags:</span> ';
                    foreach ($tags as $t) echo '<a class="rh-tag" href="'.esc_url(get_tag_link($t->term_id)).'">'.esc_html($t->name).'</a>';
                    echo '</div>';
                }
                ?>

                <?php echo rh_author_box(); ?>

                <?php
                // Related guides (same category, internal linking + dwell time)
                $cats = get_the_category();
                if ($cats){
                    $rel = new WP_Query(array(
                        'post_type'=>'post','posts_per_page'=>3,
                        'post__not_in'=>array(get_the_ID()),
                        'cat'=>$cats[0]->term_id,'ignore_sticky_posts'=>true,
                        'orderby'=>'rand',
                    ));
                    // fallback: if not enough in category, fill from latest
                    if ($rel->found_posts < 3){
                        $rel = new WP_Query(array('post_type'=>'post','posts_per_page'=>3,'post__not_in'=>array(get_the_ID()),'ignore_sticky_posts'=>true));
                    }
                    if ($rel->have_posts()){ ?>
                        <section class="rh-related">
                            <h2 class="rh-related-h">Related buying guides</h2>
                            <div class="rh-related-grid">
                                <?php while($rel->have_posts()): $rel->the_post(); ?>
                                    <a class="rh-related-card" href="<?php the_permalink(); ?>">
                                        <span class="rh-related-thumb">
                                            <?php if(has_post_thumbnail()) the_post_thumbnail('medium',array('alt'=>get_the_title(),'loading'=>'lazy'));
                                            else echo '<span class="rh-fp-thumb-ph"></span>'; ?>
                                        </span>
                                        <span class="rh-related-title"><?php echo esc_html(wp_trim_words(get_the_title(),10)); ?></span>
                                    </a>
                                <?php endwhile; ?>
                            </div>
                        </section>
                    <?php }
                    wp_reset_postdata();
                }
                ?>

                <?php
                // Reader reviews section
                $agg = function_exists('rh_post_aggregate_rating') ? rh_post_aggregate_rating(get_the_ID()) : null;
                ?>
                <section class="rh-reviews-section">
                    <h2>Reader reviews<?php if($agg): ?> <span class="rh-reviews-agg"><?php echo esc_html($agg['value']); ?> out of 5 (<?php echo (int)$agg['count']; ?> reviews)</span><?php endif; ?></h2>
                    <?php
                    if (comments_open() || get_comments_number()) comments_template();
                    ?>
                </section>
            </article>
        <?php endwhile; ?>
    </div>
    <?php get_sidebar(); ?>
</div>
<?php get_footer(); ?>
