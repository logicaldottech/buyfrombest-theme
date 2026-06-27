<?php
/**
 * Author profile page (E-E-A-T): photo, bio, expertise, and their guides.
 */
if(!defined('ABSPATH')) exit; get_header();
$author = get_queried_object();
$aid = $author->ID;
?>
<div class="rh-grid">
  <div class="rh-content" style="max-width:none">
    <nav class="rh-breadcrumb" aria-label="Breadcrumb">
        <a href="<?php echo esc_url(home_url('/')); ?>">Home</a>
        <span>&rsaquo;</span>
        <span class="rh-bc-current"><?php echo esc_html($author->display_name); ?></span>
    </nav>

    <div class="rh-authorpage">
        <?php echo get_avatar($aid, 110, '', $author->display_name, array('class'=>'rh-authorpage-img')); ?>
        <div class="rh-authorpage-body">
            <span class="rh-authorpage-label">Author &amp; reviewer</span>
            <h1><?php echo esc_html($author->display_name); ?></h1>
            <?php if($author->description): ?><p class="rh-authorpage-bio"><?php echo esc_html($author->description); ?></p><?php endif; ?>
            <p class="rh-authorpage-expertise"><strong>Covers:</strong> online shopping, product reviews, powersports, e-bikes, outdoor equipment, generators</p>
        </div>
    </div>

    <h2 class="rh-related-h">Guides by <?php echo esc_html($author->display_name); ?></h2>
    <?php if (have_posts()): ?>
        <div class="rh-archive-grid">
            <?php while(have_posts()): the_post(); ?>
                <a class="rh-arch-card" href="<?php the_permalink(); ?>">
                    <span class="rh-arch-thumb">
                        <?php if(has_post_thumbnail()) the_post_thumbnail('medium_large',array('alt'=>get_the_title(),'loading'=>'lazy'));
                        else echo '<span class="rh-fp-thumb-ph"></span>'; ?>
                    </span>
                    <span class="rh-arch-body">
                        <span class="rh-arch-cat"><?php $cc=get_the_category(); echo $cc?esc_html($cc[0]->name):''; ?></span>
                        <span class="rh-arch-title"><?php the_title(); ?></span>
                        <span class="rh-arch-meta"><?php echo get_the_date(); ?></span>
                    </span>
                </a>
            <?php endwhile; ?>
        </div>
        <div class="rh-meta" style="text-align:center;margin-top:20px"><?php posts_nav_link(); ?></div>
    <?php else: ?>
        <p>No guides yet.</p>
    <?php endif; ?>
  </div>
</div>
<?php get_footer();
