<?php
/**
 * Template Name: Advertise With Us
 * Pricing tiers + contact form for stores who want a sponsored placement.
 */
if(!defined('ABSPATH')) exit; get_header();
$to = get_option('admin_email');
$sent = false; $err = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['rh_adv_nonce']) && wp_verify_nonce($_POST['rh_adv_nonce'],'rh_adv')) {
    $name = sanitize_text_field($_POST['adv_name'] ?? '');
    $email= sanitize_email($_POST['adv_email'] ?? '');
    $store= sanitize_text_field($_POST['adv_store'] ?? '');
    $tier = sanitize_text_field($_POST['adv_tier'] ?? '');
    $msg  = sanitize_textarea_field($_POST['adv_msg'] ?? '');
    if ($name && $email && $store) {
        $body = "New advertising enquiry\n\nName: $name\nEmail: $email\nStore/Website: $store\nTier: $tier\n\nMessage:\n$msg";
        wp_mail($to, 'Advertising enquiry: '.$store, $body, array('Reply-To: '.$email));
        $sent = true;
    } else { $err = 'Please fill in your name, email, and store name.'; }
}
?>
<div class="rh-content rh-adv" style="max-width:880px;margin:0 auto;padding:0 22px">
    <h1>Advertise with us</h1>
    <p class="rh-adv-intro">Want your store seen by buyers who are ready to purchase? Get a featured, clearly-labeled sponsored placement across our store finder, buying guides, and homepage. Every paid placement is shown with a transparent "Sponsored" label, so readers trust it and it stays compliant with Google and FTC rules.</p>

    <div class="rh-adv-tiers">
        <div class="rh-adv-tier">
            <h3>Basic</h3>
            <p class="rh-adv-price">Priority sort</p>
            <ul>
                <li>Ranked above non-paid stores in the Store Finder</li>
                <li>"Sponsored" badge on your card</li>
                <li>Standard listing details</li>
            </ul>
        </div>
        <div class="rh-adv-tier rh-adv-pop">
            <span class="rh-adv-flag">Most popular</span>
            <h3>Priority</h3>
            <p class="rh-adv-price">Top pin + badge</p>
            <ul>
                <li>Pinned to the top of the Store Finder</li>
                <li>"Sponsored" badge + highlighted card</li>
                <li>Priority in your category</li>
            </ul>
        </div>
        <div class="rh-adv-tier">
            <h3>Featured</h3>
            <p class="rh-adv-price">Spotlight everywhere</p>
            <ul>
                <li>Featured spotlight box on the homepage</li>
                <li>Spotlight at the top of relevant buying guides</li>
                <li>Top pin in the Store Finder + badge</li>
                <li>Custom promo tagline</li>
            </ul>
        </div>
    </div>

    <h2>Get in touch</h2>
    <?php if ($sent): ?>
        <div class="rh-adv-success">Thanks! Your enquiry has been sent. We will get back to you shortly.</div>
    <?php else: ?>
        <?php if ($err): ?><div class="rh-adv-err"><?php echo esc_html($err); ?></div><?php endif; ?>
        <form method="post" class="rh-adv-form">
            <?php wp_nonce_field('rh_adv','rh_adv_nonce'); ?>
            <div class="rh-adv-row">
                <input type="text" name="adv_name" placeholder="Your name *" required>
                <input type="email" name="adv_email" placeholder="Your email *" required>
            </div>
            <input type="text" name="adv_store" placeholder="Store / website name *" required>
            <select name="adv_tier">
                <option value="">Which placement are you interested in?</option>
                <option>Basic (priority sort)</option>
                <option>Priority (top pin + badge)</option>
                <option>Featured (spotlight everywhere)</option>
                <option>Not sure yet</option>
            </select>
            <textarea name="adv_msg" rows="4" placeholder="Tell us about your store and what you are looking for..."></textarea>
            <button type="submit" class="rh-card-visit">Send enquiry</button>
        </form>
    <?php endif; ?>

    <p class="rh-adv-note">We keep editorial reviews independent. Paid placements are always labeled "Sponsored" and never change our honest ratings or rankings of stores in our written reviews.</p>
</div>
<?php get_footer(); ?>
