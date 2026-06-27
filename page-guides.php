<?php
/**
 * Template Name: All Guides
 * Lists every published buying guide with featured images.
 */
if(!defined('ABSPATH')) exit; get_header();
$paged = max(1, get_query_var('paged'), get_query_var('page'));
$q = new WP_Query(array(
    'post_type'=>'post','post_status'=>'publish',
    'posts_per_page'=>24,'paged'=>$paged,'ignore_sticky_posts'=>true,
));
?>
<div class="rh-grid">
  <div class="rh-content" style="max-width:none">
    <nav class="rh-breadcrumb" aria-label="Breadcrumb">
        <a href="<?php echo esc_url(home_url('/')); ?>">Home</a>
        <span>&rsaquo;</span>
        <span class="rh-bc-current">All Guides</span>
    </nav>
    <h1>All buying guides</h1>
    <div class="rh-meta">Every ranked guide to the best websites to buy gear online, compared on price, trust, shipping, and selection.</div>

    <?php echo do_shortcode('[rh_ad slot="guides-top"]'); ?>

    <?php if ($q->have_posts()) : ?>
        <div class="rh-archive-grid">
            <?php while ($q->have_posts()) : $q->the_post(); ?>
                <a class="rh-arch-card" href="<?php the_permalink(); ?>">
                    <span class="rh-arch-thumb">
                        <?php if (has_post_thumbnail()) {
                            the_post_thumbnail('medium_large', array('alt'=>get_the_title(),'loading'=>'lazy'));
                        } else { echo '<span class="rh-fp-thumb-ph"></span>'; } ?>
                    </span>
                    <span class="rh-arch-body">
                        <span class="rh-arch-cat"><?php $cc=get_the_category(); echo $cc? esc_html($cc[0]->name):''; ?></span>
                        <span class="rh-arch-title"><?php the_title(); ?></span>
                        <span class="rh-arch-ex"><?php echo esc_html(wp_trim_words(get_the_excerpt(),18)); ?></span>
                    </span>
                </a>
            <?php endwhile; ?>
        </div>
        <div class="rh-meta" style="text-align:center;margin-top:20px">
            <?php echo paginate_links(array('total'=>$q->max_num_pages,'current'=>$paged)); ?>
        </div>
    <?php else : ?>
        <p>Guides are being published now, check back shortly.</p>
    <?php endif; wp_reset_postdata(); ?>
  </div>
</div>
<?php get_footer();
