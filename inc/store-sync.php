<?php
/**
 * Reviews Hub - Auto-sync stores from article [rh_review] shortcodes.
 * When an article is saved, every [rh_review] becomes/updates a `store` post.
 * Matching is by website domain so it is idempotent (no duplicates).
 */
if (!defined('ABSPATH')) exit;

/* Find an existing store post by its website domain */
function rh_find_store_by_domain($host){
    if (!$host) return 0;
    $q = new WP_Query(array(
        'post_type' => 'store',
        'post_status' => 'any',
        'posts_per_page' => 1,
        'fields' => 'ids',
        'meta_query' => array(array(
            'key' => '_rh_store_domain',
            'value' => $host,
        )),
    ));
    return $q->have_posts() ? (int)$q->posts[0] : 0;
}

/* On article save, parse [rh_review] and upsert stores */
function rh_sync_stores_from_article($post_id, $post){
    if ($post->post_type !== 'post') return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (wp_is_post_revision($post_id)) return;
    if (!in_array($post->post_status, array('publish','draft','pending','private'), true)) return;

    $content = $post->post_content;
    if (strpos($content, '[rh_review') === false) return;

    // article's categories -> assign to the store too
    $article_cats = wp_get_post_terms($post_id, 'category', array('fields'=>'ids'));

    if (!preg_match_all('/\[rh_review\s+([^\]]+)\]/', $content, $m)) return;

    foreach ($m[1] as $attrstr){
        $a = shortcode_parse_atts($attrstr);
        if (empty($a['name']) || empty($a['url']) || $a['url']==='#') continue;

        $host = parse_url($a['url'], PHP_URL_HOST);
        if (!$host) continue;

        $existing = rh_find_store_by_domain($host);

        // Build store content/excerpt from the review (text after the shortcode tag is not captured here,
        // so we use bestfor + pros as a short summary if creating new).
        $store_id = $existing;
        if (!$store_id){
            $store_id = wp_insert_post(array(
                'post_type'   => 'store',
                'post_status' => 'publish',
                'post_title'  => sanitize_text_field($a['name']),
                'post_excerpt'=> isset($a['bestfor']) ? 'Best for: '.sanitize_text_field($a['bestfor']) : '',
            ));
            if (is_wp_error($store_id) || !$store_id) continue;
            update_post_meta($store_id, '_rh_store_domain', $host);
            update_post_meta($store_id, '_rh_store_type', 'online'); // default; editable in admin
        }

        // Update meta from the review (do not overwrite manually-set physical fields like city/lat/lng)
        update_post_meta($store_id, '_rh_store_url', esc_url_raw($a['url']));
        update_post_meta($store_id, '_rh_store_domain', $host);
        if (isset($a['score']))  update_post_meta($store_id, '_rh_store_rating', floatval($a['score']));
        if (isset($a['stars']))  update_post_meta($store_id, '_rh_store_stars', intval($a['stars']));
        if (isset($a['bestfor']))update_post_meta($store_id, '_rh_store_bestfor', sanitize_text_field($a['bestfor']));
        if (isset($a['pros']))   update_post_meta($store_id, '_rh_store_pros', sanitize_text_field($a['pros']));
        if (isset($a['cons']))   update_post_meta($store_id, '_rh_store_cons', sanitize_text_field($a['cons']));

        // verified if rating high
        $score = isset($a['score']) ? floatval($a['score']) : 0;
        if ($score >= 9.0 && get_post_meta($store_id,'_rh_store_verified',true)==='') {
            update_post_meta($store_id, '_rh_store_verified', '1');
        }

        // link store <-> source article
        update_post_meta($store_id, '_rh_store_source_article', $post_id);

        // assign same categories as the article
        if ($article_cats && !is_wp_error($article_cats)){
            wp_set_post_terms($store_id, $article_cats, 'category', true);
        }
    }
}
add_action('save_post', 'rh_sync_stores_from_article', 20, 2);
