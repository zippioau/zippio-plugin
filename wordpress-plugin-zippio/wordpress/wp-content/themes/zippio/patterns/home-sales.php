<?php
/**
 * Title: Home – compare, founder, pricing
 * Slug: zippio/home-sales
 * Categories: zippio
 */
$compare_yes = '<div><span class="z-compare-tick" aria-hidden="true">✓</span><span class="screen-reader-text">Yes</span></div>';
$compare_no  = '<div><span class="z-compare-no" aria-hidden="true">✕</span><span class="screen-reader-text">No</span></div>';
$compare_zia = '<div><span class="z-compare-tick" aria-hidden="true">✓</span><span class="z-compare-label">Zia</span></div>';
$compare_cols = array(
	'ServiceM8 booking pages',
	'Zapier + a form plugin',
	'AI phone receptionists',
	'Zippio + Zia',
);
$compare_rows = array(
	array( 'Enquiries go into ServiceM8', $compare_yes, $compare_yes, 'Some', $compare_yes ),
	array( 'AI chat on your website', $compare_no, $compare_no, 'Some', $compare_zia ),
	array( 'Form on your own site, in your style', 'Button to a ServiceM8 page', 'Depends on the plugin', 'Varies', $compare_yes ),
	array( 'Customers pick your quote times', $compare_yes, $compare_no, 'Some', $compare_yes ),
	array( 'Answers phone calls', 'Separate product', $compare_no, $compare_yes, 'Coming soon' ),
	array( 'Setup', 'You do it', 'Map every field yourself', 'Varies', 'Zia guides you, or we do it' ),
	array( 'Cost', 'Free', 'Two products to pay for', 'Often hundreds a month', '$19 a month + GST' ),
);
$install = 'mailto:' . ZIPPIO_EMAIL . '?subject=' . rawurlencode( 'Zippio professional install' ) . '&body=' . rawurlencode( "Name:\nBusiness name:\nWebsite:\nPhone:\n" );
?>
<!-- wp:group {"tagName":"section","align":"full","className":"z-section z-dark z-compare-sec","layout":{"type":"constrained"}} -->
<section id="compare" class="wp-block-group alignfull z-section z-dark z-compare-sec"><!-- wp:group {"className":"z-intro","layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group z-intro"><!-- wp:paragraph {"className":"z-eyebrow"} -->
<p class="z-eyebrow">How Zippio compares</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Most web forms just sit there. <span class="z-accent">Zippio talks back.</span></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"z-lead"} -->
<p class="z-lead">Zia chats to your customers, gets their details and puts the job in ServiceM8, while you’re still on the tools.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:html -->
<div class="z-compare-wrap"><table class="z-compare">
<colgroup><col class="z-compare-col-feature"><col><col><col><col></colgroup>
<thead><tr><td><span class="screen-reader-text">Feature</span></td>
<?php foreach ( $compare_cols as $i => $label ) : ?>
<th scope="col"<?php echo ( 3 === $i ) ? ' class="is-zip"' : ''; ?>><?php echo esc_html( $label ); ?></th>
<?php endforeach; ?>
</tr></thead>
<tbody>
<?php foreach ( $compare_rows as $r ) : ?>
<tr><th scope="row"><?php echo esc_html( $r[0] ); ?></th>
<?php
for ( $i = 1; $i <= 4; $i++ ) :
	$is_zip = ( 4 === $i );
	$cell   = $r[ $i ];
	?>
<td class="z-compare-cell<?php echo $is_zip ? ' is-zip' : ''; ?>" data-l="<?php echo esc_attr( $compare_cols[ $i - 1 ] ); ?>"><?php echo wp_kses_post( is_string( $cell ) && false !== strpos( $cell, '<' ) ? $cell : '<div>' . esc_html( $cell ) . '</div>' ); ?></td>
<?php endfor; ?>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<!-- /wp:html -->

<!-- wp:paragraph {"className":"z-compare-foot"} -->
<p class="z-compare-foot">Based on publicly available information as at January 2027. Features and prices of other products vary and may change. Zapier is a trade mark of Zapier, Inc. ServiceM8 is a trade mark of its owner. Zippio is not affiliated with either.</p>
<!-- /wp:paragraph --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"z-section z-forest","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull z-section z-forest"><!-- wp:paragraph {"className":"z-eyebrow"} -->
<p class="z-eyebrow">Built by tradies, for all tradies</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">ServiceM8 changed how we work. One gap was left.</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>We're tradies. We ran jobs on pen and paper for years, then found ServiceM8, and it cut our admin right down.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>But every night we were still copying website enquiries into it. Name. Number. Address. Job. Next one.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>ServiceM8 had the jobs sorted. Nothing was sorting the gap between our website and ServiceM8.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>So we built Zippio to close it. Now the enquiries put themselves in, and we get our nights back.</p>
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
