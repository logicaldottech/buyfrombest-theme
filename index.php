<?php if(!defined('ABSPATH')) exit; get_header(); ?>

<?php if (is_home() && !is_paged()) : ?>
    <section class="rh-hero">
        <h1><?php bloginfo('name'); ?></h1>
        <p><?php bloginfo('description'); ?></p>
    </section>

    <div class="rh-section-title">Browse by category</div>
    <?php
    // Category cards
    $cats = get_categories(array('parent'=>0,'hide_empty'=>0,'number'=>8));
    if ($cats) : ?>
        <div class="rh-cards">
            <?php foreach ($cats as $c) : ?>
                <a class="rh-card" href="<?php echo esc_url(get_category_link($c->term_id)); ?>">
                    <h3><?php echo esc_html($c->name); ?></h3>
                    <p><?php echo (int)$c->count; ?> guides, best websites compared</p>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php echo do_shortcode('[rh_ad slot="archive-top"]'); ?>
<?php endif; ?>

<div class="rh-grid">
    <div class="rh-content">
        <?php if (have_posts()) : ?>
            <?php if (is_category()) : ?>
                <h1><?php single_cat_title(); ?></h1>
                <?php if (category_description()) echo '<div class="rh-meta">'.category_description().'</div>'; ?>
            <?php elseif (!is_home()) : ?>
                <h1><?php the_archive_title(); ?></h1>
            <?php else : ?>
                <h2>Latest Guides</h2>
            <?php endif; ?>

            <ul class="rh-postlist">
                <?php while (have_posts()) : the_post(); ?>
                    <li>
                        <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                        <div class="rh-meta"><?php echo get_the_date(); ?> &middot; <?php the_category(', '); ?></div>
                        <p class="rh-excerpt"><?php echo esc_html(get_the_excerpt()); ?></p>
                    </li>
                <?php endwhile; ?>
            </ul>

            <div class="rh-meta"><?php posts_nav_link(); ?></div>
        <?php else : ?>
            <h1>Nothing here yet</h1>
            <p>Content coming soon. Check back shortly.</p>
        <?php endif; ?>
    </div>

    <?php get_sidebar(); ?>
</div>

<?php get_footer(); ?>
