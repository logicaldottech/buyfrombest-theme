<?php if(!defined('ABSPATH')) exit; ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<header class="rh-header">
    <div class="rh-header-inner">
        <a class="rh-logo" href="<?php echo esc_url(home_url('/')); ?>">
            <?php
            $name = get_bloginfo('name');
            // split last word to color it
            $parts = explode(' ', $name);
            if (count($parts) > 1) {
                $last = array_pop($parts);
                echo esc_html(implode(' ', $parts)).' <span>'.esc_html($last).'</span>';
            } else { echo esc_html($name); }
            ?>
        </a>
        <nav class="rh-nav">
            <ul>
                <li><a href="<?php echo esc_url(home_url('/')); ?>">Home</a></li>
                <li><a href="<?php echo esc_url(home_url('/stores/')); ?>">Store Finder</a></li>
                <?php
                // Top categories: show first 3 inline, rest under "More"
                $cats = get_categories(array(
                    'parent'=>0,'hide_empty'=>0,'orderby'=>'term_id','order'=>'ASC',
                    'exclude'=>get_cat_ID('Uncategorized')
                ));
                $inline = array_slice($cats, 0, 3);
                $rest   = array_slice($cats, 3);
                foreach ($inline as $c) {
                    echo '<li><a href="'.esc_url(get_category_link($c->term_id)).'">'.esc_html($c->name).'</a></li>';
                }
                if ($rest) {
                    echo '<li class="rh-more"><a href="#" class="rh-more-toggle">More &rsaquo;</a><ul class="rh-more-menu">';
                    foreach ($rest as $c) {
                        echo '<li><a href="'.esc_url(get_category_link($c->term_id)).'">'.esc_html($c->name).'</a></li>';
                    }
                    echo '</ul></li>';
                }
                ?>
            </ul>
        </nav>
        <button class="rh-menu-toggle" aria-label="Menu">&#9776;</button>
    </div>
</header>
<div class="rh-accentbar"></div>
<main class="rh-main">
    <?php if (!is_front_page()) : ?><div class="rh-wrap"><?php endif; ?>
