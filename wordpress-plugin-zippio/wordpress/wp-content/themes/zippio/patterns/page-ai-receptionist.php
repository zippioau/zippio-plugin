<?php
/**
 * Title: Page – AI Receptionist (coming soon)
 * Slug: zippio/page-ai-receptionist
 * Categories: zippio
 * Inserter: yes
 */
$wait  = home_url( '/contact/' );
$jazzy = get_theme_file_uri( 'assets/jazzy.webp' );

$wave = '<svg class="z-wave" viewBox="0 0 120 24" aria-hidden="true">';
foreach ( array( 6, 12, 18, 10, 20, 14, 8, 16, 22, 12, 6, 14, 18, 10, 16, 8, 12, 20, 14, 6 ) as $i => $h ) {
	$wave .= '<rect x="' . ( $i * 6 ) . '" y="' . ( ( 24 - $h ) / 2 ) . '" width="3" height="' . $h . '" rx="1.5"/>';
}
$wave .= '</svg>';

$voices = array(
	array( 'Female voice 1', 'Bright and upbeat' ),
	array( 'Female voice 2', 'Calm and professional' ),
	array( 'Female voice 3', 'Warm and friendly' ),
	array( 'Male voice 1', 'Relaxed, true-blue' ),
	array( 'Male voice 2', 'Clear and easy-going' ),
	array( 'Male voice 3', 'Deep and reassuring' ),
);
$voice_html = '<div class="z-voices">';
foreach ( $voices as $v ) {
	$voice_html .= '<div class="z-voice">' . $wave . '<p><strong>' . esc_html( $v[0] ) . '</strong><span>' . esc_html( $v[1] ) . '</span></p></div>';
}
$voice_html .= '</div><p class="z-small z-muted-dark">Voice samples and a test call in your browser arrive at launch.</p>';

$rows = array(
	array( 'Answers 24/7 in a natural Aussie voice', 'yes', 'yes' ),
	array( 'Checks your live ServiceM8 diary and books a real free time', 'yes', 'Often their own calendar, synced across' ),
	array( 'Client, job, recording and summary created in ServiceM8', 'yes', 'Often partial' ),
	array( 'Web form into ServiceM8 included', 'Yes, free in the bundle', 'Usually a chatbot' ),
	array( 'Price on the website, no demo or sales calls', 'yes', 'Often "book a demo"' ),
	array( 'Setup fee', 'Waived at launch', 'Often hundreds of dollars' ),
	array( 'Choose from 3 female and 3 male voices', 'yes', 'Often one persona' ),
	array( 'Websites, SEO and Google Ads from the same team', 'Yes, one client per trade, per state', 'Rarely' ),
);
$cell = function ( $v ) {
	if ( 'yes' === $v ) {
		return '<span class="yes" role="img" aria-label="Yes"></span>';
	}
	return esc_html( $v );
};
$table = '<div class="z-compare-wrap"><table class="z-compare"><thead><tr><th scope="col"><span class="screen-reader-text">What you get</span></th><th scope="col" class="is-zip">Zippio</th><th scope="col">Many other AI receptionists</th></tr></thead><tbody>';
foreach ( $rows as $r ) {
	$table .= '<tr><th scope="row">' . esc_html( $r[0] ) . '</th><td class="is-zip">' . $cell( $r[1] ) . '</td><td>' . $cell( $r[2] ) . '</td></tr>';
}
$table .= '</tbody></table></div>';

$call = '
<div class="z-call" role="img" aria-label="Sample call: Jazzy answers for a renovation business, checks the job and address, and books a quote time into ServiceM8.">
<div class="z-call-head"><span class="z-live"><i></i>Sample call</span><span>Smith &amp; Co Renovations</span><span class="z-call-time">2:14</span></div>
<div class="z-call-body">
<p class="z-say is-ai"><b>Jazzy · AI</b>Hi, welcome to Smith &amp; Co Renovations. I\'m Jazzy, the AI assistant, and this call is recorded. Are you after a bathroom, kitchen, laundry or full house renovation?</p>
<p class="z-say is-caller">Bathroom. It\'s about 2.5 by 1.8.</p>
<p class="z-say is-ai">Lovely. What\'s the address? … So that\'s 12 Glen Huntly Road, Elwood. Is that right?</p>
<p class="z-say is-caller">Yep, that\'s it.</p>
<p class="z-say is-ai">I\'ve got Tuesday at 4 or Thursday at 3 for a free quote. Which suits?</p>
</div>
<div class="z-call-done"><span class="z-badge">Booked in ServiceM8</span><span>Bathroom renovation · Tue 4:00 pm</span></div>
</div>';

$plans = '
<div class="z-rplans">
<div class="z-rplan"><p class="z-eyebrow">Standard</p><p class="z-price">$249 <small>/ month</small></p><p>300 minutes, about 100 calls</p></div>
<div class="z-rplan"><p class="z-eyebrow">Busy</p><p class="z-price">$299 <small>/ month</small></p><p>400 minutes, about 130 calls</p></div>
<div class="z-rplan is-main"><span class="z-save">Launch bundle</span><h3>AI Receptionist + Zippio web form</h3><p>The web form plugin free (save $19 a month), and no $299 setup fee for a limited time.</p></div>
</div>';

echo zippio_b_section(
	'z-dark z-hero z-rhero',
	zippio_b_columns(
		array(
			zippio_b_html( '<span class="z-pill"><i></i>Coming soon · AI Receptionist for ServiceM8</span>' ),
			'<!-- wp:heading {"level":1} -->' . "\n" . '<h1 class="wp-block-heading">Never miss a call <span class="z-accent">again.</span></h1>' . "\n<!-- /wp:heading -->",
			zippio_b_p( 'Zippio answers your phone 24/7 in a natural Aussie voice, books quote times and puts the job straight into ServiceM8. No website needed.', 'z-lead' ),
			zippio_b_list(
				array(
					"Answers when you're on the tools, driving or after hours",
					'Books quote visits into your set times, never double-booked',
					'Gets names and addresses right: read back and checked',
					'Puts urgent repairs straight through to your mobile',
					'Texts you every enquiry, and you reply to the customer from your phone',
				)
			),
			zippio_b_buttons( array( array( 'Join the waitlist', $wait ), array( 'See how a call goes', '#call', 'z-ghost' ) ) ),
			zippio_b_p( 'Launching soon. Join the waitlist for first access and the launch bundle.', 'z-muted z-small' ),
		),
		zippio_b_html( $call )
	)
);

echo zippio_b_section(
	'z-section',
	array(
		zippio_b_intro( 'The problem', 'Every missed call is a job for someone else.' ),
		zippio_b_grid(
			array(
				zippio_b_card( "You can't answer on the tools", 'Up a ladder, under a house or driving. The phone rings out.' ),
				zippio_b_card( "Callers don't leave messages", 'They ring the next business on Google instead.' ),
				zippio_b_card( 'Old AI sounded like a robot', 'Long pauses, wrong names, wrong addresses. Zippio fixes all three.' ),
			)
		),
	)
);

echo zippio_b_section(
	'z-section z-paper',
	array(
		zippio_b_intro( 'How every call goes', 'From "hello" to booked in ServiceM8.' ),
		zippio_b_grid(
			array(
				zippio_b_card( 'Your greeting, your voice', 'Answers in the voice you pick, with the words you choose.', '1' ),
				zippio_b_card( 'Finds out the job', 'Sorts it into your job types and asks your questions for each.', '2' ),
				zippio_b_card( 'Gets the details right', 'Spells names, reads back numbers and checks the address on Google.', '3' ),
				zippio_b_card( 'Books your quote times', 'Offers free times from your calendar. Never double-books.', '4' ),
				zippio_b_card( 'Job lands in ServiceM8', 'Full scope in the right fields, assigned to the right worker. You get a text and can reply from your phone.', '5' ),
			),
			'z-grid-3 z-steps-5'
		),
	),
	'call'
);

echo zippio_b_section(
	'z-section z-dark z-voices-sec',
	zippio_b_columns(
		array(
			zippio_b_html( '<img class="z-jazzy" src="' . esc_url( $jazzy ) . '" alt="Jazzy, the Zippio AI Receptionist" width="300" height="300" loading="lazy">' ),
			zippio_b_p( 'Real Aussie voices', 'z-eyebrow' ),
			zippio_b_heading( "Choose Jazzy's voice." ),
			zippio_b_p( 'Meet Jazzy. Callers only hear her voice, so pick the one that suits your business: 3 female and 3 male natural Australian voices. Hear your own greeting before you sign up, and try a test call in your browser.', 'z-muted-dark' ),
		),
		zippio_b_html( $voice_html ),
		'42%',
		'58%'
	)
);

echo zippio_b_section(
	'z-section',
	zippio_b_grid(
		array(
			'<!-- wp:group {"className":"z-card z-card-lg","layout":{"type":"flex","orientation":"vertical"}} -->' . "\n" . '<div class="wp-block-group z-card z-card-lg">' . zippio_b_p( 'Your number, your way', 'z-eyebrow' ) . "\n\n" . zippio_b_heading( 'Keep your number, or get a new one', 3 ) . "\n\n" . zippio_b_p( '<strong>Keep your number:</strong> answer as normal. Calls you miss divert to Zippio.' ) . "\n\n" . zippio_b_p( '<strong>New business number:</strong> rings your mobile first, then Zippio picks up. Perfect if you run your business off your personal mobile.' ) . '</div>' . "\n<!-- /wp:group -->",
			'<!-- wp:group {"className":"z-card z-card-lg","layout":{"type":"flex","orientation":"vertical"}} -->' . "\n" . '<div class="wp-block-group z-card z-card-lg">' . zippio_b_p( 'Urgent repairs', 'z-eyebrow' ) . "\n\n" . zippio_b_heading( 'Emergencies come straight to you', 3 ) . "\n\n" . zippio_b_p( 'Burst pipe? No power? You decide what\'s urgent. Zippio puts those calls straight through to your emergency phone, tries your backup, and emails you the details.' ) . '</div>' . "\n<!-- /wp:group -->",
		),
		'z-grid-2'
	)
);

echo zippio_b_section(
	'z-section z-paper',
	array(
		zippio_b_intro( 'Why Zippio', 'Booked in ServiceM8. Not just synced.', 'Built by a builder with over 30 years in the trades who runs his own businesses on ServiceM8.' ),
		zippio_b_html( $table ),
	)
);

echo zippio_b_section(
	'z-section',
	array(
		zippio_b_intro( 'Pricing', 'Less than one missed job a month.' ),
		zippio_b_html( $plans ),
		zippio_b_p( 'AUD, GST not included. Extra minutes $0.60 each. 30-day money-back guarantee. Prices to be confirmed at launch.', 'z-muted z-small' ),
	),
	'pricing'
);

echo zippio_b_section(
	'z-section z-paper',
	array(
		zippio_b_heading( 'Questions' ),
		zippio_b_faq(
			array(
				'When does it launch?'                => 'Soon. Join the waitlist and we\'ll let you know first, with the launch bundle.',
				'Do I need a website or WordPress?'   => 'No. You just need ServiceM8 and a phone number.',
				"Will callers know it's AI?"          => 'Yes. It tells callers it\'s an AI assistant and that the call is recorded. Most callers just want the job booked.',
				'What if it gets a detail wrong?'     => 'It reads every detail back to the caller, checks addresses on Google, and texts the customer a confirmation they can correct. The recording is on the job too.',
				'Will it quote prices?'               => 'Only if you want it to. By default it never quotes prices or promises start dates.',
				'How long does setup take?'           => 'About 15 minutes to fill in the sign-up. We build it, text you a test number, and switch it on when you\'re happy.',
			)
		),
	)
);

echo zippio_b_section(
	'z-section z-dark z-cta',
	array(
		'<!-- wp:heading {"textAlign":"center"} -->' . "\n" . '<h2 class="wp-block-heading has-text-align-center">Ready to stop missing calls?</h2>' . "\n<!-- /wp:heading -->",
		'<!-- wp:paragraph {"align":"center","className":"z-lead"} -->' . "\n" . '<p class="has-text-align-center z-lead">Join the waitlist for first access. Setup takes about 15 minutes, and you can try a test call before you pay.</p>' . "\n<!-- /wp:paragraph -->",
		zippio_b_buttons( array( array( 'Join the waitlist', $wait ) ), true ),
	),
	'',
	'820px'
);
