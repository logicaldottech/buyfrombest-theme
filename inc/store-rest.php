<?php
/**
 * Reviews Hub - REST API for the store directory.
 *  GET  /wp-json/reviewshub/v1/stores         -> all stores as JSON (client filters)
 *  POST /wp-json/reviewshub/v1/store-review    -> submit a user star rating (moderated)
 */
if (!defined('ABSPATH')) exit;

add_action('rest_api_init', function(){
    register_rest_route('reviewshub/v1', '/stores', array(
        'methods'  => 'GET',
        'callback' => 'rh_rest_get_stores',
        'permission_callback' => '__return_true',
    ));
    register_rest_route('reviewshub/v1', '/store-review', array(
        'methods'  => 'POST',
        'callback' => 'rh_rest_submit_review',
        'permission_callback' => '__return_true',
    ));
});

function rh_rest_get_stores($req){
    $q = new WP_Query(array(
        'post_type' => 'store',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'meta_value_num',
        'meta_key' => '_rh_store_rating',
        'order' => 'DESC',
    ));
    $out = array();
    while ($q->have_posts()){ $q->the_post(); $out[] = rh_get_store_data(get_post()); }
    wp_reset_postdata();

    // Sponsored stores float to the top (within that group, keep rating order).
    // A tier weight ensures featured > priority > basic among sponsors.
    $tierw = array('featured'=>3,'priority'=>2,'basic'=>1);
    usort($out, function($a,$b) use($tierw){
        $sa = $a['sponsored'] ? ($tierw[$a['sponsor_tier']] ?? 1) : 0;
        $sb = $b['sponsored'] ? ($tierw[$b['sponsor_tier']] ?? 1) : 0;
        if ($sa !== $sb) return $sb - $sa;           // sponsors first
        return ($b['rating'] <=> $a['rating']);       // then by rating
    });
    return rest_ensure_response($out);
}

function rh_rest_submit_review($req){
    $store_id = absint($req->get_param('store_id'));
    $rating   = floatval($req->get_param('rating'));
    $text     = sanitize_textarea_field((string)$req->get_param('text'));
    $name     = sanitize_text_field((string)$req->get_param('name'));

    if (!$store_id || get_post_type($store_id) !== 'store')
        return new WP_Error('bad_store','Invalid store', array('status'=>400));
    if ($rating < 1 || $rating > 5)
        return new WP_Error('bad_rating','Rating must be 1-5', array('status'=>400));

    // store as a moderated comment on the store post
    $cid = wp_insert_comment(array(
        'comment_post_ID' => $store_id,
        'comment_author'  => $name ?: 'Anonymous',
        'comment_content' => $text,
        'comment_approved'=> 0, // moderation queue
        'comment_type'    => 'rh_store_review',
        'comment_meta'    => array('rh_rating' => $rating),
    ));
    if (!$cid) return new WP_Error('fail','Could not save', array('status'=>500));
    add_comment_meta($cid, 'rh_rating', $rating);

    return rest_ensure_response(array('ok'=>true,'message'=>'Thanks! Your review is pending moderation.'));
}

/* Recalculate a store's aggregate user rating when a review comment is approved */
function rh_recalc_store_rating($store_id){
    $comments = get_comments(array(
        'post_id' => $store_id,
        'type' => 'rh_store_review',
        'status' => 'approve',
    ));
    $sum = 0; $n = 0;
    foreach ($comments as $c){
        $r = (float) get_comment_meta($c->comment_ID, 'rh_rating', true);
        if ($r){ $sum += $r; $n++; }
    }
    update_post_meta($store_id, '_rh_user_rating_avg', $n ? round($sum/$n, 1) : 0);
    update_post_meta($store_id, '_rh_user_rating_count', $n);
}
add_action('wp_set_comment_status', function($comment_id, $status){
    $c = get_comment($comment_id);
    if ($c && $c->comment_type === 'rh_store_review') rh_recalc_store_rating($c->comment_post_ID);
}, 10, 2);
add_action('comment_post', function($comment_id, $approved){
    $c = get_comment($comment_id);
    if ($c && $c->comment_type === 'rh_store_review' && $approved) rh_recalc_store_rating($c->comment_post_ID);
}, 10, 2);
