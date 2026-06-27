<?php
/**
 * Template Name: Store Directory
 * The /stores/ interactive store finder: search + filter + sort + compare + map.
 */
if(!defined('ABSPATH')) exit; get_header();

$cats = get_categories(array('parent'=>0,'hide_empty'=>0,'exclude'=>get_cat_ID('Uncategorized')));

// quick server-side stats for the hero
$all_stores = new WP_Query(array('post_type'=>'store','posts_per_page'=>-1,'fields'=>'ids'));
$store_ids = $all_stores->posts; wp_reset_postdata();
$total = count($store_ids); $sumr=0; $nr=0; $verified=0;
foreach ($store_ids as $sid){
    $r=(float)get_post_meta($sid,'_rh_store_rating',true);
    if($r){$sumr+=$r;$nr++;}
    if(function_exists('rh_store_is_sponsored') && get_post_meta($sid,'_rh_store_verified',true)==='1') $verified++;
}
$avg = $nr? round($sumr/$nr,1) : 0;
?>
<section class="rh-dir-hero">
    <span class="rh-dir-eyebrow">Independent store directory</span>
    <h1>Store Finder</h1>
    <p>Search, filter, and compare the best websites and local shops to buy gear, ranked on price, trust, shipping, and selection.</p>
    <div class="rh-dir-search">
        <span class="rh-dir-search-ico"><?php echo reviewshub_icon('compass'); ?></span>
        <input type="search" id="rhSearch" placeholder="Search stores, brands, or categories...">
    </div>
    <div class="rh-dir-quick">
        <span class="rh-dir-quick-label">Show me:</span>
        <button class="rh-chip is-active" data-type="all">All stores</button>
        <button class="rh-chip" data-quick="top">Top rated</button>
        <button class="rh-chip" data-quick="verified">Verified</button>
        <button class="rh-chip" data-quick="budget">Budget pick</button>
    </div>

    <div class="rh-dir-stats">
        <div class="rh-dir-stat"><strong><?php echo (int)$total; ?></strong><span>Stores reviewed</span></div>
        <div class="rh-dir-stat"><strong><?php echo esc_html($avg); ?></strong><span>Average rating</span></div>
        <div class="rh-dir-stat"><strong><?php echo (int)$verified; ?></strong><span>Verified stores</span></div>
        <div class="rh-dir-stat"><strong><?php echo count($cats); ?></strong><span>Categories</span></div>
    </div>
</section>

<div class="rh-dir-wrap">
    <aside class="rh-dir-filters">
        <div class="rh-filt-header">
            <h2>Filters</h2>
            <button class="rh-filt-reset" id="rhReset">Reset</button>
        </div>
        <div class="rh-filt-group">
            <h3>Category</h3>
            <select id="rhFiltCat">
                <option value="">All categories</option>
                <?php foreach($cats as $c) printf('<option value="%s">%s</option>', esc_attr($c->slug), esc_html($c->name)); ?>
            </select>
        </div>
        <div class="rh-filt-group">
            <h3>Minimum rating</h3>
            <input type="range" id="rhFiltRating" min="0" max="10" step="1" value="0">
            <div class="rh-filt-rangeval"><span id="rhRatingVal">Any rating</span></div>
        </div>
        <div class="rh-filt-group">
            <h3>Price level</h3>
            <select id="rhFiltPrice">
                <option value="">Any price</option>
                <option value="$">$ (budget)</option>
                <option value="$$">$$ (mid-range)</option>
                <option value="$$$">$$$ (premium)</option>
            </select>
        </div>
        <div class="rh-filt-group">
            <label class="rh-check"><input type="checkbox" id="rhFiltVerified"> <span>Verified stores only</span></label>
        </div>
        <div class="rh-filt-group">
            <h3>Sort by</h3>
            <select id="rhSort">
                <option value="rating">Highest rated</option>
                <option value="name">Name (A to Z)</option>
                <option value="price-low">Price (low to high)</option>
            </select>
        </div>
    </aside>

    <div class="rh-dir-main">
        <?php
        $dir_sponsor = function_exists('rh_get_top_sponsor') ? rh_get_top_sponsor(0) : null;
        if ($dir_sponsor) echo rh_render_spotlight($dir_sponsor);
        ?>

        <div class="rh-dir-bar">
            <span id="rhCount" class="rh-dir-count">Loading stores...</span>
            <div class="rh-dir-bar-right">
                <div id="rhActiveFilters" class="rh-active-filters"></div>
                <div class="rh-view-toggle">
                    <button id="rhViewGrid" class="rh-view-btn is-active" title="Grid view" aria-label="Grid view">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                    </button>
                    <button id="rhViewList" class="rh-view-btn" title="List view" aria-label="List view">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><rect x="3" y="4" width="18" height="3" rx="1"/><rect x="3" y="10.5" width="18" height="3" rx="1"/><rect x="3" y="17" width="18" height="3" rx="1"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <div id="rhResults" class="rh-dir-grid">
            <?php for($i=0;$i<6;$i++): ?><div class="rh-skel"></div><?php endfor; ?>
        </div>

        <?php echo do_shortcode('[rh_ad slot="stores"]'); ?>
    </div>
</div>

<!-- Compare bar -->
<div id="rhCompareBar" class="rh-compare-bar" hidden>
    <div class="rh-cb-inner">
        <span class="rh-cb-label">Compare:</span>
        <div id="rhCompareItems" class="rh-cb-items"></div>
        <button id="rhCompareBtn" class="rh-cb-btn">Compare now</button>
        <button id="rhCompareClear" class="rh-cb-clear">Clear</button>
    </div>
</div>

<!-- Compare modal -->
<div id="rhCompareModal" class="rh-modal" hidden>
    <div class="rh-modal-box">
        <button class="rh-modal-close" id="rhModalClose">&times;</button>
        <h2>Store comparison</h2>
        <div id="rhCompareTable" class="rh-table-wrap"></div>
    </div>
</div>

<script>
window.RH_STORES_API = "<?php echo esc_url(rest_url('reviewshub/v1/stores')); ?>";
</script>
<?php get_footer(); ?>
