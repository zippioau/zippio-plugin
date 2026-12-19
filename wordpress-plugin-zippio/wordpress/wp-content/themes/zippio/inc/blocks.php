<?php
/**
 * Small helpers that print valid block markup for the page patterns.
 *
 * @package Zippio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zippio_b_intro( $eyebrow, $title, $text = '', $level = 2 ) {
	$out  = '<!-- wp:group {"className":"z-intro","layout":{"type":"flex","orientation":"vertical"}} -->' . "\n";
	$out .= '<div class="wp-block-group z-intro"><!-- wp:paragraph {"className":"z-eyebrow"} -->' . "\n";
	$out .= '<p class="z-eyebrow">' . esc_html( $eyebrow ) . '</p>' . "\n<!-- /wp:paragraph -->\n\n";
	$out .= zippio_b_heading( $title, $level );
	if ( $text ) {
		$out .= "\n\n" . '<!-- wp:paragraph {"className":"z-muted"} -->' . "\n" . '<p class="z-muted">' . $text . '</p>' . "\n<!-- /wp:paragraph -->";
	}
	$out .= '</div>' . "\n<!-- /wp:group -->";
	return $out;
}

function zippio_b_heading( $text, $level = 2 ) {
	$attrs = 2 === $level ? '' : ' {"level":' . (int) $level . '}';
	return '<!-- wp:heading' . $attrs . ' -->' . "\n" . '<h' . $level . ' class="wp-block-heading">' . $text . '</h' . $level . '>' . "\n<!-- /wp:heading -->";
}

function zippio_b_p( $text, $class = '' ) {
	if ( $class ) {
		return '<!-- wp:paragraph {"className":"' . esc_attr( $class ) . '"} -->' . "\n" . '<p class="' . esc_attr( $class ) . '">' . $text . '</p>' . "\n<!-- /wp:paragraph -->";
	}
	return "<!-- wp:paragraph -->\n<p>" . $text . "</p>\n<!-- /wp:paragraph -->";
}

/* A card: optional number, a heading and a paragraph. */
function zippio_b_card( $title, $text, $num = '', $class = 'z-card' ) {
	$out = '<!-- wp:group {"className":"' . $class . '","layout":{"type":"flex","orientation":"vertical"}} -->' . "\n" . '<div class="wp-block-group ' . $class . '">';
	if ( '' !== $num ) {
		$out .= zippio_b_p( $num, 'z-num' ) . "\n\n";
	}
	$out .= zippio_b_heading( $title, 3 ) . "\n\n" . zippio_b_p( $text ) . '</div>' . "\n<!-- /wp:group -->";
	return $out;
}

/* A grid of blocks. */
function zippio_b_grid( $items, $class = 'z-grid-3' ) {
	return '<!-- wp:group {"className":"' . $class . '","layout":{"type":"default"}} -->' . "\n" . '<div class="wp-block-group ' . $class . '">' . implode( "\n\n", $items ) . '</div>' . "\n<!-- /wp:group -->";
}

function zippio_b_faq( $items ) {
	$out = array();
	foreach ( $items as $q => $a ) {
		$out[] = "<!-- wp:details -->\n" . '<details class="wp-block-details"><summary>' . $q . '</summary>' . zippio_b_p( $a ) . "</details>\n<!-- /wp:details -->";
	}
	return '<!-- wp:group {"className":"z-faq","layout":{"type":"default"}} -->' . "\n" . '<div class="wp-block-group z-faq">' . implode( "\n\n", $out ) . '</div>' . "\n<!-- /wp:group -->";
}

/* Buttons: array of [label, url, style] where style is '', 'z-ghost' or 'z-ink'. */
function zippio_b_buttons( $buttons, $center = false ) {
	$attrs = $center ? ' {"layout":{"type":"flex","justifyContent":"center"}}' : '';
	$out   = array();
	foreach ( $buttons as $b ) {
		$style = empty( $b[2] ) ? '' : 'is-style-' . $b[2];
		$open  = $style ? '<!-- wp:button {"className":"' . $style . '"} -->' . "\n" . '<div class="wp-block-button ' . $style . '">' : "<!-- wp:button -->\n" . '<div class="wp-block-button">';
		$out[] = $open . '<a class="wp-block-button__link wp-element-button" href="' . esc_url( $b[1] ) . '">' . esc_html( $b[0] ) . '</a></div>' . "\n<!-- /wp:button -->";
	}
	return '<!-- wp:buttons' . $attrs . ' -->' . "\n" . '<div class="wp-block-buttons">' . implode( "\n\n", $out ) . '</div>' . "\n<!-- /wp:buttons -->";
}

function zippio_b_html( $html ) {
	return "<!-- wp:html -->\n" . trim( $html ) . "\n<!-- /wp:html -->";
}

/* A full-width section. $class e.g. 'z-section z-paper'. */
function zippio_b_section( $class, $inner, $id = '', $content_size = '' ) {
	$layout = $content_size ? '{"type":"constrained","contentSize":"' . $content_size . '"}' : '{"type":"constrained"}';
	$id_attr = $id ? ' id="' . esc_attr( $id ) . '"' : '';
	return '<!-- wp:group {"tagName":"section","align":"full","className":"' . $class . '","layout":' . $layout . '} -->' . "\n" . '<section' . $id_attr . ' class="wp-block-group alignfull ' . $class . '">' . implode( "\n\n", (array) $inner ) . '</section>' . "\n<!-- /wp:group -->\n\n";
}

/* Two columns. */
function zippio_b_columns( $left, $right, $left_width = '55%', $right_width = '45%' ) {
	return '<!-- wp:columns {"align":"wide"} -->' . "\n" . '<div class="wp-block-columns alignwide">'
		. '<!-- wp:column {"width":"' . $left_width . '"} -->' . "\n" . '<div class="wp-block-column" style="flex-basis:' . $left_width . '">' . implode( "\n\n", (array) $left ) . '</div>' . "\n<!-- /wp:column -->\n\n"
		. '<!-- wp:column {"width":"' . $right_width . '"} -->' . "\n" . '<div class="wp-block-column" style="flex-basis:' . $right_width . '">' . implode( "\n\n", (array) $right ) . '</div>' . "\n<!-- /wp:column -->"
		. '</div>' . "\n<!-- /wp:columns -->";
}

function zippio_b_list( $items, $class = 'z-checks' ) {
	$li = array();
	foreach ( $items as $i ) {
		$li[] = "<!-- wp:list-item -->\n<li>" . $i . "</li>\n<!-- /wp:list-item -->";
	}
	return '<!-- wp:list {"className":"' . $class . '"} -->' . "\n" . '<ul class="wp-block-list ' . $class . '">' . implode( "\n\n", $li ) . '</ul>' . "\n<!-- /wp:list -->";
}

/* A plain wrapper group, so content inside a constrained section lines up on the left. */
function zippio_b_wrap( $inner, $class = 'z-wrap' ) {
	return '<!-- wp:group {"className":"' . $class . '","layout":{"type":"default"}} -->' . "\n" . '<div class="wp-block-group ' . $class . '">' . implode( "\n\n", (array) $inner ) . '</div>' . "\n<!-- /wp:group -->";
}
