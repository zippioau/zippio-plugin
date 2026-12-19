<?php
/**
 * Zippio theme functions.
 *
 * @package Zippio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'ZIPPIO_THEME_VERSION' ) ) {
	define( 'ZIPPIO_THEME_VERSION', '1.2.0' );
}

require_once __DIR__ . '/inc/blocks.php';
require_once __DIR__ . '/inc/zia-widget.php';

/*
 * Links used across the site. Change them here.
 */
define( 'ZIPPIO_BUY_MONTHLY', 'https://checkout.freemius.com/plugin/37895/plan/63034/?trial=paid&billing_cycle=monthly' );
define( 'ZIPPIO_BUY_YEARLY', 'https://checkout.freemius.com/plugin/37895/plan/63034/?trial=paid&billing_cycle=annual' );
define( 'ZIPPIO_EMAIL', 'support@zippio.com.au' );
// Professional install ($275): paste the Stripe Payment Link here. Empty = the button goes to the Contact page.
define( 'ZIPPIO_INSTALL_CHECKOUT', '' );
// Email address customers add as a temporary WordPress admin, so the installer can get in. Forward it to the installer.
define( 'ZIPPIO_INSTALL_EMAIL', 'install@zippio.com.au' );
// ID of the Zippio form used on the Install details page (Zippio > Forms). 0 = show a placeholder.
define( 'ZIPPIO_INSTALL_FORM_ID', 0 );
// Paste the ServiceM8 Add-on Store link here once the listing is live. Leave empty to hide it.
define( 'ZIPPIO_SM8_STORE', '' );

/* Theme supports. */
add_action( 'after_setup_theme', function () {
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'style.css' );
	add_theme_support( 'responsive-embeds' );
} );

/* Front-end stylesheet. */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'zippio', get_stylesheet_uri(), array(), ZIPPIO_THEME_VERSION );
} );

/* Favicon, used until a Site Icon is set in Settings > General. */
add_action( 'wp_head', function () {
	if ( ! has_site_icon() ) {
		echo '<link rel="icon" type="image/svg+xml" href="' . esc_url( get_theme_file_uri( 'assets/favicon.svg' ) ) . '">' . "\n";
	}
	echo '<meta name="theme-color" content="#111827">' . "\n";
} );

/* Where the "Book an install" buttons go. */
function zippio_install_url() {
	return ZIPPIO_INSTALL_CHECKOUT ? ZIPPIO_INSTALL_CHECKOUT : home_url( '/contact/' );
}

/* [zippio_install_form] prints the install details form, or a note until it's set up. */
add_shortcode( 'zippio_install_form', function () {
	if ( ZIPPIO_INSTALL_FORM_ID && shortcode_exists( 'zippio-form' ) ) {
		return do_shortcode( '[zippio-form id="' . (int) ZIPPIO_INSTALL_FORM_ID . '"]' );
	}
	return '<p class="z-placeholder">[The install details form appears here once ZIPPIO_INSTALL_FORM_ID is set in the theme\'s functions.php.]</p>';
} );

/* Keep the after-payment page out of Google. */
add_filter( 'wp_robots', function ( $robots ) {
	if ( is_page( 'install-details' ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
} );

/* Button styles for the editor. */
add_action( 'init', function () {
	register_block_style( 'core/button', array( 'name' => 'z-ghost', 'label' => __( 'Ghost (on dark)', 'zippio' ) ) );
	register_block_style( 'core/button', array( 'name' => 'z-ink', 'label' => __( 'Ink', 'zippio' ) ) );
	register_block_pattern_category( 'zippio', array( 'label' => __( 'Zippio', 'zippio' ) ) );
} );

/**
 * Create the pages the site links to if they don't exist yet. Nothing is overwritten.
 * Runs when the theme is activated, and once after a theme update.
 */
function zippio_create_pages() {
	$pages = array(
		// slug => title, pattern, template, status.
		'help'                  => array( 'Help & FAQ', 'zippio/page-help', '', 'publish' ),
		'setup-guide'           => array( 'Setup guide', 'zippio/page-guide', '', 'publish' ),
		'terms'                 => array( 'Terms of Service', 'zippio/page-terms', '', 'publish' ),
		'privacy'               => array( 'Privacy Policy', 'zippio/page-privacy', '', 'publish' ),
		'contact'               => array( 'Talk to us', 'zippio/page-contact', '', 'publish' ),
		'ai-receptionist'       => array( 'AI Receptionist', 'zippio/page-ai-receptionist', 'page-wide', 'publish' ),
		'websites-seo'          => array( 'Websites, SEO & Google Ads', 'zippio/page-websites-seo', 'page-wide', 'publish' ),
		'install-details'       => array( 'Install details', 'zippio/page-install-details', 'page-wide', 'publish' ),
		'receptionist-sign-up'  => array( 'AI Receptionist sign-up', 'zippio/page-receptionist-signup', 'page-wide', 'draft' ),
	);
	// The pages hold the theme's own markup (icons, images), so don't strip it on the way in.
	kses_remove_filters();
	foreach ( $pages as $slug => $page ) {
		$existing = get_posts( array( 'post_type' => 'page', 'name' => $slug, 'post_status' => 'any', 'numberposts' => 1 ) );
		if ( $existing ) {
			continue;
		}
		$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( $page[1] );
		$args    = array(
			'post_type'    => 'page',
			'post_status'  => $page[3],
			'post_name'    => $slug,
			'post_title'   => $page[0],
			'post_content' => $pattern ? $pattern['content'] : '',
		);
		if ( $page[2] ) {
			$args['page_template'] = $page[2];
		}
		wp_insert_post( wp_slash( $args ) );
	}
	kses_init_filters();
	update_option( 'zippio_pages_version', ZIPPIO_THEME_VERSION );
}
add_action( 'after_switch_theme', 'zippio_create_pages' );
add_action( 'admin_init', function () {
	if ( get_option( 'zippio_pages_version' ) !== ZIPPIO_THEME_VERSION && current_user_can( 'edit_pages' ) ) {
		zippio_create_pages();
	}
} );
