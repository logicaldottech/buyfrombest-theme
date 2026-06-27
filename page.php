<?php if(!defined('ABSPATH')) exit; get_header(); ?>
<div class="rh-grid">
    <div class="rh-content">
        <?php while (have_posts()) : the_post(); ?>
            <article <?php post_class(); ?>>
                <h1><?php the_title(); ?></h1>
                <div class="rh-entry"><?php the_content(); ?></div>
            </article>
        <?php endwhile; ?>
    </div>
    <?php get_sidebar(); ?>
</div>
<?php get_footer(); ?>
