<?php
/**
 * Title: Page – Websites, SEO & Google Ads
 * Slug: zippio/page-websites-seo
 * Categories: zippio
 * Inserter: yes
 */
$audit = home_url( '/contact/' );

$promise = '
<div class="z-promise">
<div><p class="z-promise-big">1</p><h3>One client per trade, per state</h3><p>One plumber, one painter, one electrician per state. Most agencies take on 10 plumbers in Melbourne and pit them against each other. We refuse.</p></div>
<div><p class="z-promise-big">0</p><h3>No lock-in contracts</h3><p>No 12-month lock-ins. You stay because it works.</p></div>
</div>';

echo zippio_b_section(
	'z-dark z-hero z-shero',
	zippio_b_wrap( array(
		zippio_b_html( '<span class="z-pill"><i></i>Zippio Websites, SEO &amp; Google Ads</span>' ),
		'<!-- wp:heading {"level":1} -->' . "\n" . '<h1 class="wp-block-heading">More visibility. More enquiries. <span class="z-accent">More work.</span></h1>' . "\n<!-- /wp:heading -->",
		zippio_b_p( 'Get found on Google, then get booked in ServiceM8. Websites built for trades, SEO, Google Ads and one-on-one business strategy, all with Zippio built in.', 'z-lead' ),
		zippio_b_buttons( array( array( 'Get a free website & SEO audit', $audit ), array( 'See what we do', '#services', 'z-ghost' ) ) ),
		zippio_b_html( $promise ),
	) )
);

echo zippio_b_section(
	'z-section',
	array(
		zippio_b_intro( 'What we do', 'Everything that makes the phone ring.' ),
		zippio_b_grid(
			array(
				zippio_b_card( 'Websites that win work', 'New WordPress sites built for trades, or moved from Wix, Squarespace or an old site, with the Zippio web form built in.' ),
				zippio_b_card( 'Local SEO', 'Ongoing work to rank on Google in your area. Real results usually take 6 to 12 months.' ),
				zippio_b_card( 'Google Ads, managed', 'Campaigns run and optimised so the phone rings and the web form fills.' ),
				zippio_b_card( 'Clear monthly reports', 'See your rankings, clicks, calls and enquiries in plain English.' ),
				zippio_b_card( 'Marketing & business strategy', 'One-on-one consultations with our founder: 30+ years in the trades, a double degree in business and marketing, and many businesses built.', '', 'z-card z-card-dark' ),
				zippio_b_card( 'Zippio built in', 'Every site comes with the Zippio web form, so enquiries land in ServiceM8 as jobs from day one.' ),
			),
			'z-grid-3 z-cols-3'
		),
	),
	'services'
);

echo zippio_b_section(
	'z-section z-paper',
	array(
		zippio_b_intro( 'How we work', 'Four steps, then we keep improving.' ),
		zippio_b_grid(
			array(
				zippio_b_card( 'Learn', 'Your business, customers, competitors and search opportunities.', '1' ),
				zippio_b_card( 'Plan', 'Channels, priorities and what success looks like.', '2' ),
				zippio_b_card( 'Build', 'Website, SEO, ads and the Zippio web form, set up for you.', '3' ),
				zippio_b_card( 'Improve', 'Track, report, test and keep improving every month.', '4' ),
			),
			'z-grid-4'
		),
		zippio_b_p( 'Trade exclusivity applies to SEO and Google Ads. The web form plugin and AI Receptionist are open to every business.', 'z-muted z-small' ),
	)
);

echo zippio_b_section(
	'z-section',
	array(
		zippio_b_heading( 'Questions' ),
		zippio_b_faq(
			array(
				'What does the free audit include?'               => 'We look at your website, your Google Business Profile and where you rank for the jobs you want, then tell you in plain English what we\'d fix first. No obligation.',
				"My website isn't on WordPress. Can you help?"    => 'Yes. We can move your site from Wix, Squarespace or an old builder to WordPress, which gives you better control over your Google rankings and lets you use the Zippio web form.',
				'What if another business in my trade is already with you?' => 'Then we can\'t take you on for SEO or Google Ads in that state. That\'s the point: we never pit our clients against each other. You can still use the web form plugin and the AI Receptionist.',
				'How long until I see results?'                   => 'Google Ads can bring enquiries within days. SEO is slower: real results usually take 6 to 12 months.',
				'Am I locked in?'                                 => 'No. There are no 12-month lock-ins. You stay because it works.',
			)
		),
	),
	'',
	''
);

echo zippio_b_section(
	'z-section z-dark z-cta',
	array(
		'<!-- wp:heading {"textAlign":"center"} -->' . "\n" . '<h2 class="wp-block-heading has-text-align-center">Find out where you\'re losing work.</h2>' . "\n<!-- /wp:heading -->",
		'<!-- wp:paragraph {"align":"center","className":"z-lead"} -->' . "\n" . '<p class="has-text-align-center z-lead">Get a free website and SEO audit. We\'ll check your site, your Google listing and your rankings, and tell you what to fix first.</p>' . "\n<!-- /wp:paragraph -->",
		zippio_b_buttons( array( array( 'Get my free audit', $audit ) ), true ),
	),
	'',
	'820px'
);
