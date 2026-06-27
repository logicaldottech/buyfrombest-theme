<?php
/**
 * Reviews Hub - reader reviews on articles (WordPress comments + star ratings + schema)
 * Each comment can carry a 1-5 star rating (meta key: rh_rating).
 * Approved ratings feed an AggregateRating in the article schema.
 */
if (!defined('ABSPATH')) exit;

/* ---- Add a star-rating field to the comment form ---- */
function rh_review_comment_field($fields){
    $stars = '<p class="comment-form-rating"><label>Your rating</label>'
           .'<span class="rh-rate-input" id="rhRateInput">';
    for ($i=1;$i<=5;$i++) $stars .= '<span data-v="'.$i.'">&#9734;</span>';
    $stars .= '</span><input type="hidden" name="rh_rating" id="rhRatingVal" value="5"></p>';
    // place rating at the top of the comment fields
    return array('rh_rating'=>$stars) + $fields;
}
add_filter('comment_form_fields', 'rh_review_comment_field');

/* ---- Save the rating with the comment ---- */
function rh_review_save_rating($comment_id){
    if (isset($_POST['rh_rating'])){
        $r = max(1, min(5, (int)$_POST['rh_rating']));
        add_comment_meta($comment_id, 'rh_rating', $r);
    }
}
add_action('comment_post', 'rh_review_save_rating');

/* ---- Compute aggregate rating for a post from approved review comments ---- */
function rh_post_aggregate_rating($post_id){
    $comments = get_comments(array('post_id'=>$post_id,'status'=>'approve'));
    $sum=0; $n=0;
    foreach ($comments as $c){
        $r = (float) get_comment_meta($c->comment_ID,'rh_rating',true);
        if ($r>=1){ $sum+=$r; $n++; }
    }
    if (!$n) return null;
    return array('value'=>round($sum/$n,1), 'count'=>$n);
}

/* ---- Render the rating stars above a comment ---- */
function rh_review_comment_stars($comment_id){
    $r = (int) get_comment_meta($comment_id,'rh_rating',true);
    if ($r<1) return '';
    return '<span class="rh-comment-stars">'.str_repeat('★',$r).str_repeat('☆',5-$r).'</span>';
}

/* ---- Custom comment display (review style) ---- */
function rh_review_comment_template($comment, $args, $depth){
    $tag = ($args['style']==='div') ? 'div' : 'li';
    ?>
    <<?php echo $tag; ?> <?php comment_class('rh-review-item'); ?> id="comment-<?php comment_ID(); ?>">
        <div class="rh-review-item-head">
            <?php echo get_avatar($comment, 44, '', '', array('class'=>'rh-review-av')); ?>
            <div>
                <span class="rh-review-author"><?php comment_author(); ?></span>
                <?php echo rh_review_comment_stars(get_comment_ID()); ?>
                <span class="rh-review-date"><?php echo get_comment_date(); ?></span>
            </div>
        </div>
        <div class="rh-review-text"><?php comment_text(); ?></div>
    <?php
    // note: closing tag handled by walker
}

/* ---- Star-picker JS for the comment form ---- */
function rh_review_form_js(){
    if (!is_singular('post')) return;
    ?>
    <script>
    (function(){
        var box=document.getElementById('rhRateInput'); if(!box) return;
        var stars=box.querySelectorAll('span'), val=document.getElementById('rhRatingVal'), cur=5;
        function paint(n){ stars.forEach(function(s){ s.innerHTML = (+s.dataset.v<=n)?'&#9733;':'&#9734;'; }); }
        stars.forEach(function(s){
            s.addEventListener('click',function(){ cur=+s.dataset.v; val.value=cur; paint(cur); });
            s.addEventListener('mouseenter',function(){ paint(+s.dataset.v); });
        });
        box.addEventListener('mouseleave',function(){ paint(cur); });
        paint(cur);
    })();
    </script>
    <?php
}
add_action('wp_footer', 'rh_review_form_js');
