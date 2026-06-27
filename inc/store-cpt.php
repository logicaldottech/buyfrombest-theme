<?php
/**
 * Reviews Hub - Store custom post type (central store directory database)
 * Each reviewed website/store is one `store` post.
 */
if (!defined('ABSPATH')) exit;

/* ---- Register CPT ---- */
function rh_register_store_cpt(){
    register_post_type('store', array(
        'labels' => array(
            'name' => 'Stores', 'singular_name' => 'Store',
            'add_new_item' => 'Add New Store', 'edit_item' => 'Edit Store',
            'all_items' => 'All Stores', 'menu_name' => 'Stores',
        ),
        'public' => true,
        'has_archive' => false, // we use a custom /stores/ page template instead
        'show_in_rest' => true,
        'menu_icon' => 'dashicons-store',
        'rewrite' => array('slug' => 'store'),
        'supports' => array('title','editor','thumbnail','excerpt'),
        'taxonomies' => array('category'), // reuse existing categories
    ));
}
add_action('init', 'rh_register_store_cpt');

/* ---- Store meta fields ---- */
function rh_store_meta_keys(){
    return array(
        '_rh_store_url'      => 'Website URL',
        '_rh_store_rating'   => 'Rating (0-10)',
        '_rh_store_stars'    => 'Stars (0-5)',
        '_rh_store_price'    => 'Price level ($, $$, $$$)',
        '_rh_store_type'     => 'Type (online | physical | both)',
        '_rh_store_regions'  => 'Ships to regions (comma separated)',
        '_rh_store_city'     => 'City',
        '_rh_store_state'    => 'State / Region',
        '_rh_store_lat'      => 'Latitude',
        '_rh_store_lng'      => 'Longitude',
        '_rh_store_verified' => 'Verified (0/1)',
        '_rh_store_bestfor'  => 'Best for',
        '_rh_store_pros'     => 'Pros (pipe | separated)',
        '_rh_store_cons'     => 'Cons (pipe | separated)',
        '_rh_store_sponsored'=> 'Sponsored (0/1)',
        '_rh_store_sponsor_tier' => 'Sponsor tier (featured|priority|basic)',
        '_rh_store_sponsor_until'=> 'Sponsored until (YYYY-MM-DD)',
        '_rh_store_sponsor_blurb'=> 'Sponsor tagline (short promo line)',
    );
}

/* Is this store an active (non-expired) sponsor? */
function rh_store_is_sponsored($post_id){
    if (get_post_meta($post_id,'_rh_store_sponsored',true)!=='1') return false;
    $until = get_post_meta($post_id,'_rh_store_sponsor_until',true);
    if ($until){
        // compare dates as strings YYYY-MM-DD (no time funcs needed for plain compare)
        $today = current_time('Y-m-d');
        if ($until < $today) return false;
    }
    return true;
}

/* ---- Admin meta box ---- */
add_action('add_meta_boxes', function(){
    add_meta_box('rh_store_details','Store details','rh_store_metabox_html','store','normal','high');
});

function rh_store_metabox_html($post){
    wp_nonce_field('rh_store_save','rh_store_nonce');
    $get = function($k) use($post){ return get_post_meta($post->ID,$k,true); };
    ?>
    <style>
    .rh-sm{display:grid;grid-template-columns:1fr 1fr;gap:14px}
    .rh-sm label{display:block;font-weight:600;margin-bottom:3px;font-size:13px}
    .rh-sm input,.rh-sm select,.rh-sm textarea{width:100%}
    .rh-sm .full{grid-column:1 / -1}
    .rh-sm .hint{color:#777;font-weight:400;font-size:11px}
    </style>
    <div class="rh-sm">
        <div class="full"><label>Website URL</label>
            <input type="url" name="_rh_store_url" value="<?php echo esc_attr($get('_rh_store_url')); ?>" placeholder="https://example.com"></div>

        <div><label>Rating (0-10)</label>
            <input type="number" step="0.1" min="0" max="10" name="_rh_store_rating" value="<?php echo esc_attr($get('_rh_store_rating')); ?>"></div>
        <div><label>Stars (0-5)</label>
            <input type="number" step="1" min="0" max="5" name="_rh_store_stars" value="<?php echo esc_attr($get('_rh_store_stars')); ?>"></div>

        <div><label>Price level</label>
            <select name="_rh_store_price">
                <?php foreach(array('','$','$$','$$$','$$$$') as $p){ printf('<option value="%s"%s>%s</option>',esc_attr($p),selected($get('_rh_store_price'),$p,false),$p?:'—'); } ?>
            </select></div>
        <div><label>Type</label>
            <select name="_rh_store_type">
                <?php foreach(array('online','physical','both') as $t){ printf('<option value="%s"%s>%s</option>',esc_attr($t),selected($get('_rh_store_type'),$t,false),ucfirst($t)); } ?>
            </select></div>

        <div class="full"><label>Ships to regions <span class="hint">(comma separated, e.g. USA, Canada)</span></label>
            <input type="text" name="_rh_store_regions" value="<?php echo esc_attr($get('_rh_store_regions')); ?>" placeholder="USA, Canada"></div>

        <div><label>City <span class="hint">(physical)</span></label>
            <input type="text" name="_rh_store_city" value="<?php echo esc_attr($get('_rh_store_city')); ?>"></div>
        <div><label>State / Region</label>
            <input type="text" name="_rh_store_state" value="<?php echo esc_attr($get('_rh_store_state')); ?>"></div>

        <div><label>Latitude <span class="hint">(physical, for map)</span></label>
            <input type="text" name="_rh_store_lat" value="<?php echo esc_attr($get('_rh_store_lat')); ?>" placeholder="40.7128"></div>
        <div><label>Longitude</label>
            <input type="text" name="_rh_store_lng" value="<?php echo esc_attr($get('_rh_store_lng')); ?>" placeholder="-74.0060"></div>

        <div><label>Best for</label>
            <input type="text" name="_rh_store_bestfor" value="<?php echo esc_attr($get('_rh_store_bestfor')); ?>" placeholder="Budget buyers"></div>
        <div><label>Verified</label>
            <select name="_rh_store_verified">
                <option value="0" <?php selected($get('_rh_store_verified'),'0'); ?>>No</option>
                <option value="1" <?php selected($get('_rh_store_verified'),'1'); ?>>Yes</option>
            </select></div>

        <div class="full"><label>Pros <span class="hint">(pipe | separated)</span></label>
            <input type="text" name="_rh_store_pros" value="<?php echo esc_attr($get('_rh_store_pros')); ?>" placeholder="Fast shipping|Great prices|Good support"></div>
        <div class="full"><label>Cons <span class="hint">(pipe | separated)</span></label>
            <input type="text" name="_rh_store_cons" value="<?php echo esc_attr($get('_rh_store_cons')); ?>" placeholder="Limited selection|No financing"></div>
    </div>

    <hr style="margin:18px 0">
    <h3 style="margin:0 0 10px">Paid placement (Sponsored)</h3>
    <p class="hint" style="margin:0 0 12px">Turn this on when a store pays for promotion. A clear "Sponsored" label is shown automatically (required by Google/FTC).</p>
    <div class="rh-sm">
        <div><label>Sponsored</label>
            <select name="_rh_store_sponsored">
                <option value="0" <?php selected($get('_rh_store_sponsored'),'0'); ?>>No</option>
                <option value="1" <?php selected($get('_rh_store_sponsored'),'1'); ?>>Yes</option>
            </select></div>
        <div><label>Tier</label>
            <select name="_rh_store_sponsor_tier">
                <?php foreach(array('basic'=>'Basic (priority sort)','priority'=>'Priority (top pin + badge)','featured'=>'Featured (spotlight everywhere)') as $v=>$lbl){ printf('<option value="%s"%s>%s</option>',esc_attr($v),selected($get('_rh_store_sponsor_tier'),$v,false),esc_html($lbl)); } ?>
            </select></div>
        <div><label>Sponsored until <span class="hint">(auto-expires after this date)</span></label>
            <input type="date" name="_rh_store_sponsor_until" value="<?php echo esc_attr($get('_rh_store_sponsor_until')); ?>"></div>
        <div class="full"><label>Sponsor tagline <span class="hint">(short promo line shown in featured box)</span></label>
            <input type="text" name="_rh_store_sponsor_blurb" value="<?php echo esc_attr($get('_rh_store_sponsor_blurb')); ?>" placeholder="Free shipping + 0% financing this month"></div>
    </div>
    <?php
}

add_action('save_post_store', function($post_id){
    if (!isset($_POST['rh_store_nonce']) || !wp_verify_nonce($_POST['rh_store_nonce'],'rh_store_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post',$post_id)) return;
    foreach (array_keys(rh_store_meta_keys()) as $k){
        if (isset($_POST[$k])) update_post_meta($post_id, $k, sanitize_text_field($_POST[$k]));
    }
});

/* =====================================================================
 *  Stores list table: add Rating + Sponsored columns with a 1-click toggle
 * ===================================================================== */
add_filter('manage_store_posts_columns', function($cols){
    $new = array();
    foreach ($cols as $k=>$v){
        $new[$k] = $v;
        if ($k==='title'){ $new['rh_rating']='Rating'; $new['rh_sponsored']='Sponsored'; }
    }
    return $new;
});

add_action('manage_store_posts_custom_column', function($col, $post_id){
    if ($col==='rh_rating'){
        $r = get_post_meta($post_id,'_rh_store_rating',true);
        echo $r ? esc_html($r).'/10' : '&mdash;';
    }
    if ($col==='rh_sponsored'){
        $on = rh_store_is_sponsored($post_id);
        $url = wp_nonce_url(admin_url('admin-post.php?action=rh_toggle_sponsor&store='.$post_id), 'rh_toggle_'.$post_id);
        $label = $on ? 'Sponsored: ON' : 'Sponsored: off';
        $cls   = $on ? 'rh-spon-on' : 'rh-spon-off';
        echo '<a href="'.esc_url($url).'" class="button button-small '.$cls.'">'.$label.'</a>';
    }
}, 10, 2);

/* Inline style for the toggle button */
add_action('admin_head', function(){
    $screen = get_current_screen();
    if (!$screen || $screen->post_type!=='store') return;
    echo '<style>
      .rh-spon-on{background:#0b6b53!important;border-color:#0b6b53!important;color:#fff!important}
      .rh-spon-off{color:#666}
      .column-rh_sponsored{width:130px}.column-rh_rating{width:80px}
    </style>';
});

/* Handle the toggle click */
add_action('admin_post_rh_toggle_sponsor', function(){
    $id = isset($_GET['store']) ? absint($_GET['store']) : 0;
    if (!$id || !current_user_can('edit_post',$id)) wp_die('Not allowed');
    check_admin_referer('rh_toggle_'.$id);
    $cur = get_post_meta($id,'_rh_store_sponsored',true)==='1';
    update_post_meta($id,'_rh_store_sponsored', $cur ? '0' : '1');
    // when turning ON, default tier to priority if none set
    if (!$cur && !get_post_meta($id,'_rh_store_sponsor_tier',true)){
        update_post_meta($id,'_rh_store_sponsor_tier','priority');
    }
    wp_safe_redirect(wp_get_referer() ?: admin_url('edit.php?post_type=store'));
    exit;
});

/* ---- Helper: assemble a store's full data array (used by REST + templates) ---- */
function rh_get_store_data($post){
    $id = $post->ID;
    $url = get_post_meta($id,'_rh_store_url',true);
    $host = $url ? parse_url($url, PHP_URL_HOST) : '';
    $cats = wp_get_post_terms($id,'category',array('fields'=>'names'));
    $catslugs = wp_get_post_terms($id,'category',array('fields'=>'slugs'));
    return array(
        'id'        => $id,
        'name'      => get_the_title($id),
        'permalink' => get_permalink($id),
        'url'       => $url,
        'logo'      => $host ? 'https://www.google.com/s2/favicons?domain='.rawurlencode($host).'&sz=64' : '',
        'rating'    => (float) get_post_meta($id,'_rh_store_rating',true),
        'stars'     => (int) get_post_meta($id,'_rh_store_stars',true),
        'price'     => get_post_meta($id,'_rh_store_price',true),
        'type'      => get_post_meta($id,'_rh_store_type',true) ?: 'online',
        'regions'   => array_filter(array_map('trim', explode(',', (string)get_post_meta($id,'_rh_store_regions',true)))),
        'city'      => get_post_meta($id,'_rh_store_city',true),
        'state'     => get_post_meta($id,'_rh_store_state',true),
        'lat'       => get_post_meta($id,'_rh_store_lat',true),
        'lng'       => get_post_meta($id,'_rh_store_lng',true),
        'verified'  => get_post_meta($id,'_rh_store_verified',true)==='1',
        'bestfor'   => get_post_meta($id,'_rh_store_bestfor',true),
        'pros'      => array_filter(array_map('trim', explode('|', (string)get_post_meta($id,'_rh_store_pros',true)))),
        'cons'      => array_filter(array_map('trim', explode('|', (string)get_post_meta($id,'_rh_store_cons',true)))),
        'excerpt'   => wp_strip_all_tags(get_the_excerpt($id)),
        'categories'=> $cats,
        'catslugs'  => $catslugs,
        'userrating'=> (float) get_post_meta($id,'_rh_user_rating_avg',true),
        'usercount' => (int) get_post_meta($id,'_rh_user_rating_count',true),
        'sponsored' => rh_store_is_sponsored($id),
        'sponsor_tier' => get_post_meta($id,'_rh_store_sponsor_tier',true) ?: 'basic',
        'sponsor_blurb'=> get_post_meta($id,'_rh_store_sponsor_blurb',true),
    );
}
