<?php if(!defined('ABSPATH')) exit;
if (post_password_required()) return;
?>
<div class="rh-comments">
    <?php if (have_comments()) : ?>
        <ol class="rh-review-list">
            <?php wp_list_comments(array(
                'callback' => 'rh_review_comment_template',
                'style'    => 'ol',
            )); ?>
        </ol>
        <?php the_comments_navigation(); ?>
    <?php endif; ?>

    <?php
    comment_form(array(
        'title_reply' => 'Leave your review',
        'label_submit'=> 'Submit review',
        'comment_field' => '<p class="comment-form-comment"><label for="comment">Your review</label>'
            .'<textarea id="comment" name="comment" rows="4" required placeholder="Share your experience..."></textarea></p>',
        'class_submit'=> 'rh-card-visit',
    ));
    ?>
</div>
