<?php if(!defined('ABSPATH')) exit; ?>
    <?php if (!is_front_page()) : ?></div><!-- .rh-wrap --><?php endif; ?>
</main>

<footer class="rh-footer">
    <div class="rh-wrap">
        <div class="rh-footer-grid">

            <!-- Brand column -->
            <div class="rh-footer-brand">
                <a class="rh-footer-logo" href="<?php echo esc_url(home_url('/')); ?>">
                    <?php
                    $name = get_bloginfo('name');
                    $parts = explode(' ', $name);
                    if (count($parts) > 1) { $last = array_pop($parts); echo esc_html(implode(' ', $parts)).' <span>'.esc_html($last).'</span>'; }
                    else echo esc_html($name);
                    ?>
                </a>
                <p class="rh-footer-tag"><?php echo esc_html(get_bloginfo('description')); ?></p>
                <p class="rh-footer-mini">Independent research. We compare stores on price, trust, shipping, and selection so you buy with confidence.</p>
            </div>

            <!-- Categories column -->
            <div class="rh-footer-col">
                <h4>Categories</h4>
                <ul>
                    <?php
                    $cats = get_categories(array('parent'=>0,'hide_empty'=>0,'number'=>8,'exclude'=>get_cat_ID('Uncategorized')));
                    foreach ($cats as $c) echo '<li><a href="'.esc_url(get_category_link($c->term_id)).'">'.esc_html($c->name).'</a></li>';
                    ?>
                </ul>
            </div>

            <!-- Explore column -->
            <div class="rh-footer-col">
                <h4>Explore</h4>
                <ul>
                    <li><a href="<?php echo esc_url(home_url('/guides/')); ?>">All Guides</a></li>
                    <li><a href="<?php echo esc_url(home_url('/stores/')); ?>">Store Finder</a></li>
                    <li><a href="<?php echo esc_url(home_url('/about-us/')); ?>">About Us</a></li>
                    <li><a href="<?php echo esc_url(home_url('/advertise/')); ?>">Advertise With Us</a></li>
                </ul>
            </div>

            <!-- Company column -->
            <div class="rh-footer-col">
                <h4>Company</h4>
                <ul>
                    <li><a href="<?php echo esc_url(home_url('/contact/')); ?>">Contact</a></li>
                    <li><a href="<?php echo esc_url(home_url('/about-us/')); ?>">How We Rank</a></li>
                    <li><a href="<?php echo esc_url(home_url('/privacy-policy/')); ?>">Privacy Policy</a></li>
                </ul>
            </div>

        </div>

        <div class="rh-footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> <?php bloginfo('name'); ?>. All rights reserved.</p>
            <p class="rh-footer-disc">We independently research and rank online stores. Some links may be sponsored and are clearly labeled; this never affects our editorial ratings.</p>
        </div>
    </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
