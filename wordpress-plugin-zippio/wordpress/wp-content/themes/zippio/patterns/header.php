<?php
/**
 * Title: Header
 * Slug: zippio/header
 * Categories: header
 * Block Types: core/template-part/header
 * Inserter: no
 */
?>
<!-- wp:group {"tagName":"header","className":"z-header","layout":{"type":"constrained"}} -->
<header class="wp-block-group z-header"><!-- wp:group {"className":"z-header-inner","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group z-header-inner"><!-- wp:html -->
<a class="z-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Zippio home"><svg width="36" height="36" viewBox="0 0 120 120" aria-hidden="true"><rect width="120" height="120" rx="28" fill="#A3E635"></rect><path d="M38 38 L60 60 L38 82 M62 38 L84 60 L62 82" fill="none" stroke="#111827" stroke-width="13" stroke-linecap="round" stroke-linejoin="round"></path></svg><span>zippio<sup class="z-tm">™</sup></span></a>
<!-- /wp:html -->

<!-- wp:group {"className":"z-header-right","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group z-header-right"><!-- wp:navigation {"overlayMenu":"mobile","className":"z-nav","layout":{"type":"flex","justifyContent":"right"}} -->
<!-- wp:navigation-link {"label":"How it works","url":"<?php echo esc_url( home_url( '/#how' ) ); ?>","kind":"custom","isTopLevelLink":true} /-->
<!-- wp:navigation-link {"label":"Pricing","url":"<?php echo esc_url( home_url( '/#pricing' ) ); ?>","kind":"custom","isTopLevelLink":true} /-->
<!-- wp:navigation-link {"label":"AI Receptionist","url":"<?php echo esc_url( home_url( '/ai-receptionist/' ) ); ?>","kind":"custom","isTopLevelLink":true} /-->
<!-- wp:navigation-link {"label":"Websites &amp; SEO","url":"<?php echo esc_url( home_url( '/websites-seo/' ) ); ?>","kind":"custom","isTopLevelLink":true} /-->
<!-- wp:navigation-link {"label":"Help","url":"<?php echo esc_url( home_url( '/help/' ) ); ?>","kind":"custom","isTopLevelLink":true} /-->
<!-- wp:navigation-link {"label":"Contact","url":"<?php echo esc_url( home_url( '/contact/' ) ); ?>","kind":"custom","isTopLevelLink":true} /-->
<!-- /wp:navigation -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/#pricing' ) ); ?>">Start free trial</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></header>
<!-- /wp:group -->
