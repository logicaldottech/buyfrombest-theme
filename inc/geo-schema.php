<?php
/**
 * Reviews Hub - Advanced Schema + GEO/AEO (Generative Engine Optimization)
 * Goal: rank in Google AI Overview and be cited by ChatGPT, Perplexity, Gemini, Claude.
 *
 * Strategy:
 *  - Rich structured data (Article, FAQPage, ItemList of reviews, Breadcrumb, Person/Organization)
 *  - E-E-A-T signals (author with expertise + sameAs, publisher, dates, citations)
 *  - Machine-readable answers (keywords meta, "speakable", clean facts)
 *  - llms.txt + AI-friendly robots so LLM crawlers can read the site
 */
if (!defined('ABSPATH')) exit;

/* ============================================================
 * 1. KEYWORDS META (focus + secondary + tags)
 * ============================================================ */
function rh_geo_keywords_meta(){
    if (!is_singular()) return;
    $id = get_the_ID();
    $kw = array();
    $f = get_post_meta($id,'_rh_focus_keyword',true);
    $s = get_post_meta($id,'_rh_secondary_keywords',true);
    if ($f) $kw[] = $f;
    if ($s) foreach (explode(',', $s) as $x){ $x=trim($x); if($x) $kw[]=$x; }
    $tags = get_the_tags($id);
    if ($tags) foreach ($tags as $t) $kw[] = $t->name;
    $kw = array_unique(array_filter($kw));
    if ($kw) echo '<meta name="keywords" content="'.esc_attr(implode(', ', $kw)).'">'."\n";
}
add_action('wp_head', 'rh_geo_keywords_meta', 2);

/* ============================================================
 * 2. AUTHOR E-E-A-T helper (Person schema with expertise)
 * ============================================================ */
function rh_author_person_schema($author_id){
    $name = get_the_author_meta('display_name', $author_id);
    $bio  = get_the_author_meta('description', $author_id);
    $url  = get_author_posts_url($author_id);
    $avatar = get_avatar_url($author_id, array('size'=>300));
    $person = array(
        '@type' => 'Person',
        'name'  => $name,
        'url'   => $url,
        'description' => $bio,
        'image' => $avatar,
        'jobTitle' => 'Product & Store Reviewer',
        'worksFor' => array('@type'=>'Organization','name'=>get_bloginfo('name')),
        'knowsAbout' => array('online shopping','product reviews','powersports','e-bikes','outdoor equipment','generators'),
    );
    // sameAs (social/authority profiles) if stored
    $same = get_the_author_meta('rh_sameas', $author_id);
    if ($same){
        $links = array_filter(array_map('trim', explode("\n", $same)));
        if ($links) $person['sameAs'] = array_values($links);
    }
    return $person;
}

/* ============================================================
 * 3. FULL ARTICLE GRAPH (Article + Breadcrumb + FAQ + ItemList)
 *    Outputs ONE @graph so engines see entities are connected.
 * ============================================================ */
function rh_geo_article_schema(){
    if (!is_singular('post')) return;
    global $post;
    $home = home_url('/');
    $site = get_bloginfo('name');
    $url  = get_permalink();
    $img  = has_post_thumbnail() ? get_the_post_thumbnail_url(null,'full') : '';

    $org = array(
        '@type' => 'Organization',
        '@id'   => $home.'#org',
        'name'  => $site,
        'url'   => $home,
        'description' => get_bloginfo('description'),
    );

    $author = rh_author_person_schema($post->post_author);
    $author['@id'] = get_author_posts_url($post->post_author).'#person';

    $article = array(
        '@type' => 'Article',
        '@id'   => $url.'#article',
        'headline' => get_the_title(),
        'description' => rh_seo_description(),
        'datePublished' => get_the_date('c'),
        'dateModified'  => get_the_modified_date('c'),
        'author'    => array('@id'=>$author['@id']),
        'publisher' => array('@id'=>$home.'#org'),
        'mainEntityOfPage' => $url,
        'inLanguage' => 'en-US',
    );
    if ($img) $article['image'] = $img;

    // keywords into article
    $kwf = get_post_meta($post->ID,'_rh_focus_keyword',true);
    $kws = get_post_meta($post->ID,'_rh_secondary_keywords',true);
    $allkw = array_filter(array_merge(array($kwf), $kws?explode(',',$kws):array()));
    if ($allkw) $article['keywords'] = implode(', ', array_map('trim',$allkw));

    // Speakable (voice search): tell assistants which parts to read aloud
    $article['speakable'] = array(
        '@type' => 'SpeakableSpecification',
        'cssSelector' => array('.rh-quickanswer .rh-qa-text', '.rh-takeaways', '.rh-faq .rh-speakable'),
    );

    // AggregateRating from reader review comments
    if (function_exists('rh_post_aggregate_rating')){
        $agg = rh_post_aggregate_rating($post->ID);
        if ($agg){
            $article['aggregateRating'] = array(
                '@type'=>'AggregateRating',
                'ratingValue'=>$agg['value'],
                'reviewCount'=>$agg['count'],
                'bestRating'=>5,'worstRating'=>1,
            );
        }
    }

    // Breadcrumb
    $items = array(array('@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>$home));
    $cats = get_the_category();
    if ($cats){ $items[]=array('@type'=>'ListItem','position'=>2,'name'=>$cats[0]->name,'item'=>get_category_link($cats[0]->term_id)); }
    $items[] = array('@type'=>'ListItem','position'=>count($items)+1,'name'=>get_the_title(),'item'=>$url);
    $breadcrumb = array('@type'=>'BreadcrumbList','@id'=>$url.'#breadcrumb','itemListElement'=>$items);

    $graph = array($org, $author, $article, $breadcrumb);

    // FAQ schema (parse [rh_faq] from content)
    $faqs = rh_geo_extract_faqs($post->post_content);
    if ($faqs){
        $graph[] = array(
            '@type' => 'FAQPage',
            '@id'   => $url.'#faq',
            'mainEntity' => $faqs,
        );
    }

    // ItemList of reviewed stores (parse [rh_review])
    $list = rh_geo_extract_reviews($post->post_content, $url);
    if ($list){
        $graph[] = array(
            '@type' => 'ItemList',
            '@id'   => $url.'#list',
            'itemListElement' => $list,
        );
    }

    $data = array('@context'=>'https://schema.org','@graph'=>$graph);
    echo '<script type="application/ld+json">'.wp_json_encode($data, JSON_UNESCAPED_SLASHES).'</script>'."\n";
}
// We replace the simpler schema in seo.php for posts; hook later and let this be the rich one.
add_action('wp_head', 'rh_geo_article_schema', 5);

/* Extract FAQs from [rh_faq q="..."]answer[/rh_faq] */
function rh_geo_extract_faqs($content){
    $out = array();
    if (preg_match_all('/\[rh_faq\s+q="([^"]+)"\](.*?)\[\/rh_faq\]/s', $content, $m, PREG_SET_ORDER)){
        foreach ($m as $f){
            $q = trim($f[1]);
            $a = trim(wp_strip_all_tags(do_shortcode($f[2])));
            if ($q && $a){
                $out[] = array(
                    '@type'=>'Question','name'=>$q,
                    'acceptedAnswer'=>array('@type'=>'Answer','text'=>$a),
                );
            }
        }
    }
    return $out;
}

/* Extract reviews from [rh_review name="" score="" url="" ...] -> ItemList of Review */
function rh_geo_extract_reviews($content, $page_url){
    $out = array(); $pos = 0;
    if (preg_match_all('/\[rh_review\s+([^\]]+)\]/', $content, $m)){
        foreach ($m[1] as $attrstr){
            $atts = shortcode_parse_atts($attrstr);
            if (empty($atts['name'])) continue;
            $pos++;
            $rating = isset($atts['score']) ? floatval($atts['score']) : (isset($atts['stars'])? floatval($atts['stars'])*2 : null);
            $item = array(
                '@type' => 'ListItem',
                'position' => $pos,
                'item' => array(
                    '@type' => 'Organization',
                    'name'  => $atts['name'],
                    'url'   => isset($atts['url'])?$atts['url']:'',
                ),
            );
            if ($rating){
                $item['item']['aggregateRating'] = array(
                    '@type'=>'AggregateRating',
                    'ratingValue'=>$rating,
                    'bestRating'=>10,
                    'ratingCount'=>1,
                );
            }
            $out[] = $item;
        }
    }
    return $out;
}

/* Stop the basic Article/Breadcrumb in seo.php from duplicating on posts */
add_action('init', function(){
    // seo.php's rh_seo_jsonld only fires inside rh_seo_head; we leave website/category there,
    // but suppress its post Article+Breadcrumb to avoid duplicates.
    if (!defined('RH_GEO_ACTIVE')) define('RH_GEO_ACTIVE', true);
});

/* ============================================================
 * 3b. STORE detail page schema (Store/Organization + Review + AggregateRating)
 * ============================================================ */
function rh_geo_store_schema(){
    if (!is_singular('store')) return;
    if (!function_exists('rh_get_store_data')) return;
    global $post;
    $d = rh_get_store_data($post);
    $home = home_url('/');

    $store = array(
        '@type' => ($d['type']==='online') ? 'OnlineStore' : 'Store',
        '@id'   => $d['permalink'].'#store',
        'name'  => $d['name'],
        'url'   => $d['url'] ?: $d['permalink'],
        'image' => $d['logo'],
    );
    if ($d['type']!=='online' && $d['lat'] && $d['lng']){
        $store['geo'] = array('@type'=>'GeoCoordinates','latitude'=>$d['lat'],'longitude'=>$d['lng']);
        if ($d['city']||$d['state']) $store['address'] = array('@type'=>'PostalAddress','addressLocality'=>$d['city'],'addressRegion'=>$d['state']);
    }
    // editorial rating
    if ($d['rating']){
        $store['aggregateRating'] = array(
            '@type'=>'AggregateRating',
            'ratingValue'=>$d['rating'],'bestRating'=>10,
            'ratingCount'=> max(1, (int)$d['usercount']),
        );
    }
    // user reviews
    $comments = get_comments(array('post_id'=>$post->ID,'type'=>'rh_store_review','status'=>'approve','number'=>10));
    if ($comments){
        $revs = array();
        foreach($comments as $c){
            $r=(float)get_comment_meta($c->comment_ID,'rh_rating',true);
            $revs[] = array('@type'=>'Review',
                'author'=>array('@type'=>'Person','name'=>$c->comment_author),
                'reviewRating'=>array('@type'=>'Rating','ratingValue'=>$r,'bestRating'=>5),
                'reviewBody'=>$c->comment_content);
        }
        $store['review'] = $revs;
    }
    $breadcrumb = array('@type'=>'BreadcrumbList','itemListElement'=>array(
        array('@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>$home),
        array('@type'=>'ListItem','position'=>2,'name'=>'Stores','item'=>$home.'stores/'),
        array('@type'=>'ListItem','position'=>3,'name'=>$d['name'],'item'=>$d['permalink']),
    ));
    $data = array('@context'=>'https://schema.org','@graph'=>array($store,$breadcrumb));
    echo '<script type="application/ld+json">'.wp_json_encode($data, JSON_UNESCAPED_SLASHES).'</script>'."\n";
}
add_action('wp_head', 'rh_geo_store_schema', 5);

/* CollectionPage schema for /stores/ directory */
function rh_geo_stores_page_schema(){
    if (!is_page_template('page-stores.php')) return;
    $data = array('@context'=>'https://schema.org','@type'=>'CollectionPage',
        'name'=>'Store Finder','url'=>get_permalink(),
        'description'=>'Search, filter, and compare the best websites and shops to buy gear online and locally.');
    echo '<script type="application/ld+json">'.wp_json_encode($data, JSON_UNESCAPED_SLASHES).'</script>'."\n";
}
add_action('wp_head', 'rh_geo_stores_page_schema', 5);

/* ============================================================
 * 4. SOCIAL META completion (OG image fallback + Twitter author)
 * ============================================================ */
function rh_geo_social_meta(){
    $og_img = '';
    if (is_singular() && has_post_thumbnail()){
        $og_img = get_the_post_thumbnail_url(null,'full');
    } else {
        // fallback to theme hero image
        $og_img = get_template_directory_uri().'/assets/img/hero.jpg';
    }
    echo '<meta property="og:image" content="'.esc_url($og_img).'">'."\n";
    echo '<meta property="og:image:width" content="1200">'."\n";
    echo '<meta property="og:image:height" content="675">'."\n";
    echo '<meta name="twitter:image" content="'.esc_url($og_img).'">'."\n";
    if (is_singular('post')){
        echo '<meta property="article:published_time" content="'.esc_attr(get_the_date('c')).'">'."\n";
        echo '<meta property="article:modified_time" content="'.esc_attr(get_the_modified_date('c')).'">'."\n";
        echo '<meta property="article:author" content="'.esc_attr(get_the_author_meta('display_name', get_post()->post_author)).'">'."\n";
        $cats = get_the_category();
        if ($cats) echo '<meta property="article:section" content="'.esc_attr($cats[0]->name).'">'."\n";
    }
}
add_action('wp_head', 'rh_geo_social_meta', 6);

/* ============================================================
 * 5. GEO/AEO: TL;DR "key takeaways" answer box for AI engines
 *    (Render an answer-first summary that LLMs love to quote.)
 *    Use [rh_keytakeaways]...[/rh_keytakeaways] in articles.
 * ============================================================ */
function rh_sc_keytakeaways($atts, $content=null){
    $items = array_filter(array_map('trim', explode("\n", wp_strip_all_tags($content))));
    if (!$items) return '';
    $h = '<div class="rh-takeaways"><h2 class="rh-takeaways-h">Key takeaways</h2><ul class="rh-speakable">';
    foreach ($items as $i) $h .= '<li>'.esc_html($i).'</li>';
    $h .= '</ul></div>';
    return $h;
}
add_shortcode('rh_keytakeaways', 'rh_sc_keytakeaways');

/* ============================================================
 * 6. AI crawlers: explicitly allow them + add llms.txt pointer
 * ============================================================ */
add_filter('robots_txt', function($output, $public){
    if (!$public) return $output;
    $extra  = "\n# AI / LLM crawlers welcome\n";
    foreach (array('GPTBot','OAI-SearchBot','ChatGPT-User','PerplexityBot','Google-Extended','ClaudeBot','Claude-Web','anthropic-ai','CCBot','Applebot-Extended') as $bot){
        $extra .= "User-agent: $bot\nAllow: /\n\n";
    }
    $extra .= "# LLM-friendly site summary\n# See: ".home_url('/llms.txt')."\n";
    return $output.$extra;
}, 10, 2);

/* Serve /llms.txt (a clean, AI-readable summary of the site) */
add_action('init', function(){
    add_rewrite_rule('^llms\.txt$', 'index.php?rh_llms=1', 'top');
});
add_filter('query_vars', function($v){ $v[]='rh_llms'; return $v; });
add_action('template_redirect', function(){
    if (get_query_var('rh_llms')){
        header('Content-Type: text/plain; charset=utf-8');
        $site = get_bloginfo('name'); $home = home_url('/');
        echo "# {$site}\n\n";
        echo "> ".get_bloginfo('description')."\n\n";
        echo "{$site} is an independent review site that compares and ranks the best websites to buy gear online, scored on price, trust, shipping, and selection.\n\n";
        echo "## Categories\n";
        foreach (get_categories(array('parent'=>0,'hide_empty'=>0,'exclude'=>get_cat_ID('Uncategorized'))) as $c){
            echo "- [{$c->name}](".get_category_link($c->term_id).")\n";
        }
        echo "\n## Latest guides\n";
        $q = new WP_Query(array('posts_per_page'=>20));
        while($q->have_posts()){ $q->the_post(); echo "- [".get_the_title()."](".get_permalink().")\n"; }
        wp_reset_postdata();
        echo "\n## Store finder\n";
        echo "- [Store Finder: search, filter, and compare stores](".home_url('/stores/').")\n";
        $sq = new WP_Query(array('post_type'=>'store','posts_per_page'=>50,'orderby'=>'meta_value_num','meta_key'=>'_rh_store_rating','order'=>'DESC'));
        while($sq->have_posts()){ $sq->the_post();
            $rt = get_post_meta(get_the_ID(),'_rh_store_rating',true);
            echo "- [".get_the_title()." review".($rt?" (rated {$rt}/10)":"")."](".get_permalink().")\n";
        }
        wp_reset_postdata();
        exit;
    }
});

/* ============================================================
 * 7. Author "sameAs" field (E-E-A-T) on user profile
 * ============================================================ */
add_action('show_user_profile','rh_user_sameas_field');
add_action('edit_user_profile','rh_user_sameas_field');
function rh_user_sameas_field($user){
    $val = get_user_meta($user->ID,'rh_sameas',true); ?>
    <h2>Author authority (E-E-A-T)</h2>
    <table class="form-table"><tr>
        <th><label for="rh_sameas">Profile links (sameAs)</label></th>
        <td><textarea name="rh_sameas" id="rh_sameas" rows="4" cols="50" placeholder="https://twitter.com/...&#10;https://linkedin.com/in/..."><?php echo esc_textarea($val); ?></textarea>
        <p class="description">One URL per line: social/author profiles. Used in Person schema for trust.</p></td>
    </tr></table>
<?php }
add_action('personal_options_update','rh_user_sameas_save');
add_action('edit_user_profile_update','rh_user_sameas_save');
function rh_user_sameas_save($user_id){
    if (current_user_can('edit_user',$user_id) && isset($_POST['rh_sameas']))
        update_user_meta($user_id,'rh_sameas', sanitize_textarea_field($_POST['rh_sameas']));
}
