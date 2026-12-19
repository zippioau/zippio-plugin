<?php
/**
 * Title: Page – Install details (after payment)
 * Slug: zippio/page-install-details
 * Categories: zippio
 * Inserter: yes
 */
$admin_email = defined( 'ZIPPIO_INSTALL_EMAIL' ) ? ZIPPIO_INSTALL_EMAIL : ZIPPIO_EMAIL;

$access = '
<ol class="z-howto">
<li>Log in to your WordPress dashboard.</li>
<li>Go to <strong>Users &gt; Add New User</strong>.</li>
<li>Username: <strong>zippio-install</strong>. Email: <strong>' . esc_html( $admin_email ) . '</strong>.</li>
<li>Set the role to <strong>Administrator</strong> and click <strong>Add New User</strong>.</li>
</ol>
<p class="z-small z-muted">No passwords by email: WordPress sends us our own login link. We remove this user when the install is done, or you can delete it any time.</p>';

echo zippio_b_section(
	'z-dark z-hero z-shero',
	zippio_b_wrap(
		array(
			zippio_b_html( '<span class="z-pill"><i></i>Payment received</span>' ),
			'<!-- wp:heading {"level":1} -->' . "\n" . '<h1 class="wp-block-heading">Thanks! Now let\'s <span class="z-accent">get you set up.</span></h1>' . "\n<!-- /wp:heading -->",
			zippio_b_p( 'Two quick steps, about 5 minutes. Then we install Zippio, style your form to match your website, and get it ready to send jobs into ServiceM8.', 'z-lead' ),
			zippio_b_p( 'Already started your free trial and got stuck? No problem. We\'ll pick up where you left off and add 7 days to your trial, so you don\'t lose any.', 'z-muted-dark' ),
		)
	)
);

echo zippio_b_section(
	'z-section',
	zippio_b_grid(
		array(
			'<!-- wp:group {"className":"z-card z-card-lg","layout":{"type":"flex","orientation":"vertical"}} -->' . "\n" . '<div class="wp-block-group z-card z-card-lg">' . zippio_b_p( '1', 'z-num' ) . "\n\n" . zippio_b_heading( 'Let us into your website', 3 ) . "\n\n" . zippio_b_html( $access ) . '</div>' . "\n<!-- /wp:group -->",
		),
		'z-grid-1'
	)
);

echo zippio_b_section(
	'z-section z-paper',
	array(
		zippio_b_intro( 'Step 2', 'Tell us about your business.', 'Answer everything once and we won\'t need to chase you. Use the same email you paid with. This is the Zippio form itself, so you\'ll see exactly how your customers will use it.' ),
		zippio_b_wrap( "<!-- wp:shortcode -->\n[zippio_install_form]\n<!-- /wp:shortcode -->", 'z-install-form' ),
	),
	'details'
);

echo zippio_b_section(
	'z-section',
	array(
		zippio_b_intro( 'What happens next', 'Live within 2 business days.' ),
		zippio_b_grid(
			array(
				zippio_b_card( 'We set it all up', 'Zippio goes on your site with your quote times, job types and colours, from the answers above. No back-and-forth.', '1' ),
				zippio_b_card( 'One email, one click', 'You get a single email with one link. Click it and log in to ServiceM8. We never see your password.', '2' ),
				zippio_b_card( "You're live", 'We send a test job through, remove our access, and your 7-day free trial starts. Nothing else to do.', '3' ),
			),
			'z-grid-3 z-cols-3'
		),
		zippio_b_p( 'Questions? Email <a href="mailto:' . esc_attr( ZIPPIO_EMAIL ) . '">' . esc_html( ZIPPIO_EMAIL ) . '</a>.', 'z-muted' ),
	)
);
