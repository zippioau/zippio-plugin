<?php
/**
 * Title: Footer
 * Slug: zippio/footer
 * Categories: footer
 * Block Types: core/template-part/footer
 * Inserter: no
 */
$zippio_store = defined( 'ZIPPIO_SM8_STORE' ) ? ZIPPIO_SM8_STORE : '';
?>
<!-- wp:group {"tagName":"footer","className":"z-footer","style":{"spacing":{"padding":{"top":"48px","bottom":"48px"}}},"layout":{"type":"constrained"}} -->
<footer class="wp-block-group z-footer" style="padding-top:48px;padding-bottom:48px"><!-- wp:group {"className":"z-footer-row","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group z-footer-row"><!-- wp:html -->
<a class="z-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Zippio home"><svg width="30" height="30" viewBox="0 0 120 120" aria-hidden="true"><rect width="120" height="120" rx="28" fill="#A3E635"></rect><path d="M38 38 L60 60 L38 82 M62 38 L84 60 L62 82" fill="none" stroke="#111827" stroke-width="13" stroke-linecap="round" stroke-linejoin="round"></path></svg><span style="font-size:24px">zippio<sup class="z-tm">™</sup></span></a>
<!-- /wp:html -->

<!-- wp:group {"className":"z-footer-links","layout":{"type":"flex","flexWrap":"wrap"}} -->
<div class="wp-block-group z-footer-links"><!-- wp:paragraph -->
<p><a href="mailto:<?php echo esc_attr( ZIPPIO_EMAIL ); ?>"><?php echo esc_html( ZIPPIO_EMAIL ); ?></a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( home_url( '/ai-receptionist/' ) ); ?>">AI Receptionist</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( home_url( '/websites-seo/' ) ); ?>">Websites &amp; SEO</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( home_url( '/setup-guide/' ) ); ?>">Setup guide</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( home_url( '/help/' ) ); ?>">Help &amp; FAQ</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( home_url( '/terms/' ) ); ?>">Terms</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( home_url( '/privacy/' ) ); ?>">Privacy</a></p>
<!-- /wp:paragraph -->
<?php if ( $zippio_store ) : ?>

<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( $zippio_store ); ?>">ServiceM8 Add-on Store</a></p>
<!-- /wp:paragraph -->
<?php endif; ?></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:separator {"className":"is-style-wide"} -->
<hr class="wp-block-separator has-alpha-channel-opacity is-style-wide"/>
<!-- /wp:separator -->

<!-- wp:paragraph {"className":"z-small"} -->
<p class="z-small">© <?php echo esc_html( gmdate( 'Y' ) ); ?> Butcon Pty Ltd. Zippio™ is a trade mark and business name of Butcon Pty Ltd, ABN 79 154 450 094. Zippio is an independent product and is not affiliated with or endorsed by ServiceM8.</p>
<!-- /wp:paragraph --></footer>
<!-- /wp:group -->
