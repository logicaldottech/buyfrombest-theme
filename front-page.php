<?php if(!defined('ABSPATH')) exit; get_header(); ?>

<!-- HERO -->
<section class="rh-fp-hero rh-fp-hero--img">
    <div class="rh-fp-hero-grid">
        <div class="rh-fp-hero-inner">
            <span class="rh-fp-eyebrow">Independent · Research-backed · Updated <?php echo date('Y'); ?></span>
            <h1>Find the best website to buy almost anything, compared &amp; ranked.</h1>
            <p>We research the top online stores in each category and rank them on price, trust, shipping, and selection, so you buy from the right place every time.</p>
            <div class="rh-fp-hero-cta">
                <a href="#categories" class="rh-fp-btn">Browse categories</a>
                <a href="<?php echo esc_url(home_url('/about-us/')); ?>" class="rh-fp-btn-ghost">How we rank</a>
            </div>
        </div>
        <div class="rh-fp-hero-img">
            <img src="<?php echo esc_url(get_template_directory_uri()); ?>/assets/img/hero.jpg"
                 alt="Electric dirt bikes, e-bikes, generators and outdoor gear compared" width="1600" height="1600" fetchpriority="high">
        </div>
    </div>
</section>

<!-- TRUST STRIP -->
<section class="rh-fp-trust">
    <div class="rh-fp-trust-item"><strong>4</strong><span>Ranking factors</span></div>
    <div class="rh-fp-trust-item"><strong><?php echo count(get_categories(array('parent'=>0,'hide_empty'=>0))); ?></strong><span>Categories covered</span></div>
    <div class="rh-fp-trust-item"><strong>50+</strong><span>Stores reviewed</span></div>
    <div class="rh-fp-trust-item"><strong>$0</strong><span>Cost to readers</span></div>
</section>

<?php echo do_shortcode('[rh_ad slot="home"]'); ?>

<!-- CATEGORIES -->
<section id="categories">
    <h2 class="rh-fp-h2">Browse by category</h2>
    <p class="rh-fp-sub">Pick a category to see our ranked guide to the best websites for it.</p>
    <div class="rh-fp-cat-grid">
        <?php
        $cats = get_categories(array('parent'=>0,'hide_empty'=>0,'number'=>12,'exclude'=>get_cat_ID('Uncategorized')));
        foreach ($cats as $c) {
            $icon = reviewshub_cat_icon($c->name);
            echo '<a class="rh-fp-cat" href="'.esc_url(get_category_link($c->term_id)).'">';
            echo '<span class="rh-fp-cat-ico">'.$icon.'</span>';
            echo '<span class="rh-fp-cat-name">'.esc_html($c->name).'</span>';
            echo '<span class="rh-fp-cat-meta">'.(int)$c->count.' guides <span class="rh-arrow">&rsaquo;</span></span>';
            echo '</a>';
        }
        ?>
    </div>
</section>

<!-- FEATURED PARTNERS (sponsored) -->
<?php
$fp_sponsor = function_exists('rh_get_top_sponsor') ? rh_get_top_sponsor(0) : null;
if ($fp_sponsor) : ?>
<section>
    <h2 class="rh-fp-h2">Featured partner</h2>
    <p class="rh-fp-sub">A trusted store we are proud to spotlight.</p>
    <?php echo rh_render_spotlight($fp_sponsor); ?>
</section>
<?php endif; ?>

<!-- FEATURED GUIDES -->
<?php
$latest = new WP_Query(array('posts_per_page'=>6,'ignore_sticky_posts'=>true));
if ($latest->have_posts()) : ?>
<section>
    <h2 class="rh-fp-h2">Latest buying guides</h2>
    <p class="rh-fp-sub">Fresh comparisons of the best websites to buy from.</p>
    <div class="rh-fp-posts">
        <?php while($latest->have_posts()): $latest->the_post(); ?>
            <a class="rh-fp-post" href="<?php the_permalink(); ?>">
                <span class="rh-fp-post-thumb">
                    <?php if (has_post_thumbnail()) {
                        the_post_thumbnail('medium_large', array('alt'=>get_the_title(), 'loading'=>'lazy'));
                    } else { echo '<span class="rh-fp-thumb-ph"></span>'; } ?>
                </span>
                <span class="rh-fp-post-body">
                    <span class="rh-fp-post-cat"><?php $cc=get_the_category(); echo $cc? esc_html($cc[0]->name):''; ?></span>
                    <span class="rh-fp-post-title"><?php the_title(); ?></span>
                    <span class="rh-fp-post-ex"><?php echo esc_html(wp_trim_words(get_the_excerpt(),16)); ?></span>
                </span>
            </a>
        <?php endwhile; wp_reset_postdata(); ?>
    </div>
    <div class="rh-fp-viewall">
        <a href="<?php echo esc_url(home_url('/guides/')); ?>" class="rh-fp-viewall-btn">View all guides</a>
    </div>
</section>
<?php else: ?>
<section>
    <h2 class="rh-fp-h2">Latest buying guides</h2>
    <p class="rh-fp-sub">First guides are being published now, check back shortly.</p>
</section>
<?php endif; ?>

<!-- FEATURE BANDS (with images) -->
<section class="rh-fp-feat">
    <div class="rh-fp-feat-row">
        <div class="rh-fp-feat-img">
            <img src="<?php echo esc_url(get_template_directory_uri()); ?>/assets/img/feature-rides.jpg"
                 alt="Electric dirt bike and e-bike compared side by side" width="800" height="800" loading="lazy">
        </div>
        <div class="rh-fp-feat-txt">
            <span class="rh-fp-eyebrow">Rides &amp; mobility</span>
            <h3>Dirt bikes, e-bikes &amp; powersports</h3>
            <p>From beginner dirt bikes to commuter e-bikes and ATVs, we compare the most trusted online stores on price, financing, shipping, and real customer reviews so you don't overpay or get burned.</p>
            <a href="<?php echo esc_url(get_category_link(get_cat_ID('E-Bikes &amp; E-Mobility')?:get_cat_ID('E-Bikes & E-Mobility'))); ?>" class="rh-fp-textlink">Explore ride guides &rsaquo;</a>
        </div>
    </div>
    <div class="rh-fp-feat-row rh-fp-feat-row--rev">
        <div class="rh-fp-feat-img">
            <img src="<?php echo esc_url(get_template_directory_uri()); ?>/assets/img/feature-power.jpg"
                 alt="Portable power station, cooler and solar panel for camping" width="800" height="800" loading="lazy">
        </div>
        <div class="rh-fp-feat-txt">
            <span class="rh-fp-eyebrow">Power &amp; outdoors</span>
            <h3>Generators, power stations &amp; camping gear</h3>
            <p>Power outages, job sites, and overlanding trips: we rank the best websites for generators, portable power stations, and camping gear by reliability, warranty, and delivery.</p>
            <a href="<?php echo esc_url(get_category_link(get_cat_ID('Generators & Power'))); ?>" class="rh-fp-textlink">Explore power guides &rsaquo;</a>
        </div>
    </div>
</section>

<!-- HOW WE RANK -->
<section class="rh-fp-how">
    <h2 class="rh-fp-h2">How we rank websites</h2>
    <div class="rh-fp-how-grid">
        <div><span class="rh-how-ico"><?php echo reviewshub_icon('tag'); ?></span><strong>Price &amp; deals</strong><p>Real pricing, discounts, and financing options compared across stores.</p></div>
        <div><span class="rh-how-ico"><?php echo reviewshub_icon('shield'); ?></span><strong>Trust &amp; reviews</strong><p>Customer ratings, return policy, warranty, and how established the store is.</p></div>
        <div><span class="rh-how-ico"><?php echo reviewshub_icon('truck'); ?></span><strong>Shipping</strong><p>Delivery speed, cost, free-shipping thresholds, and coverage.</p></div>
        <div><span class="rh-how-ico"><?php echo reviewshub_icon('box'); ?></span><strong>Selection</strong><p>Range of brands, models, and stock so you actually find what you want.</p></div>
    </div>
</section>

<?php echo do_shortcode('[rh_ad slot="home"]'); ?>

<?php get_footer(); ?>
