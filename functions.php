<?php
/**
 * Reviews Hub theme functions
 */

if (!defined('ABSPATH')) exit;

/* ---- Includes ---- */
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/geo-schema.php';
require_once get_template_directory() . '/inc/store-cpt.php';
require_once get_template_directory() . '/inc/store-sync.php';
require_once get_template_directory() . '/inc/store-rest.php';
require_once get_template_directory() . '/inc/reviews.php';

/* ---- Custom author avatars (use uploaded photo instead of Gravatar) ---- */
function rh_avatar_url($url, $id_or_email, $args){
    $user = false;
    if (is_numeric($id_or_email)) $user = get_user_by('id', (int)$id_or_email);
    elseif (is_object($id_or_email) && !empty($id_or_email->user_id)) $user = get_user_by('id', (int)$id_or_email->user_id);
    elseif (is_string($id_or_email)) $user = get_user_by('email', $id_or_email);
    if ($user) {
        $file = get_user_meta($user->ID, 'rh_avatar', true);
        if ($file) return content_url('/uploads/authors/'.$file);
    }
    return $url;
}
add_filter('get_avatar_url', 'rh_avatar_url', 10, 3);

/* ---- Strip em/en dashes from displayed content (no AI-style dashes) ---- */
function rh_strip_dashes($content){
    // Build dash characters by codepoint so the source file stays dash-free
    $em = json_decode('"—"');  // em dash
    $en = json_decode('"–"');  // en dash
    $fig= json_decode('"‒"');  // figure dash
    $hor= json_decode('"―"');  // horizontal bar
    $content = str_replace(' '.$em.' ', ', ', $content);
    $content = str_replace(' '.$en.' ', ', ', $content);
    $content = str_replace($em, ', ', $content);   // any stray em dash
    $content = str_replace($en, '-', $content);    // en dash (ranges) -> hyphen
    $content = str_replace($fig, '-', $content);
    $content = str_replace($hor, '-', $content);
    // tidy doubled punctuation that can result
    $content = preg_replace('/,\s*,/', ',', $content);
    $content = str_replace(' ,', ',', $content);
    return $content;
}
add_filter('the_content', 'rh_strip_dashes', 9);
add_filter('the_title', 'rh_strip_dashes', 9);
add_filter('the_excerpt', 'rh_strip_dashes', 9);

/* ---- Author byline box (photo + name + bio) ---- */
function rh_author_box($author_id = null){
    if (!$author_id) $author_id = get_the_author_meta('ID');
    $name = get_the_author_meta('display_name', $author_id);
    $bio  = get_the_author_meta('description', $author_id);
    $url  = get_author_posts_url($author_id);
    $av   = get_avatar($author_id, 96, '', $name, array('class'=>'rh-author-img'));
    $h  = '<div class="rh-authorbox">';
    $h .= '<div class="rh-author-av">'.$av.'</div>';
    $h .= '<div class="rh-author-meta">';
    $h .= '<span class="rh-author-label">Written by</span>';
    $h .= '<a class="rh-author-name" href="'.esc_url($url).'">'.esc_html($name).'</a>';
    if ($bio) $h .= '<p class="rh-author-bio">'.esc_html($bio).'</p>';
    $h .= '</div></div>';
    return $h;
}

/* ---- Theme setup ---- */
function reviewshub_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('automatic-feed-links');
    add_theme_support('html5', array('search-form','comment-form','comment-list','gallery','caption','style','script'));
    register_nav_menus(array(
        'primary' => 'Primary Menu',
        'footer'  => 'Footer Menu',
    ));
}
add_action('after_setup_theme', 'reviewshub_setup');

/* ---- Assets ---- */
function reviewshub_assets() {
    // Google Fonts: Poppins (headings) + Inter (body text)
    wp_enqueue_style(
        'reviewshub-fonts',
        'https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap',
        array(), null
    );
    wp_enqueue_style('reviewshub-style', get_stylesheet_uri(), array("reviewshub-fonts"), "2.9");

    // global page loader + image skeletons (all pages)
    wp_enqueue_script('reviewshub-loader', get_template_directory_uri().'/assets/js/loader.js', array(), '1.0', true);

    // Store finder: Leaflet + stores.js only on the directory page / store pages
    if (is_page_template('page-stores.php') || is_singular('store')) {
        wp_enqueue_style('leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', array(), '1.9.4');
        wp_enqueue_script('leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', true);
        wp_enqueue_script('reviewshub-stores', get_template_directory_uri().'/assets/js/stores.js', array(), '1.2b', true);
    }
}
add_action('wp_enqueue_scripts', 'reviewshub_assets');

/* preconnect for faster font load */
function reviewshub_preconnect($urls, $relation_type){
    if ('preconnect' === $relation_type) {
        $urls[] = array('href'=>'https://fonts.gstatic.com','crossorigin');
    }
    return $urls;
}
add_filter('wp_resource_hints', 'reviewshub_preconnect', 10, 2);

/* ---- Sidebar ---- */
function reviewshub_widgets() {
    register_sidebar(array(
        'name'          => 'Sidebar',
        'id'            => 'sidebar-1',
        'before_widget' => '<div class="widget">',
        'after_widget'  => '</div>',
        'before_title'  => '<h3 class="widget-title">',
        'after_title'   => '</h3>',
    ));
}
add_action('widgets_init', 'reviewshub_widgets');

/* ---- Excerpt length ---- */
function reviewshub_excerpt_length($l){ return 28; }
add_filter('excerpt_length', 'reviewshub_excerpt_length');

/* =====================================================================
 *  SVG ICONS (clean line icons, no emojis)
 * ===================================================================== */
function reviewshub_icon($name){
    $s = '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
    $paths = array(
        'bike'   => '<circle cx="5.5" cy="17.5" r="3.5"/><circle cx="18.5" cy="17.5" r="3.5"/><path d="M15 6a1 1 0 100-2 1 1 0 000 2zM12 17.5V14l-3-3 4-3 2 3h2"/>',
        'flag'   => '<path d="M4 21V4M4 4h11l-1.5 3L15 10H4"/>',
        'plug'   => '<path d="M9 2v6M15 2v6M6 8h12v3a6 6 0 01-12 0V8zM12 17v5"/>',
        'leaf'   => '<path d="M11 20A7 7 0 014 13c0-5 5-9 13-9 0 8-4 13-9 13zM4 20c2-4 5-6 9-7"/>',
        'spray'  => '<path d="M9 3h3v4H9zM12 5h3M12 8h3M9 7h3v13H9zM6 11h2M6 14h2"/>',
        'truck'  => '<path d="M2 6h11v9H2zM13 9h4l3 3v3h-7zM6.5 18.5a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM17.5 18.5a1.5 1.5 0 100-3 1.5 1.5 0 000 3z"/>',
        'tent'   => '<path d="M12 4L3 20h18L12 4zM12 4v16"/>',
        'compass'=> '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
        'tag'    => '<path d="M3 12l9-9 9 9-9 9-9-9z"/><circle cx="9" cy="9" r="1.3"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-4 8-8 9-4-1-8-4-8-9V6l8-3z"/><path d="M9 12l2 2 4-4"/>',
        'box'    => '<path d="M21 8l-9-5-9 5 9 5 9-5zM3 8v8l9 5 9-5V8M12 13v8"/>',
    );
    $p = isset($paths[$name]) ? $paths[$name] : $paths['compass'];
    return $s.$p.'</svg>';
}

/* map a category name to an icon */
function reviewshub_cat_icon($name){
    $map = array(
        'Dirt'=>'bike', 'E-Bike'=>'bike', 'Powersports'=>'flag', 'Off-Road'=>'flag',
        'Generator'=>'plug', 'Power'=>'plug', 'Lawn'=>'leaf', 'Outdoor'=>'leaf',
        'Industrial'=>'spray', 'Cleanup'=>'spray', 'Hauling'=>'truck', 'Towing'=>'truck',
        'Camping'=>'tent', 'Overlanding'=>'tent',
    );
    foreach($map as $k=>$icon){ if(stripos($name,$k)!==false) return reviewshub_icon($icon); }
    return reviewshub_icon('compass');
}

/* =====================================================================
 *  SHORTCODES for review content (so articles are easy to write)
 * ===================================================================== */

/* [rh_ad slot="in-content"] -> AdSense slot.
   Renders nothing until you set your real AdSense code in the theme.
   To activate: paste your AdSense <ins> code into rh_adsense_code() below. */
function rh_adsense_code($slot){
    // Example (after AdSense approval), uncomment & fill:
    // return '<ins class="adsbygoogle" style="display:block" data-ad-client="ca-pub-XXXX" data-ad-slot="YYYY" data-ad-format="auto" data-full-width-responsive="true"></ins><script>(adsbygoogle = window.adsbygoogle || []).push({});</script>';
    return ''; // nothing shown for now
}
function rh_sc_ad($atts){
    $a = shortcode_atts(array('slot'=>'in-content'), $atts);
    $code = rh_adsense_code($a['slot']);
    if (!$code) return ''; // silent until ads are configured
    return '<div class="rh-ad-live">'.$code.'</div>';
}
add_shortcode('rh_ad', 'rh_sc_ad');

/* [rh_quickanswer]A short, direct, voice-friendly answer (40-50 words).[/rh_quickanswer]
   Marked .rh-speakable so voice assistants (Speakable schema) read it aloud. */
function rh_sc_quickanswer($atts, $content=null){
    $txt = trim(wp_strip_all_tags($content));
    if (!$txt) return '';
    return '<div class="rh-quickanswer"><span class="rh-qa-label">Quick answer</span>'
         . '<p class="rh-speakable rh-qa-text">'.esc_html($txt).'</p></div>';
}
add_shortcode('rh_quickanswer', 'rh_sc_quickanswer');

/* [rh_disclosure] -> (disabled: site does not use affiliate links) */
function rh_sc_disclosure($atts){
    return '';
}
add_shortcode('rh_disclosure', 'rh_sc_disclosure');

/* [rh_review name="" rank="1" score="9.4" stars="5" bestfor="" url="" pros="a|b|c" cons="x|y"]text[/rh_review] */
function rh_sc_review($atts, $content=null){
    $a = shortcode_atts(array(
        'name'=>'', 'rank'=>'', 'score'=>'', 'stars'=>'5',
        'bestfor'=>'', 'url'=>'#', 'pros'=>'', 'cons'=>''
    ), $atts);

    $stars = (int)$a['stars']; $stars = max(0,min(5,$stars));
    $star_html = '<span class="rh-stars-ic">'.str_repeat('★',$stars).str_repeat('☆',5-$stars).'</span>';
    $star_html .= '<span class="rh-stars-num">'.$stars.' out of 5</span>';

    $pros = array_filter(array_map('trim', explode('|', $a['pros'])));
    $cons = array_filter(array_map('trim', explode('|', $a['cons'])));

    // auto logo from the visit URL's domain (Google favicon service)
    $logo = '';
    if (!empty($a['url']) && $a['url']!=='#') {
        $host = parse_url($a['url'], PHP_URL_HOST);
        if ($host) {
            $logo_url = 'https://www.google.com/s2/favicons?domain='.rawurlencode($host).'&sz=64';
            $logo = '<img class="rh-review-logo" src="'.esc_url($logo_url).'" alt="'.esc_attr($a['name']).' logo" width="40" height="40" loading="lazy">';
        }
    }

    $h  = '<div class="rh-review">';
    $h .= '<div class="rh-review-head">';
    $h .= '<div class="rh-review-title">'.$logo.'<h3>'.($a['rank']!==''? esc_html($a['rank']).'. ' : '').esc_html($a['name']).'</h3></div>';
    if ($a['score']!=='') $h .= '<span class="rh-score">'.esc_html($a['score']).'/10</span>';
    $h .= '</div>';
    $h .= '<div class="rh-stars">'.$star_html.'</div>';
    if ($a['bestfor']!=='') $h .= '<div class="rh-bestfor">Best for: '.esc_html($a['bestfor']).'</div>';
    if ($content) $h .= '<div>'.wpautop(do_shortcode($content)).'</div>';
    if ($pros || $cons){
        $h .= '<div class="rh-proscons">';
        if ($pros){ $h .= '<div class="rh-pros"><h4>Pros</h4><ul>'; foreach($pros as $p) $h.='<li>'.esc_html($p).'</li>'; $h.='</ul></div>'; }
        if ($cons){ $h .= '<div class="rh-cons"><h4>Cons</h4><ul>'; foreach($cons as $c) $h.='<li>'.esc_html($c).'</li>'; $h.='</ul></div>'; }
        $h .= '</div>';
    }
    $h .= '<a class="rh-visit" href="'.esc_url($a['url']).'" target="_blank" rel="nofollow noopener">Visit '.esc_html($a['name']).' →</a>';
    $h .= '</div>';
    return $h;
}
add_shortcode('rh_review', 'rh_sc_review');

/* [rh_products] best-selling products table.
   Each line: Store | Product name | Price | Spec | URL
   First line is treated as data too (no header row needed). */
function rh_sc_products($atts, $content=null){
    $a = shortcode_atts(array('title'=>'Top-selling picks'), $atts);
    $content = trim($content);
    $lines = preg_split('/\r\n|\r|\n/', $content);
    $lines = array_values(array_filter(array_map('trim',$lines)));
    if (!$lines) return '';
    $h = '<div class="rh-products"><h3 class="rh-products-h">'.esc_html($a['title']).'</h3>';
    $h .= '<div class="rh-table-wrap"><table class="rh-compare rh-products-table"><thead><tr>'.
          '<th>Store</th><th>Popular pick</th><th>Price</th><th>Spec</th><th></th></tr></thead><tbody>';
    foreach ($lines as $ln){
        $c = array_map('trim', explode('|', $ln));
        $store = isset($c[0])?$c[0]:''; $prod=isset($c[1])?$c[1]:''; $price=isset($c[2])?$c[2]:'';
        $spec = isset($c[3])?$c[3]:''; $url=isset($c[4])?$c[4]:'';
        $logo = '';
        if ($url){ $host=parse_url($url,PHP_URL_HOST); if($host) $logo='<img class="rh-pt-logo" src="https://www.google.com/s2/favicons?domain='.rawurlencode($host).'&sz=64" alt="'.esc_attr($store).' logo" width="20" height="20" loading="lazy"> '; }
        $h .= '<tr>';
        $h .= '<td>'.$logo.esc_html($store).'</td>';
        $h .= '<td class="rh-pt-prod">'.esc_html($prod).'</td>';
        $h .= '<td class="rh-pt-price">'.esc_html($price).'</td>';
        $h .= '<td class="rh-pt-spec">'.esc_html($spec).'</td>';
        $h .= '<td>'.($url?'<a class="rh-pt-link" href="'.esc_url($url).'" target="_blank" rel="nofollow noopener">View</a>':'').'</td>';
        $h .= '</tr>';
    }
    $h .= '</tbody></table></div>';
    $h .= '<p class="rh-products-note">Popular models and prices change often. Check the store for the latest pricing and availability.</p></div>';
    return $h;
}
add_shortcode('rh_products', 'rh_sc_products');

/* Render a featured/sponsored spotlight box for a given store post.
   Used on homepage, directory, and articles. Always shows a "Sponsored" tag. */
function rh_render_spotlight($store_post){
    if (!function_exists('rh_get_store_data')) return '';
    $d = rh_get_store_data($store_post);
    $blurb = $d['sponsor_blurb'] ?: ($d['bestfor'] ? 'Best for: '.$d['bestfor'] : '');
    $h  = '<div class="rh-spotlight">';
    if ($d['logo']) $h .= '<img class="rh-spot-logo" src="'.esc_url($d['logo']).'" alt="'.esc_attr($d['name']).' logo" width="56" height="56" loading="lazy">';
    $h .= '<div class="rh-spot-body">';
    $h .= '<span class="rh-spot-tag">Sponsored partner</span>';
    $h .= '<a class="rh-spot-name" href="'.esc_url($d['permalink']).'">'.esc_html($d['name']).'</a>';
    if ($blurb) $h .= '<p class="rh-spot-blurb">'.esc_html($blurb).'</p>';
    $h .= '</div>';
    if ($d['url']) $h .= '<a class="rh-spot-cta" href="'.esc_url($d['url']).'" target="_blank" rel="nofollow sponsored noopener">Visit store</a>';
    $h .= '</div>';
    return $h;
}

/* Get the top active sponsored store, optionally for a category. */
function rh_get_top_sponsor($category_id = 0){
    $args = array(
        'post_type'=>'store','post_status'=>'publish','posts_per_page'=>1,
        'meta_query'=>array(array('key'=>'_rh_store_sponsored','value'=>'1')),
        'meta_key'=>'_rh_store_rating','orderby'=>'meta_value_num','order'=>'DESC',
    );
    if ($category_id) $args['cat'] = $category_id;
    $q = new WP_Query($args);
    while ($q->have_posts()){ $q->the_post();
        if (rh_store_is_sponsored(get_the_ID())){ $p = get_post(); wp_reset_postdata(); return $p; }
    }
    wp_reset_postdata();
    return null;
}

/* [rh_sponsored] -> shows the top sponsored store for this post's category (or any). */
function rh_sc_sponsored($atts){
    $cat = 0;
    if (is_singular('post')){ $cats = get_the_category(); if ($cats) $cat = $cats[0]->term_id; }
    $store = rh_get_top_sponsor($cat);
    if (!$store) $store = rh_get_top_sponsor(0); // fallback to any sponsor
    if (!$store) return '';
    return rh_render_spotlight($store);
}
add_shortcode('rh_sponsored', 'rh_sc_sponsored');

/* [rh_toc] -> auto Table of Contents from the post's H2 headings.
   Also injects matching id="" anchors into those H2s via a content filter. */
function rh_sc_toc($atts){
    global $post;
    if (!$post) return '';
    // Use the RAW content (do NOT run do_shortcode here, that recurses into [rh_toc] itself).
    // Strip shortcodes so only the literal <h2> headings in the post body remain.
    $content = strip_shortcodes($post->post_content);
    if (!preg_match_all('/<h2[^>]*>(.*?)<\/h2>/i', $content, $m)) return '';
    $items = '';
    foreach ($m[1] as $h){
        $text = trim(wp_strip_all_tags($h));
        if ($text==='') continue;
        $slug = sanitize_title($text);
        $items .= '<li><a href="#'.esc_attr($slug).'">'.esc_html($text).'</a></li>';
    }
    if (!$items) return '';
    return '<nav class="rh-toc" aria-label="Table of contents"><p class="rh-toc-h">In this guide</p><ul>'.$items.'</ul></nav>';
}
add_shortcode('rh_toc', 'rh_sc_toc');

/* Add id anchors to H2s so the TOC links work */
function rh_add_h2_anchors($content){
    if (!is_singular('post')) return $content;
    return preg_replace_callback('/<h2([^>]*)>(.*?)<\/h2>/i', function($mm){
        $attrs = $mm[1]; $inner = $mm[2];
        if (stripos($attrs,'id=')!==false) return $mm[0]; // already has id
        $slug = sanitize_title(trim(wp_strip_all_tags($inner)));
        return '<h2'.$attrs.' id="'.esc_attr($slug).'">'.$inner.'</h2>';
    }, $content);
}
add_filter('the_content', 'rh_add_h2_anchors', 8);

/* [rh_faq q="question"]answer[/rh_faq] */
function rh_sc_faq($atts, $content=null){
    $a = shortcode_atts(array('q'=>''), $atts);
    // .rh-speakable on the answer so voice assistants can read it (Speakable schema)
    return '<div class="rh-faq"><details><summary>'.esc_html($a['q']).'</summary><div class="rh-speakable">'.wpautop(do_shortcode($content)).'</div></details></div>';
}
add_shortcode('rh_faq', 'rh_sc_faq');

/* [rh_compare] ... pipe table ... [/rh_compare]
   Rows separated by newlines, cells by | . First row = header. */
function rh_sc_compare($atts, $content=null){
    $content = trim(wp_strip_all_tags($content));
    $rows = preg_split('/\r\n|\r|\n/', $content);
    $rows = array_values(array_filter(array_map('trim',$rows)));
    if (!$rows) return '';
    $h = '<div class="rh-table-wrap"><table class="rh-compare"><thead><tr>';
    foreach (explode('|', array_shift($rows)) as $th) $h .= '<th>'.esc_html(trim($th)).'</th>';
    $h .= '</tr></thead><tbody>';
    foreach ($rows as $r){
        $h .= '<tr>';
        $cells = explode('|', $r); $first = true;
        foreach ($cells as $c){
            $val = trim($c);
            if ($first){
                // rank cell -> badge via data-rank
                $h .= '<td class="rh-rank" data-rank="'.esc_attr($val).'">'.esc_html($val).'</td>';
            } else {
                $h .= '<td>'.esc_html($val).'</td>';
            }
            $first = false;
        }
        $h .= '</tr>';
    }
    $h .= '</tbody></table></div>';
    return $h;
}
add_shortcode('rh_compare', 'rh_sc_compare');
