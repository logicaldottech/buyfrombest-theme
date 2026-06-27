<?php
/**
 * Reviews Hub, lightweight technical SEO
 * Adds meta description, Open Graph, Twitter cards, canonical, JSON-LD schema.
 * NOTE: If RankMath/Yoast is active, this auto-disables its own meta tags to avoid duplicates.
 */
if (!defined('ABSPATH')) exit;

/* Disable our meta if a major SEO plugin is active (avoid duplicate tags) */
function rh_seo_plugin_active(){
    return defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || class_exists('All_in_One_SEO_Pack');
}

/* ---- Build a good description for the current view ---- */
function rh_seo_description(){
    if (is_singular()) {
        global $post;
        // 1) custom SEO meta description (from metabox) wins
        $custom = $post ? get_post_meta($post->ID,'_rh_meta_description',true) : '';
        if ($custom) return $custom;
        if ($post && has_excerpt($post)) return wp_strip_all_tags(get_the_excerpt($post));
        if ($post) {
            $txt = wp_strip_all_tags(strip_shortcodes($post->post_content));
            $txt = preg_replace('/\s+/', ' ', $txt);
            return mb_substr(trim($txt), 0, 158);
        }
    }
    if (is_category() || is_tax() || is_tag()) {
        $d = term_description();
        if ($d) return wp_strip_all_tags($d);
        return 'See our ranked guide to the best websites for '.single_term_title('', false).', compared on price, trust, shipping, and selection.';
    }
    return get_bloginfo('description');
}

/* ---- Use custom SEO title for the <title> tag ---- */
function rh_seo_doc_title($title){
    if (is_singular()) {
        $t = get_post_meta(get_the_ID(),'_rh_seo_title',true);
        if ($t) return $t;
    }
    return $title;
}
add_filter('pre_get_document_title', 'rh_seo_doc_title', 20);

/* ---- Output meta tags in <head> ---- */
function rh_seo_head(){
    if (rh_seo_plugin_active()) return; // let the plugin handle it

    $desc = trim(rh_seo_description());
    $title = wp_get_document_title();
    $url   = is_singular() ? get_permalink() : home_url(add_query_arg(array(), $GLOBALS['wp']->request));
    $site  = get_bloginfo('name');

    // custom canonical + noindex (per-post)
    $noindex = false;
    if (is_singular()) {
        $cc = get_post_meta(get_the_ID(),'_rh_canonical',true);
        if ($cc) $url = $cc;
        if (get_post_meta(get_the_ID(),'_rh_noindex',true)==='1') $noindex = true;
    }

    echo "\n<!-- Reviews Hub SEO -->\n";
    if ($desc) echo '<meta name="description" content="'.esc_attr($desc).'">'."\n";
    echo '<link rel="canonical" href="'.esc_url($url).'">'."\n";

    if ($noindex) {
        echo '<meta name="robots" content="noindex, follow">'."\n";
    } else {
        echo '<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">'."\n";
    }

    // Open Graph
    echo '<meta property="og:type" content="'.(is_singular('post')?'article':'website').'">'."\n";
    echo '<meta property="og:site_name" content="'.esc_attr($site).'">'."\n";
    echo '<meta property="og:title" content="'.esc_attr($title).'">'."\n";
    if ($desc) echo '<meta property="og:description" content="'.esc_attr($desc).'">'."\n";
    echo '<meta property="og:url" content="'.esc_url($url).'">'."\n";
    // og:image handled in geo-schema.php (with fallback + dimensions)

    // Twitter
    echo '<meta name="twitter:card" content="summary_large_image">'."\n";
    echo '<meta name="twitter:title" content="'.esc_attr($title).'">'."\n";
    if ($desc) echo '<meta name="twitter:description" content="'.esc_attr($desc).'">'."\n";

    // JSON-LD: WebSite + (Article|Breadcrumb) schema
    rh_seo_jsonld();
}
add_action('wp_head', 'rh_seo_head', 1);

/* ---- JSON-LD structured data ---- */
function rh_seo_jsonld(){
    $site = get_bloginfo('name');
    $home = home_url('/');

    // Organization + WebSite brand entity (on home) as a connected @graph
    if (is_front_page() || is_home()) {
        $logo = get_template_directory_uri().'/assets/img/hero.jpg'; // fallback brand image
        $custom_logo = get_theme_mod('custom_logo');
        if ($custom_logo){ $img = wp_get_attachment_image_src($custom_logo,'full'); if($img) $logo=$img[0]; }
        $org = array(
            '@type' => 'Organization',
            '@id'   => $home.'#org',
            'name'  => $site,
            'url'   => $home,
            'description' => get_bloginfo('description'),
            'logo'  => array('@type'=>'ImageObject','url'=>$logo),
            // Add real social profiles here once live for stronger entity:
            // 'sameAs' => array('https://twitter.com/...','https://facebook.com/...'),
        );
        $website = array(
            '@type' => 'WebSite',
            '@id'   => $home.'#website',
            'name'  => $site,
            'url'   => $home,
            'description' => get_bloginfo('description'),
            'publisher' => array('@id'=>$home.'#org'),
            'potentialAction' => array(
                '@type' => 'SearchAction',
                'target' => array('@type'=>'EntryPoint','urlTemplate'=>$home.'?s={search_term_string}'),
                'query-input' => 'required name=search_term_string',
            ),
        );
        $data = array('@context'=>'https://schema.org','@graph'=>array($org,$website));
        echo '<script type="application/ld+json">'.wp_json_encode($data, JSON_UNESCAPED_SLASHES).'</script>'."\n";
        return;
    }

    // NOTE: Article + Breadcrumb + FAQ + ItemList for posts is handled by
    // the richer @graph in inc/geo-schema.php (rh_geo_article_schema).
    // Here we only keep Breadcrumb for CATEGORY archives.
    if (is_category()) {
        $items = array(array('@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>$home));
        $items[] = array('@type'=>'ListItem','position'=>2,'name'=>single_cat_title('',false));
        $bc = array('@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$items);
        echo '<script type="application/ld+json">'.wp_json_encode($bc).'</script>'."\n";
    }
}

/* ---- Sensible defaults: clean up <head> bloat for performance ---- */
remove_action('wp_head', 'wp_generator');                 // hide WP version
remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wp_shortlink_wp_head');
add_filter('the_generator', '__return_empty_string');

/* Disable emoji script/styles (perf) */
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('admin_print_scripts', 'print_emoji_detection_script');

/* ---- Add a meta description box for posts (simple on-page SEO, no plugin needed) ---- */
function rh_seo_metabox(){
    add_meta_box('rh_seo','SEO (Reviews Hub)','rh_seo_metabox_html',array('post','page'),'normal','high');
}
add_action('add_meta_boxes','rh_seo_metabox');

function rh_seo_metabox_html($post){
    wp_nonce_field('rh_seo_save','rh_seo_nonce');
    $d = get_post_meta($post->ID,'_rh_meta_description',true);
    $k = get_post_meta($post->ID,'_rh_focus_keyword',true);
    $t = get_post_meta($post->ID,'_rh_seo_title',true);
    $can = get_post_meta($post->ID,'_rh_canonical',true);
    $noindex = get_post_meta($post->ID,'_rh_noindex',true);
    $permalink = get_permalink($post->ID);
    $site = get_bloginfo('name');
    ?>
    <style>
    .rh-seo-field{margin:0 0 16px}
    .rh-seo-field label{display:block;font-weight:600;margin-bottom:4px}
    .rh-seo-field .desc{color:#666;font-weight:400;font-size:12px}
    .rh-seo-field input[type=text],.rh-seo-field textarea{width:100%}
    .rh-seo-count{float:right;font-size:11px;color:#888}
    .rh-seo-count.over{color:#d63638;font-weight:600}
    .rh-seo-preview{border:1px solid #dcdcde;border-radius:8px;padding:14px 16px;margin:8px 0 18px;background:#fff;max-width:600px}
    .rh-seo-preview .p-url{color:#202124;font-size:12px}
    .rh-seo-preview .p-title{color:#1a0dab;font-size:18px;line-height:1.3;margin:2px 0}
    .rh-seo-preview .p-desc{color:#4d5156;font-size:13px;line-height:1.5}
    </style>

    <p><strong>Search engine preview</strong></p>
    <div class="rh-seo-preview">
        <div class="p-url"><?php echo esc_html(preg_replace('#https?://#','',$permalink)); ?></div>
        <div class="p-title" id="rhPreviewTitle"><?php echo esc_html($t ?: get_the_title($post)); ?></div>
        <div class="p-desc" id="rhPreviewDesc"><?php echo esc_html($d ?: 'Your meta description will appear here. Write one compelling sentence with your focus keyword.'); ?></div>
    </div>

    <div class="rh-seo-field">
        <label>Focus keyword <span class="desc">(the exact phrase you want to rank for)</span></label>
        <input type="text" name="rh_focus_keyword" id="rhFocusKw" value="<?php echo esc_attr($k); ?>" placeholder="best websites to buy dirt bikes">
    </div>

    <div class="rh-seo-field">
        <label>Secondary keywords <span class="desc">(comma-separated; related terms &amp; variations to also target)</span></label>
        <input type="text" name="rh_secondary_keywords" value="<?php echo esc_attr(get_post_meta($post->ID,'_rh_secondary_keywords',true)); ?>" placeholder="buy dirt bikes online, cheap dirt bikes, electric dirt bike stores">
    </div>

    <div class="rh-seo-field">
        <label>SEO title <span class="rh-seo-count" id="rhTitleCount"></span> <span class="desc">(50-60 chars ideal; leave blank to use the post title)</span></label>
        <input type="text" name="rh_seo_title" id="rhSeoTitle" value="<?php echo esc_attr($t); ?>" placeholder="<?php echo esc_attr(get_the_title($post)); ?>">
    </div>

    <div class="rh-seo-field">
        <label>Meta description <span class="rh-seo-count" id="rhDescCount"></span> <span class="desc">(140-158 chars ideal; shown in Google results)</span></label>
        <textarea name="rh_meta_description" id="rhMetaDesc" rows="3" placeholder="One compelling sentence with your keyword..."><?php echo esc_textarea($d); ?></textarea>
    </div>

    <div class="rh-seo-field">
        <label>Canonical URL <span class="desc">(optional; leave blank for default)</span></label>
        <input type="text" name="rh_canonical" value="<?php echo esc_attr($can); ?>" placeholder="<?php echo esc_attr($permalink); ?>">
    </div>

    <div class="rh-seo-field">
        <label><input type="checkbox" name="rh_noindex" value="1" <?php checked($noindex,'1'); ?>> Hide this from search engines (noindex)</label>
    </div>

    <script>
    (function(){
        function cnt(el,out,min,max){
            if(!el||!out)return;
            function up(){var n=el.value.length;out.textContent=n+' chars';out.className='rh-seo-count'+((n>max)?' over':'');}
            el.addEventListener('input',up);up();
        }
        var t=document.getElementById('rhSeoTitle'),d=document.getElementById('rhMetaDesc');
        var pt=document.getElementById('rhPreviewTitle'),pd=document.getElementById('rhPreviewDesc');
        cnt(t,document.getElementById('rhTitleCount'),50,60);
        cnt(d,document.getElementById('rhDescCount'),140,158);
        if(t)t.addEventListener('input',function(){pt.textContent=t.value||t.placeholder;});
        if(d)d.addEventListener('input',function(){pd.textContent=d.value||'Your meta description will appear here.';});
    })();
    </script>
    <?php
}

function rh_seo_metabox_save($post_id){
    if (!isset($_POST['rh_seo_nonce']) || !wp_verify_nonce($_POST['rh_seo_nonce'],'rh_seo_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post',$post_id)) return;
    $fields = array(
        'rh_meta_description'   => '_rh_meta_description',
        'rh_focus_keyword'      => '_rh_focus_keyword',
        'rh_secondary_keywords' => '_rh_secondary_keywords',
        'rh_seo_title'          => '_rh_seo_title',
        'rh_canonical'          => '_rh_canonical',
    );
    foreach ($fields as $post_key => $meta_key) {
        if (isset($_POST[$post_key])) update_post_meta($post_id, $meta_key, sanitize_text_field($_POST[$post_key]));
    }
    update_post_meta($post_id, '_rh_noindex', isset($_POST['rh_noindex']) ? '1' : '');
}
add_action('save_post','rh_seo_metabox_save');

/* Use the custom meta description if set */
add_filter('pre_option_rh_dummy','__return_false'); // noop placeholder
function rh_seo_custom_desc($desc){
    if (is_singular()) {
        $custom = get_post_meta(get_the_ID(),'_rh_meta_description',true);
        if ($custom) return $custom;
    }
    return $desc;
}
