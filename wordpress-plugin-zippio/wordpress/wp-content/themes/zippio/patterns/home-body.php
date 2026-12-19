<?php
/**
 * Title: Home – problem, how it works, features
 * Slug: zippio/home-body
 * Categories: zippio
 */
$zi = function ( $path ) {
	return '<span class="z-ico"><svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true">' . $path . '</svg></span>';
};
$s = 'fill="none" stroke="#A3E635" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';
$features = array(
	array( "You're in control", 'You choose the days and times you quote. Customers book themselves in, straight into ServiceM8. No more Mary calling about a spider while you\'re up a ladder.', '<path d="M12 7v5l3 2" ' . $s . '/><circle cx="12" cy="12" r="9" ' . $s . '/>' ),
	array( 'Address autocomplete', 'Customers pick their address as they type, so every job maps and routes correctly.', '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z" ' . $s . '/><circle cx="12" cy="9.5" r="2.5" ' . $s . '/>' ),
	array( 'Spam protection', 'Google reCAPTCHA stops bots before they reach your job list.', '<path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6l7-3z" ' . $s . '/><path d="M9 12l2 2 4-4" ' . $s . '/>' ),
	array( 'Customer confirmation', 'Customers get a "thanks, we\'ve got your enquiry" email straight away.', '<rect x="3" y="5" width="18" height="14" rx="2" ' . $s . '/><path d="M3 7l9 6 9-6" ' . $s . '/>' ),
	array( 'Looks like your website', 'Pick a ready-made look, add your colours and watch the live preview. It uses your website\'s own font, so it fits right in. No code needed.', '<circle cx="12" cy="12" r="9" ' . $s . '/><path d="M12 3v18M3 12h18" ' . $s . '/>' ),
	array( 'Guided setup', 'A step-by-step wizard gets your first form live without a developer.', '<path d="M9 6h11M9 12h11M9 18h11M4 6l1 1 2-2M4 12l1 1 2-2M4 18l1 1 2-2" ' . $s . '/>' ),
);
?>
<!-- wp:group {"tagName":"section","align":"full","className":"z-section","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull z-section"><!-- wp:group {"className":"z-intro","layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group z-intro"><!-- wp:paragraph {"className":"z-eyebrow"} -->
<p class="z-eyebrow">The problem</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Copy. Paste. Repeat.</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"z-grid-3","layout":{"type":"default"}} -->
<div class="wp-block-group z-grid-3"><!-- wp:group {"className":"z-card","layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group z-card"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Leads go cold</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Leave an enquiry in the inbox for a day and someone else quotes it first. Some never get seen at all: they land in spam.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"z-card","layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group z-card"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Your nights go on data entry</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Name, phone, address, notes. Retyped into ServiceM8. Every. Single. Time.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"z-card","layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group z-card"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Typos cost jobs</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>One wrong digit and it's a dead phone number or a wasted trip.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"z-section z-paper","layout":{"type":"constrained"}} -->
<section id="how" class="wp-block-group alignfull z-section z-paper"><!-- wp:group {"className":"z-intro","layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group z-intro"><!-- wp:paragraph {"className":"z-eyebrow"} -->
<p class="z-eyebrow">How it works</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Three steps, then it runs itself.</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"z-grid-3","layout":{"type":"default"}} -->
<div class="wp-block-group z-grid-3"><!-- wp:group {"className":"z-card","layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group z-card"><!-- wp:paragraph {"className":"z-num"} -->
<p class="z-num">1</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Install Zippio</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Add the plugin to your WordPress site. A setup wizard walks you through it.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"z-card","layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group z-card"><!-- wp:paragraph {"className":"z-num"} -->
<p class="z-num">2</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Connect ServiceM8</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Click Connect and log in with your normal ServiceM8 account. We never see your password.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"z-card","layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group z-card"><!-- wp:paragraph {"className":"z-num is-lime"} -->
<p class="z-num is-lime">3</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Jobs arrive on their own</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Every new enquiry lands in ServiceM8 as a job, ready to quote. Day or night.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:paragraph -->
<p>Rather not do it yourself? <a href="#pricing"><strong>We'll install it for you.</strong></a></p>
<!-- /wp:paragraph --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"z-section z-dark z-try","layout":{"type":"constrained"}} -->
<section id="try" class="wp-block-group alignfull z-section z-dark z-try"><!-- wp:columns {"verticalAlignment":"center"} -->
<div class="wp-block-columns are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"58%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:58%"><!-- wp:paragraph {"className":"z-eyebrow"} -->
<p class="z-eyebrow">Try it yourself</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Don't take our word for it. Use it.</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"z-lead"} -->
<p class="z-lead">Our own contact form runs on Zippio. Send us a message and pick a time, and it lands in our ServiceM8 as a job in seconds, exactly the way it will for your customers.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">Try the live form</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"42%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:42%"><!-- wp:html -->
<ol class="z-try-steps">
<li><b>1</b><span>Fill in our form, just like a customer would</span></li>
<li><b>2</b><span>Pick a call-back time from our live diary</span></li>
<li><b>3</b><span>You get a confirmation email straight away</span></li>
<li><b>4</b><span>We call you at the time you picked</span></li>
</ol>
<!-- /wp:html --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"z-section","layout":{"type":"constrained"}} -->
<section id="features" class="wp-block-group alignfull z-section"><!-- wp:group {"className":"z-intro","layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group z-intro"><!-- wp:paragraph {"className":"z-eyebrow"} -->
<p class="z-eyebrow">Features</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Everything your web form should have done all along.</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:html -->
<div class="z-features">
<?php foreach ( $features as $f ) : ?>
<div class="z-feature"><?php echo $zi( $f[2] ); // phpcs:ignore ?><div><h3><?php echo esc_html( $f[0] ); ?></h3><p><?php echo esc_html( $f[1] ); ?></p></div></div>
<?php endforeach; ?>
</div>
<!-- /wp:html --></section>
<!-- /wp:group -->
