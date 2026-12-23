<?php
/**
 * Title: Home – compare, founder, pricing
 * Slug: zippio/home-sales
 * Categories: zippio
 */
$y = '<span class="yes" role="img" aria-label="Yes"></span>';
$n = '<span class="no" role="img" aria-label="No"></span>';
$rows = array(
	array( 'No more copying enquiries into ServiceM8', $y, $y, $y ),
	array( 'Form sits on your own website', 'Button linking to a ServiceM8 page', $y, $y ),
	array( "Matches your website's look", $n, 'Depends on form plugin', $y ),
	array( 'Customers pick your quote times', $y, $n, $y ),
	array( 'Address autocomplete', $n, 'Depends on form plugin', $y ),
	array( 'One product, no extra accounts', $y, 'Zapier + form plugin', $y ),
	array( 'Setup', 'Set up inside ServiceM8', 'Map every field yourself', 'Guided wizard, or we do it' ),
	array( 'Cost', 'Free', 'Paid Zapier plan + form plugin', '$19/month' ),
);
$install = 'mailto:' . ZIPPIO_EMAIL . '?subject=' . rawurlencode( 'Zippio professional install' ) . '&body=' . rawurlencode( "Name:\nBusiness name:\nWebsite:\nPhone:\n" );
?>
<!-- wp:group {"tagName":"section","align":"full","className":"z-section z-paper","layout":{"type":"constrained"}} -->
<section id="compare" class="wp-block-group alignfull z-section z-paper"><!-- wp:group {"className":"z-intro","layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group z-intro"><!-- wp:paragraph {"className":"z-eyebrow"} -->
<p class="z-eyebrow">How Zippio compares</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">No extra plugins. No setup headaches.</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"z-muted"} -->
<p class="z-muted">There are other ways to get web enquiries into ServiceM8. Zippio is the one built to do it all, on your own site.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:html -->
<div class="z-compare-wrap"><table class="z-compare">
<thead><tr><th scope="col"><span class="screen-reader-text">Feature</span></th><th scope="col">ServiceM8 booking pages</th><th scope="col">Zapier + a form plugin</th><th scope="col" class="is-zip">Zippio</th></tr></thead>
<tbody>
<?php foreach ( $rows as $r ) : ?>
<tr><th scope="row"><?php echo esc_html( $r[0] ); ?></th><td><?php echo wp_kses_post( $r[1] ); ?></td><td><?php echo wp_kses_post( $r[2] ); ?></td><td class="is-zip"><?php echo wp_kses_post( $r[3] ); ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<!-- /wp:html -->

<!-- wp:paragraph {"className":"z-small z-muted"} -->
<p class="z-small z-muted">Based on publicly available information as at November 2026. Zapier is a trade mark of Zapier, Inc. ServiceM8 is a trade mark of its owner. Zippio is not affiliated with either.</p>
<!-- /wp:paragraph --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"z-section z-forest","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull z-section z-forest"><!-- wp:paragraph {"className":"z-eyebrow"} -->
<p class="z-eyebrow">Built by a tradie, for all tradies</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"z-quote"} -->
<p class="z-quote">"I built Zippio for my own business because I was sick of copying enquiries into ServiceM8 every night. My nights are now free and my business's efficiency is up by 30%."</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><strong>Justin Butler</strong>, founder, 30 years in the building industry</p>
<!-- /wp:paragraph --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"z-section z-paper","layout":{"type":"constrained"}} -->
<section id="pricing" class="wp-block-group alignfull z-section z-paper"><!-- wp:group {"className":"z-intro","layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group z-intro"><!-- wp:paragraph {"className":"z-eyebrow"} -->
<p class="z-eyebrow">Pricing</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">One simple plan. Try it free for 7 days.</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:columns {"className":"z-pricing"} -->
<div class="wp-block-columns z-pricing"><!-- wp:column {"width":"62%"} -->
<div class="wp-block-column" style="flex-basis:62%"><!-- wp:group {"className":"z-plan is-main","layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group z-plan is-main"><!-- wp:html -->
<div style="display:flex;align-items:center;gap:10px"><svg width="32" height="32" viewBox="0 0 120 120" aria-hidden="true"><rect width="120" height="120" rx="28" fill="#A3E635"></rect><path d="M38 38 L60 60 L38 82 M62 38 L84 60 L62 82" fill="none" stroke="#111827" stroke-width="13" stroke-linecap="round" stroke-linejoin="round"></path></svg><h3 style="margin:0;font-family:var(--wp--preset--font-family--heading);font-size:28px;letter-spacing:-0.03em">Zippio Web Form</h3></div>
<p class="z-price">$19 <small>/ month</small></p>
<p class="z-or">or $189 a year <span class="z-save">Save $39</span> &nbsp;·&nbsp; AUD, GST not included. One licence per website.</p>
<!-- /wp:html -->

<!-- wp:list {"className":"z-ticks"} -->
<ul class="wp-block-list z-ticks"><!-- wp:list-item -->
<li>Unlimited enquiries to ServiceM8</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Customers book your quote times</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Address autocomplete</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Spam protection</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Customer confirmation emails</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Updates and email support</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( ZIPPIO_BUY_MONTHLY ); ?>">Start free trial – monthly</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-z-ghost"} -->
<div class="wp-block-button is-style-z-ghost"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( ZIPPIO_BUY_YEARLY ); ?>">Start free trial – yearly</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:paragraph {"className":"z-or"} -->
<p class="z-or">7 days free, then billed to your card. Secure checkout by Freemius.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"38%"} -->
<div class="wp-block-column" style="flex-basis:38%"><!-- wp:group {"className":"z-plan is-side","layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group z-plan is-side"><!-- wp:paragraph {"className":"z-eyebrow"} -->
<p class="z-eyebrow">Optional add-on</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Professional install</h3>
<!-- /wp:heading -->

<!-- wp:html -->
<p class="z-price">$275 <small>one-off</small></p>
<!-- /wp:html -->

<!-- wp:paragraph {"className":"z-muted"} -->
<p class="z-muted">We install Zippio, style your form to match your website and get you connected to ServiceM8. Pay online, tell us about your business, and we do the rest. Started yourself and got stuck? Book it any time. AUD, GST not included.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-z-ink"} -->
<div class="wp-block-button is-style-z-ink"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( zippio_install_url() ); ?>">Book and pay for an install</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->
