<?php
/**
 * Title: Page – AI Receptionist sign-up (for launch day)
 * Slug: zippio/page-receptionist-signup
 * Categories: zippio
 * Inserter: yes
 */
$steps = array(
	array( 'Your business', 'Business name, trade, service area and the hours you work.' ),
	array( 'Pick a voice', 'Choose from 3 female and 3 male Aussie voices and hear your greeting.' ),
	array( 'What it says', 'Your greeting, your job types and the questions to ask for each.' ),
	array( 'Call handling', 'Your quote times, how much notice you need ("book no sooner than"), and what counts as urgent. It never double-books.' ),
	array( 'Your phone number', 'Keep your number and divert missed calls, or get a new business number.' ),
	array( 'Connect ServiceM8', 'Log in with your normal ServiceM8 account. We never see your password.' ),
	array( 'Plan and payment', 'Choose Standard or Busy. Try a test call before you pay.' ),
);
$cards = array();
foreach ( $steps as $i => $s ) {
	$cards[] = zippio_b_card( $s[0], $s[1], (string) ( $i + 1 ) );
}

echo zippio_b_section(
	'z-dark z-hero z-shero',
	zippio_b_wrap( array(
		zippio_b_html( '<span class="z-pill"><i></i>AI Receptionist sign-up</span>' ),
		'<!-- wp:heading {"level":1} -->' . "\n" . '<h1 class="wp-block-heading">Set up Jazzy in <span class="z-accent">about 15 minutes.</span></h1>' . "\n<!-- /wp:heading -->",
		zippio_b_p( 'Answer a few questions about your business. We build your receptionist, text you a test number, and switch it on when you\'re happy.', 'z-lead' ),
	) )
);

echo zippio_b_section(
	'z-section',
	array(
		zippio_b_intro( '7 quick steps', "Here's what we'll ask." ),
		zippio_b_grid( $cards ),
	)
);

echo zippio_b_section(
	'z-section z-paper',
	array(
		zippio_b_heading( 'Start your sign-up' ),
		zippio_b_p( '[Add the AI Receptionist sign-up form here on launch day.]', 'z-placeholder' ),
		zippio_b_p( 'Questions first? Email <a href="mailto:' . esc_attr( ZIPPIO_EMAIL ) . '">' . esc_html( ZIPPIO_EMAIL ) . '</a>.', 'z-muted' ),
	),
	'signup',
	'820px'
);
