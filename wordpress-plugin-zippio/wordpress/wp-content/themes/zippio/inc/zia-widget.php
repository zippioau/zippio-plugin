<?php
/**
 * Marketing-site Zia widget (bundled assets under theme assets/zia-widget/).
 *
 * @package Zippio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve the Zia proxy base URL configured on the server (before browser/local rewrites).
 *
 * Production (no runtime .env): values are baked into the plugin ZIP via
 * `make plugin-wp-zip` and exposed as ZIPPIO_ZIA_PROXY_BASE_URL /
 * ZIPPIO_PLACES_PROXY_URL when the Zippio plugin boots (before this theme code runs).
 * Docker Compose .env is for local dev and release builds only.
 */
function zippio_theme_zia_proxy_configured_base_url(): string {
	if ( defined( 'ZIPPIO_ZIA_PROXY_BASE_URL' ) && ZIPPIO_ZIA_PROXY_BASE_URL !== '' ) {
		return untrailingslashit( (string) ZIPPIO_ZIA_PROXY_BASE_URL );
	}

	$zia_proxy_env = getenv( 'ZIPPIO_ZIA_PROXY_BASE_URL' );
	if ( is_string( $zia_proxy_env ) ) {
		$zia_proxy_env = trim( $zia_proxy_env );
	} else {
		$zia_proxy_env = '';
	}

	if ( $zia_proxy_env === '' ) {
		$places_proxy = getenv( 'ZIPPIO_PLACES_PROXY_URL' );
		if ( ! is_string( $places_proxy ) || trim( $places_proxy ) === '' ) {
			if ( defined( 'ZIPPIO_PLACES_PROXY_URL' ) && ZIPPIO_PLACES_PROXY_URL !== '' ) {
				$places_proxy = (string) ZIPPIO_PLACES_PROXY_URL;
			} else {
				$places_proxy = '';
			}
		}

		$places_proxy = is_string( $places_proxy ) ? trim( $places_proxy ) : '';
		if ( $places_proxy !== '' ) {
			$zia_proxy_env = preg_replace( '#/proxy/google/?$#', '/proxy/zia', rtrim( $places_proxy, '/' ) );
		}
	}

	if ( ( ! is_string( $zia_proxy_env ) || $zia_proxy_env === '' ) && zippio_theme_zia_proxy_use_local_docker_default() ) {
		$zia_proxy_env = 'http://zippio-proxy-api/api/external/proxy/zia';
	}

	if ( ! is_string( $zia_proxy_env ) || $zia_proxy_env === '' ) {
		return '';
	}

	return untrailingslashit( $zia_proxy_env );
}

/**
 * Whether the marketing theme may fall back to the Compose service hostname for Zia.
 */
function zippio_theme_zia_proxy_use_local_docker_default(): bool {
	if ( defined( 'WORDPRESS_ENV' ) && WORDPRESS_ENV === 'development' ) {
		return true;
	}

	$env = getenv( 'WORDPRESS_ENV' );
	if ( $env !== false && $env === 'development' ) {
		return true;
	}

	if ( defined( 'ZIPPIO_DEV_ASSETS' ) && ZIPPIO_DEV_ASSETS ) {
		return true;
	}

	$dev_assets = getenv( 'ZIPPIO_DEV_ASSETS' );
	return $dev_assets !== false
		&& $dev_assets !== ''
		&& filter_var( $dev_assets, FILTER_VALIDATE_BOOLEAN );
}

/**
 * Proxy base URL exposed to the marketing-site Zia bundle (runs in the visitor browser).
 *
 * Docker Compose service hostnames such as zippio-proxy-api are not reachable from the browser.
 * Local proxy-zippio exposes the API at api.localhost:8200 (see proxy-zippio README).
 */
function zippio_theme_zia_browser_proxy_base_url( string $configured ): string {
	$configured = untrailingslashit( $configured );
	if ( $configured === '' ) {
		return '';
	}

	if ( ! zippio_theme_zia_proxy_use_local_docker_default() ) {
		return $configured;
	}

	$parsed = wp_parse_url( $configured );
	if ( ! is_array( $parsed ) ) {
		return $configured;
	}

	$host = $parsed['host'] ?? '';
	if ( $host !== 'zippio-proxy-api' ) {
		return $configured;
	}

	$path = $parsed['path'] ?? '';

	return untrailingslashit( 'http://api.localhost:8200' . $path );
}

/**
 * Resolve the primary Vite manifest entry without relying on the Zippio plugin.
 *
 * @param array<string, mixed> $manifest
 * @return array{key: string, entry: array<string, mixed>}|null
 */
function zippio_theme_resolve_vite_manifest_entry( array $manifest ): ?array {
	if ( isset( $manifest['src/main.ts'] ) && is_array( $manifest['src/main.ts'] ) ) {
		return array(
			'key'   => 'src/main.ts',
			'entry' => $manifest['src/main.ts'],
		);
	}

	$entries = array();
	foreach ( $manifest as $key => $item ) {
		if ( ! is_string( $key ) || ! is_array( $item ) ) {
			continue;
		}

		if ( ! empty( $item['isEntry'] ) ) {
			$entries[] = array(
				'key'   => $key,
				'entry' => $item,
			);
		}
	}

	if ( count( $entries ) === 1 ) {
		return $entries[0];
	}

	return null;
}

/**
 * @param array<string, mixed> $manifest
 */
function zippio_theme_resolve_vite_manifest_webp_file( array $manifest ): ?string {
	foreach ( $manifest as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}

		$file = $item['file'] ?? null;
		if ( ! is_string( $file ) || $file === '' ) {
			continue;
		}

		if ( str_ends_with( $file, '.webp' ) ) {
			return $file;
		}
	}

	return null;
}

/**
 * @return list<string>
 */
function zippio_theme_zia_widget_module_script_handles(): array {
	return array( 'zippio-zia-widget', 'zippio-vite-client-zia-widget' );
}

function zippio_theme_is_dev_assets_override_enabled(): bool {
	if ( defined( 'ZIPPIO_DEV_ASSETS' ) && ZIPPIO_DEV_ASSETS ) {
		return true;
	}

	$env = getenv( 'ZIPPIO_DEV_ASSETS' );
	return $env !== false
		&& $env !== ''
		&& filter_var( $env, FILTER_VALIDATE_BOOLEAN );
}

function zippio_theme_is_dev_environment(): bool {
	if ( defined( 'WORDPRESS_ENV' ) && WORDPRESS_ENV === 'development' ) {
		return true;
	}

	$env = getenv( 'WORDPRESS_ENV' );
	return $env !== false && $env === 'development';
}

function zippio_theme_has_zia_widget_production_manifest(): bool {
	$manifest_path = get_theme_file_path( 'assets/zia-widget/manifest.json' );
	if ( ! is_readable( $manifest_path ) ) {
		return false;
	}

	$manifest = json_decode( (string) file_get_contents( $manifest_path ), true );
	if ( ! is_array( $manifest ) ) {
		return false;
	}

	$entry = $manifest['src/main.ts'] ?? null;
	if ( ! is_array( $entry ) || empty( $entry['file'] ) || ! is_string( $entry['file'] ) ) {
		return false;
	}

	return is_file( get_theme_file_path( 'assets/zia-widget/' . $entry['file'] ) );
}

function zippio_theme_should_enqueue_zia_widget_dev_assets(): bool {
	if ( zippio_theme_is_dev_assets_override_enabled() ) {
		return true;
	}

	if ( zippio_theme_has_zia_widget_production_manifest() ) {
		return false;
	}

	return zippio_theme_is_dev_environment();
}

function zippio_theme_get_zia_widget_vite_dev_base_url(): string {
	if ( defined( 'ZIPPIO_VITE_DEV_URL_ZIA_WIDGET' ) ) {
		return ZIPPIO_VITE_DEV_URL_ZIA_WIDGET;
	}

	return 'http://localhost:8004';
}

/**
 * Production bundle is an ES module; ensure WordPress outputs type="module".
 */
function zippio_theme_zia_widget_script_loader_tag( string $tag, string $handle, string $src ): string {
	if ( ! in_array( $handle, zippio_theme_zia_widget_module_script_handles(), true ) ) {
		return $tag;
	}

	if ( preg_match( '/type=(["\'])module\1/', $tag ) ) {
		return $tag;
	}

	if ( preg_match( '/type=(["\'])[^"\']+\1/', $tag ) ) {
		return preg_replace( '/type=(["\'])[^"\']+\1/', 'type="module"', $tag );
	}

	return str_replace( '<script ', '<script type="module" ', $tag );
}
add_filter( 'script_loader_tag', 'zippio_theme_zia_widget_script_loader_tag', 10, 3 );

function zippio_theme_localize_zia_widget_script( string $handle, string $photo_url = '' ): void {
	$localized = array(
		'mode'          => 'website',
		'proxyBaseUrl'  => zippio_theme_zia_browser_proxy_base_url( zippio_theme_zia_proxy_configured_base_url() ),
		'installUrl'    => '',
		'firstOpenLine' => __(
			'To see if Zippio will work on your site, what WordPress version are you running? In your WordPress dashboard, open Dashboard — the version is shown in the At a Glance box.',
			'zippio'
		),
		'labels'       => array(
			'launcher'              => __( 'Will Zippio work on my website?', 'zippio' ),
			'aiLabel'               => __( 'Zia · AI', 'zippio' ),
			'composerPlaceholder'   => __( 'Type your message…', 'zippio' ),
			'attachScreenshot'      => __( 'Attach screenshot', 'zippio' ),
			'screenshotAttached'    => __( 'Screenshot attached', 'zippio' ),
			/* translators: %d: number of screenshot images attached to the chat message */
			'screenshotsAttached'   => __( '%d screenshots attached', 'zippio' ),
			'screenshotInvalid'     => __( 'Use a JPEG, PNG, or WebP image up to 5 MB.', 'zippio' ),
			/* translators: %d: maximum number of screenshot images per chat message */
			'screenshotTooMany'     => __( 'You can attach up to %d screenshots at a time.', 'zippio' ),
			'send'                  => __( 'Send', 'zippio' ),
			'install'               => __( 'Book and pay for an install', 'zippio' ),
			'contact'               => __( 'Contact us', 'zippio' ),
			'websitesSeo'           => __( 'Websites & SEO', 'zippio' ),
			'support'               => __( 'Email support', 'zippio' ),
			'licenseRequired'       => '',
			'sending'               => __( 'Sending…', 'zippio' ),
			'assistantTyping'       => __( 'Zia is typing', 'zippio' ),
			'errorGeneric'          => __( 'Something went wrong. Try again.', 'zippio' ),
			'needHelp'              => __( 'Need help?', 'zippio' ),
			'registerInterest'      => __( 'Yes, let me know when it launches', 'zippio' ),
			'waitlistName'          => __( 'Your name', 'zippio' ),
			'waitlistBusiness'      => __( 'Business name', 'zippio' ),
			'waitlistEmail'         => __( 'Email', 'zippio' ),
			'waitlistPhone'         => __( 'Phone', 'zippio' ),
			'waitlistWebsite'       => __( 'Website', 'zippio' ),
			'waitlistSubmit'        => __( 'Send my details', 'zippio' ),
			'waitlistCancel'        => __( 'Cancel', 'zippio' ),
			'websiteQuotePrompt'    => __( 'Interested in a new website? From {{price_website_quote_from}}.', 'zippio' ),
			'websiteQuoteYes'       => __( 'Yes', 'zippio' ),
			'websiteQuoteNo'        => __( 'No', 'zippio' ),
			'quoteCurrentWebsite'   => __( 'Current website address', 'zippio' ),
			'quoteSubmit'           => __( 'Request quote', 'zippio' ),
			'quoteCancel'           => __( 'Cancel', 'zippio' ),
			'websiteQuoteNoTuneUp'  => __(
				'No worries. WordPress Tune-up is {{price_wordpress_tune_up}} and Professional Install is {{price_professional_install}}, GST included each. Tap the Install button in this chat to book, or Contact us if you prefer.',
				'zippio'
			),
			'websiteQuoteNoTuneUpWithoutInstall' => __(
				'No worries. WordPress Tune-up is {{price_wordpress_tune_up}} and Professional Install is {{price_professional_install}}, GST included each. Tap Contact us in this chat if you would like our team to help.',
				'zippio'
			),
		),
	);

	if ( $photo_url !== '' ) {
		$localized['photoUrl'] = $photo_url;
	}

	if ( current_user_can( 'manage_options' ) ) {
		$localized['bootDiagnostics'] = true;
	}

	wp_localize_script( $handle, 'zippioZia', $localized );
}

function zippio_theme_enqueue_zia_widget_dev_assets(): void {
	$base_url = zippio_theme_get_zia_widget_vite_dev_base_url();
	if ( $base_url === '' ) {
		return;
	}

	$base_url            = untrailingslashit( $base_url );
	$vite_client_handle  = 'zippio-vite-client-zia-widget';
	$handle              = 'zippio-zia-widget';
	$photo_url           = $base_url . '/src/assets/zia.webp';

	wp_enqueue_script( $vite_client_handle, $base_url . '/@vite/client', array(), null, true );
	wp_enqueue_script( $handle, $base_url . '/src/main.ts', array(), null, true );

	zippio_theme_localize_zia_widget_script( $handle, $photo_url );
}

function zippio_theme_enqueue_zia_widget_production_assets(): void {
	$manifest_path = get_theme_file_path( 'assets/zia-widget/manifest.json' );
	if ( ! is_readable( $manifest_path ) ) {
		return;
	}

	$manifest = json_decode( (string) file_get_contents( $manifest_path ), true );
	if ( ! is_array( $manifest ) ) {
		return;
	}

	$resolved = zippio_theme_resolve_vite_manifest_entry( $manifest );
	if ( $resolved === null ) {
		return;
	}

	$entry    = $resolved['entry'];
	$base_uri = get_theme_file_uri( 'assets/zia-widget/' );
	$version  = ZIPPIO_THEME_VERSION;
	$photo_url = '';
	$webp_file = zippio_theme_resolve_vite_manifest_webp_file( $manifest );
	if ( is_string( $webp_file ) && $webp_file !== '' ) {
		$photo_url = $base_uri . $webp_file;
	}

	if ( ! empty( $entry['css'] ) && is_array( $entry['css'] ) ) {
		foreach ( $entry['css'] as $index => $css_file ) {
			if ( ! is_string( $css_file ) || $css_file === '' ) {
				continue;
			}
			wp_enqueue_style(
				'zippio-zia-widget-' . $index,
				$base_uri . $css_file,
				array(),
				$version
			);
		}
	}

	if ( empty( $entry['file'] ) || ! is_string( $entry['file'] ) ) {
		return;
	}

	$handle = 'zippio-zia-widget';
	wp_enqueue_script( $handle, $base_uri . $entry['file'], array(), $version, true );
	wp_script_add_data( $handle, 'type', 'module' );

	zippio_theme_localize_zia_widget_script( $handle, $photo_url );
}

/**
 * Enqueue the self-contained Zia widget bundle from the theme (not plugin URLs).
 */
function zippio_enqueue_theme_zia_widget(): void {
	if ( is_admin() ) {
		return;
	}

	if ( zippio_theme_should_enqueue_zia_widget_dev_assets() ) {
		zippio_theme_enqueue_zia_widget_dev_assets();
		return;
	}

	zippio_theme_enqueue_zia_widget_production_assets();
}
add_action( 'wp_enqueue_scripts', 'zippio_enqueue_theme_zia_widget' );