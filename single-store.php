<?php
/**
 * Single Store detail page.
 */
if(!defined('ABSPATH')) exit; get_header();
while (have_posts()) : the_post();
$d = rh_get_store_data(get_post());
$src = get_post_meta(get_the_ID(),'_rh_store_source_article',true);
?>
<div class="rh-grid">
  <div class="rh-content">
    <nav class="rh-breadcrumb" aria-label="Breadcrumb">
        <a href="<?php echo esc_url(home_url('/')); ?>">Home</a>
        <span>&rsaquo;</span>
        <a href="<?php echo esc_url(home_url('/stores/')); ?>">Stores</a>
        <span>&rsaquo;</span>
        <span class="rh-bc-current"><?php the_title(); ?></span>
    </nav>

    <div class="rh-store-head">
        <?php if($d['logo']): ?><img class="rh-store-logo" src="<?php echo esc_url($d['logo']); ?>" alt="<?php echo esc_attr($d['name']); ?> logo" width="60" height="60"><?php endif; ?>
        <div>
            <h1><?php the_title(); ?> Review<?php if($d['verified']): ?> <span class="rh-badge-verified">Verified</span><?php endif; ?></h1>
            <div class="rh-store-sub">
                <?php if($d['rating']): ?><span class="rh-score"><?php echo esc_html($d['rating']); ?>/10</span><?php endif; ?>
                <span class="rh-card-stars"><?php $st=(int)($d['stars']?:round($d['rating']/2)); echo str_repeat('★',$st).str_repeat('☆',5-$st); ?></span>
                <?php if($d['price']): ?><span class="rh-card-price"><?php echo esc_html($d['price']); ?></span><?php endif; ?>
                <?php if($d['type']): ?><span class="rh-card-type"><?php echo esc_html(ucfirst($d['type'])); ?></span><?php endif; ?>
            </div>
        </div>
    </div>

    <?php if($d['bestfor']): ?><p class="rh-bestfor">Best for: <?php echo esc_html($d['bestfor']); ?></p><?php endif; ?>

    <?php if($d['url']): ?>
        <a class="rh-visit" href="<?php echo esc_url($d['url']); ?>" target="_blank" rel="nofollow noopener">Visit <?php echo esc_html($d['name']); ?> &rarr;</a>
    <?php endif; ?>

    <div class="rh-entry"><?php the_content(); ?></div>

    <?php if($d['pros'] || $d['cons']): ?>
    <div class="rh-proscons">
        <?php if($d['pros']): ?><div class="rh-pros"><h4>Pros</h4><ul><?php foreach($d['pros'] as $p) echo '<li>'.esc_html($p).'</li>'; ?></ul></div><?php endif; ?>
        <?php if($d['cons']): ?><div class="rh-cons"><h4>Cons</h4><ul><?php foreach($d['cons'] as $c) echo '<li>'.esc_html($c).'</li>'; ?></ul></div><?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if($d['type']!=='online' && $d['lat'] && $d['lng']): ?>
    <h2>Location</h2>
    <div class="rh-dir-map"><div id="rhMap" data-lat="<?php echo esc_attr($d['lat']); ?>" data-lng="<?php echo esc_attr($d['lng']); ?>" data-name="<?php echo esc_attr($d['name']); ?>"></div></div>
    <script>
    document.addEventListener('DOMContentLoaded',function(){
      var el=document.getElementById('rhMap'); if(!el||typeof L==='undefined')return;
      var lat=parseFloat(el.dataset.lat),lng=parseFloat(el.dataset.lng);
      var m=L.map('rhMap').setView([lat,lng],12);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap'}).addTo(m);
      L.marker([lat,lng]).addTo(m).bindPopup(el.dataset.name).openPopup();
      setTimeout(function(){m.invalidateSize();},200);
    });
    </script>
    <?php endif; ?>

    <?php if($src): ?>
    <p class="rh-store-source">Featured in our guide: <a href="<?php echo esc_url(get_permalink($src)); ?>"><?php echo esc_html(get_the_title($src)); ?></a></p>
    <?php endif; ?>

    <!-- User reviews -->
    <h2>User reviews<?php if($d['usercount']): ?> <span class="rh-userrating"><?php echo esc_html($d['userrating']); ?> ★ (<?php echo (int)$d['usercount']; ?>)</span><?php endif; ?></h2>
    <?php echo rh_store_user_reviews_html(get_the_ID()); ?>

    <div class="rh-reviewform">
        <h3>Leave your review</h3>
        <div id="rhReviewMsg"></div>
        <form id="rhReviewForm" data-store="<?php echo (int)get_the_ID(); ?>">
            <div class="rh-rf-stars" id="rhRfStars">
                <?php for($i=1;$i<=5;$i++) echo '<span data-v="'.$i.'">☆</span>'; ?>
            </div>
            <input type="hidden" name="rating" id="rhRfRating" value="0">
            <input type="text" name="name" placeholder="Your name (optional)">
            <textarea name="text" rows="3" placeholder="Share your experience with this store..."></textarea>
            <button type="submit" class="rh-card-visit">Submit review</button>
        </form>
    </div>
    <script>
    (function(){
      var rating=0, stars=document.querySelectorAll('#rhRfStars span');
      stars.forEach(function(s){ s.addEventListener('click',function(){
        rating=+s.dataset.v; document.getElementById('rhRfRating').value=rating;
        stars.forEach(function(x){ x.textContent=(+x.dataset.v<=rating)?'★':'☆'; });
      });});
      var f=document.getElementById('rhReviewForm');
      f.addEventListener('submit',function(e){
        e.preventDefault();
        if(!rating){ document.getElementById('rhReviewMsg').textContent='Please select a star rating.'; return; }
        var fd=new FormData(f);
        fetch('<?php echo esc_url(rest_url('reviewshub/v1/store-review')); ?>',{
          method:'POST',
          headers:{'X-WP-Nonce':'<?php echo wp_create_nonce('wp_rest'); ?>'},
          body:fd
        }).then(function(r){return r.json();}).then(function(res){
          document.getElementById('rhReviewMsg').textContent=res.message||'Thank you!';
          f.reset(); rating=0; stars.forEach(function(x){x.textContent='☆';});
        }).catch(function(){ document.getElementById('rhReviewMsg').textContent='Something went wrong.'; });
      });
    })();
    </script>
  </div>
  <?php get_sidebar(); ?>
</div>
<?php endwhile; get_footer();

/* helper: list approved user reviews */
function rh_store_user_reviews_html($store_id){
    $comments = get_comments(array('post_id'=>$store_id,'type'=>'rh_store_review','status'=>'approve'));
    if (!$comments) return '<p class="rh-meta">No user reviews yet. Be the first to review.</p>';
    $h='<div class="rh-userreviews">';
    foreach($comments as $c){
        $r=(int)get_comment_meta($c->comment_ID,'rh_rating',true);
        $h.='<div class="rh-ur"><div class="rh-ur-top"><strong>'.esc_html($c->comment_author).'</strong> <span class="rh-card-stars">'.str_repeat('★',$r).str_repeat('☆',5-$r).'</span></div>';
        if($c->comment_content) $h.='<p>'.esc_html($c->comment_content).'</p>';
        $h.='</div>';
    }
    return $h.'</div>';
}
