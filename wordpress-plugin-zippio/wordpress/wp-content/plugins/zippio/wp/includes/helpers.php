<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

if (!function_exists('zippio_is_uploaded_file')) {
  function zippio_is_uploaded_file(string $path): bool {
    return is_uploaded_file($path);
  }
}

if (!function_exists('zippio_move_uploaded_file')) {
  function zippio_move_uploaded_file(string $from, string $to): bool {
    return move_uploaded_file($from, $to);
  }
}

/**
 * JSON encode flags for data embedded in inline scripts (matches WordPress core defaults).
 */
function zippio_json_script_encode_flags(): int {
  return JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
}

/**
 * Encode data for safe embedding in an inline script block.
 */
function zippio_json_encode_for_script(mixed $data): string {
  $json = wp_json_encode($data, zippio_json_script_encode_flags());

  return is_string($json) ? $json : 'null';
}

/**
 * Pass PHP data to a registered script via wp_localize_script().
 */
function zippio_localize_script(string $handle, string $object_name, array $data): void {
  if ($object_name === '' || !preg_match('/^[A-Za-z_$][\w$]*$/', $object_name)) {
    return;
  }

  wp_localize_script($handle, $object_name, $data);
}

/**
 * Resolve the Vite manifest entry for a widget/admin bundle.
 *
 * @param array<string, mixed> $manifest
 *
 * @return array{key: string, entry: array<string, mixed>}|null
 */
function zippio_resolve_vite_manifest_entry(array $manifest): ?array {
  if (isset($manifest['src/main.ts']) && is_array($manifest['src/main.ts'])) {
    return [
      'key' => 'src/main.ts',
      'entry' => $manifest['src/main.ts'],
    ];
  }

  $entries = [];
  foreach ($manifest as $key => $item) {
    if (!is_string($key) || !is_array($item)) {
      continue;
    }

    if (!empty($item['isEntry'])) {
      $entries[] = [
        'key' => $key,
        'entry' => $item,
      ];
    }
  }

  if (count($entries) === 1) {
    return $entries[0];
  }

  return null;
}

/**
 * Resolve a compiled WebP asset path from a Vite manifest (e.g. Zia avatar).
 *
 * @param array<string, mixed> $manifest
 */
function zippio_resolve_vite_manifest_webp_file(array $manifest): ?string {
  foreach ($manifest as $item) {
    if (!is_array($item)) {
      continue;
    }

    $file = $item['file'] ?? null;
    if (!is_string($file) || $file === '') {
      continue;
    }

    if (str_ends_with($file, '.webp')) {
      return $file;
    }
  }

  return null;
}

/**
 * @param mixed $value
 */
function zippio_sanitize_integration_enabled($value): bool {
  return (bool) rest_sanitize_boolean($value);
}

/**
 * @param array<string, mixed> $data
 * @return array{enabled: bool, subject: string, message: string, to: string}
 */
function zippio_sanitize_email_integration(array $data): array {
  return [
    'enabled' => zippio_sanitize_integration_enabled($data['enabled'] ?? false),
    'subject' => sanitize_text_field((string) ($data['subject'] ?? '')),
    'message' => sanitize_textarea_field((string) ($data['message'] ?? '')),
    'to' => zippio_normalize_recipient_list_string((string) ($data['to'] ?? '')),
  ];
}

/**
 * @return string[] Valid, normalized addresses (may be empty).
 */
function zippio_sanitize_recipient_literal(string $part): ?string {
  if ($part === '') {
    return null;
  }

  $sanitized = Zippio_Template_Sanitizer::sanitize_recipient($part);
  if ($sanitized === null) {
    return null;
  }

  if (strcasecmp($sanitized, $part) !== 0) {
    return null;
  }

  return $sanitized;
}

function zippio_parse_recipient_list(string $raw): array {
  $parts = array_map('trim', explode(',', $raw));
  $valid = [];
  foreach ($parts as $part) {
    if ($part === '') {
      continue;
    }
    $sanitized = zippio_sanitize_recipient_literal($part);
    if ($sanitized !== null) {
      $valid[] = $sanitized;
    }
  }

  return $valid;
}

/** Store as comma-separated unique list (case-insensitive dedupe) for options/JSON. */
function zippio_normalize_recipient_list_string(string $raw): string {
  $valid = zippio_parse_recipient_list($raw);
  $seen = [];
  $unique = [];
  foreach ($valid as $email) {
    $key = strtolower($email);
    if (isset($seen[$key])) {
      continue;
    }
    $seen[$key] = true;
    $unique[] = $email;
  }

  return implode(', ', $unique);
}

/**
 * Whether a raw comma-separated list is acceptable on save (empty is allowed).
 */
function zippio_recipient_list_is_strictly_valid(string $raw): bool {
  if (trim($raw) === '') {
    return true;
  }

  foreach (array_map('trim', explode(',', $raw)) as $part) {
    if ($part === '') {
      continue;
    }
    if (zippio_sanitize_recipient_literal($part) === null) {
      return false;
    }
  }

  return true;
}

/**
 * @param array<string, mixed> $form
 * @param array<string, mixed> $email_settings Global `zippio_email_settings`.
 * @return string[] Resolved admin To addresses for send/save checks.
 */
function zippio_resolve_admin_recipient_emails(array $form, array $email_settings): array {
  $form_to = is_string($form['email']['to'] ?? null) ? $form['email']['to'] : '';
  $parsed = zippio_parse_recipient_list($form_to);
  if ($parsed !== []) {
    return $parsed;
  }

  $global = is_string($email_settings['to'] ?? null) ? (string) $email_settings['to'] : '';
  $parsed = zippio_parse_recipient_list($global);
  if ($parsed !== []) {
    return $parsed;
  }

  return zippio_parse_recipient_list((string) get_option('admin_email'));
}

/**
 * @param mixed $value
 */
function zippio_sanitize_servicem8_uuid($value): string {
  if (!is_string($value)) {
    return '';
  }

  $value = sanitize_text_field(wp_unslash($value));
  if ($value === '') {
    return '';
  }

  if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value)) {
    return '';
  }

  return strtolower($value);
}

/**
 * @param mixed $value
 */
function zippio_sanitize_template_field($value): string {
  if (!is_string($value)) {
    return '';
  }

  return sanitize_textarea_field(wp_unslash($value));
}

/**
 * @param array<string, mixed> $data
 * @return array<string, bool|string>
 */
function zippio_sanitize_servicem8_integration(array $data): array {
  return [
    'enabled' => zippio_sanitize_integration_enabled($data['enabled'] ?? false),
    'staff_uuid' => zippio_sanitize_servicem8_uuid($data['staff_uuid'] ?? ''),
    'job_category_uuid' => zippio_sanitize_servicem8_uuid($data['job_category_uuid'] ?? ''),
    'job_address' => zippio_sanitize_template_field($data['job_address'] ?? ''),
    'job_description' => zippio_sanitize_template_field($data['job_description'] ?? ''),
    'work_completed' => zippio_sanitize_template_field($data['work_completed'] ?? ''),
    'job_date' => sanitize_text_field((string) ($data['job_date'] ?? '')),
    'job_time' => sanitize_text_field((string) ($data['job_time'] ?? '')),
    'job_contact_first' => sanitize_text_field((string) ($data['job_contact_first'] ?? '')),
    'job_contact_last' => sanitize_text_field((string) ($data['job_contact_last'] ?? '')),
    'job_contact_email' => sanitize_text_field((string) ($data['job_contact_email'] ?? '')),
    'job_contact_phone' => sanitize_text_field((string) ($data['job_contact_phone'] ?? '')),
    'job_contact_mobile' => sanitize_text_field((string) ($data['job_contact_mobile'] ?? '')),
  ];
}

/**
 * SVG markup for the Zippio admin menu icon (opaque strokes on a transparent canvas for CSS masking).
 */
function zippio_admin_menu_icon_svg(): string {
  return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120" aria-hidden="true">'
    .'<path d="M38 38 L60 60 L38 82 M62 38 L84 60 L62 82" fill="none" stroke="#000" stroke-width="13" stroke-linecap="round" stroke-linejoin="round"/>'
    .'</svg>';
}

/**
 * Data URI for use as a CSS mask on the admin menu icon (tinted via currentColor like dashicons).
 */
function zippio_admin_menu_icon_mask_data_uri(): string {
  static $url = null;

  if (is_string($url)) {
    return $url;
  }

  $url = 'data:image/svg+xml;base64,'.base64_encode(zippio_admin_menu_icon_svg());

  return $url;
}

/**
 * Zippio admin pages that render the license notice inside the page content.
 *
 * @return list<string>
 */
function zippio_admin_pages_with_inline_license_notice(): array {
  return [
    'zippio',
    'zippio-new',
    'zippio-edit',
    'zippio-settings',
  ];
}

/**
 * Zippio admin pages that render the ServiceM8 reconnect notice inside page content.
 *
 * @return list<string>
 */
function zippio_admin_pages_with_inline_servicem8_notice(): array {
  return zippio_admin_pages_with_inline_license_notice();
}

/**
 * Zippio admin pages that render failed-delivery notices inside page content.
 *
 * @return list<string>
 */
function zippio_admin_pages_with_inline_submission_delivery_notice(): array {
  $pages = zippio_admin_pages_with_inline_license_notice();
  $pages[] = Zippio_Admin_Access::PAGE_DELIVERY_FAILURES;

  return $pages;
}

/**
 * Admin URL for the failed submission delivery screen.
 */
function zippio_submission_delivery_failures_url(): string {
  return admin_url('admin.php?page='.Zippio_Admin_Access::PAGE_DELIVERY_FAILURES);
}

/**
 * Count of submission jobs that exhausted retries.
 */
function zippio_submission_dead_letter_count(): int {
  return Zippio_Submission_Queue::get_dead_letter_count();
}

/**
 * User-facing label for a queued submission job type.
 */
function zippio_submission_job_type_label(string $type): string {
  return match ($type) {
    Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN => __('Admin notification email', 'zippio'),
    Zippio_Submission_Job_Repository::TYPE_EMAIL_CUSTOMER => __('Customer email', 'zippio'),
    Zippio_Submission_Job_Repository::TYPE_SERVICEM8 => __('ServiceM8 sync', 'zippio'),
    default => __('Delivery', 'zippio'),
  };
}

/**
 * Render a warning when queued emails or CRM syncs failed after all retries.
 */
function zippio_render_submission_delivery_notice(): void {
  if (!current_user_can('manage_options')) {
    return;
  }

  $failed_count = zippio_submission_dead_letter_count();
  if ($failed_count <= 0) {
    return;
  }

  $failures_url = zippio_submission_delivery_failures_url();

  echo '<div class="notice notice-error"><p>';
  echo esc_html(
    sprintf(
      /* translators: %d: number of failed delivery jobs */
      _n(
        '%d form submission could not be delivered after multiple attempts.',
        '%d form submissions could not be delivered after multiple attempts.',
        $failed_count,
        'zippio',
      ),
      $failed_count,
    ),
  );
  echo ' ';
  echo '<a href="'.esc_url($failures_url).'">'.esc_html__('Review failed deliveries', 'zippio').'</a>';
  echo '</p></div>';
}

/**
 * Settings URL for the ServiceM8 (CRM) tab.
 */
function zippio_servicem8_settings_url(): string {
  return admin_url('admin.php?page=zippio-settings');
}

/**
 * Whether ServiceM8 OAuth was disconnected and needs admin reconnect.
 */
function zippio_servicem8_needs_reconnect_notice(): bool {
  if (!Zippio_License::can_use_servicem8()) {
    return false;
  }

  return (new Zippio_ServiceM8_OAuth_Tokens())->needs_reconnect_notice();
}

/**
 * Anchor for the paid install offer, or empty when no usable checkout URL is configured.
 */
function zippio_install_checkout_offer_link(): string {
  $url = Zippio_Setup_Wizard::install_checkout_url_for_notice();
  if ($url === '') {
    return '';
  }

  return '<a href="'.esc_url($url).'" target="_blank" rel="noopener noreferrer">'
    .esc_html__('Stuck? We’ll set it up for you', 'zippio')
    .'</a>';
}

/**
 * Render a ServiceM8 reconnect notice on plugin admin screens.
 */
function zippio_render_servicem8_notice(): void {
  if (!current_user_can('manage_options')) {
    return;
  }

  if (zippio_servicem8_needs_reconnect_notice()) {
    $settings_url = zippio_servicem8_settings_url();

    echo '<div class="notice notice-warning is-dismissible"><p>';
    echo esc_html__('ServiceM8 connection lost.', 'zippio').' ';
    echo '<a href="'.esc_url($settings_url).'">'.esc_html__('Reconnect', 'zippio').'</a> ';
    echo esc_html__('to resume CRM sync.', 'zippio');
    $install_offer_link = zippio_install_checkout_offer_link();
    if ($install_offer_link !== '') {
      echo ' '.$install_offer_link;
    }
    echo '</p></div>';

  }
}

/**
 * User-facing AJAX error message for ServiceM8 metadata loads.
 */
function zippio_servicem8_ajax_error_message(string $context): string {
  $tokens = new Zippio_ServiceM8_OAuth_Tokens();

  if ($tokens->needs_reconnect_notice()) {
    return zippio_user_error_message('servicem8_auth_revoked');
  }

  if (!$tokens->is_connected()) {
    return zippio_user_error_message('servicem8_not_connected');
  }

  if (Zippio_ServiceM8_Api_Client::get_last_http_status() === 402) {
    return zippio_user_error_message('servicem8_payment_required');
  }

  return zippio_user_error_message($context);
}

/**
 * Parse the `page` query argument from a WordPress admin URL.
 */
function zippio_parse_admin_page_slug(string $admin_url): string {
  $query = parse_url($admin_url, PHP_URL_QUERY);
  if (!is_string($query)) {
    return '';
  }

  parse_str($query, $params);
  $page = $params['page'] ?? '';

  return is_string($page) ? $page : '';
}

/**
 * Whether a submenu entry exists under a parent admin menu slug.
 */
function zippio_is_admin_submenu_registered(string $parent_slug, string $page_slug): bool {
  if ($page_slug === '') {
    return false;
  }

  global $submenu;
  if (!isset($submenu[$parent_slug]) || !is_array($submenu[$parent_slug])) {
    return false;
  }

  foreach ($submenu[$parent_slug] as $item) {
    if (is_array($item) && ($item[2] ?? '') === $page_slug) {
      return true;
    }
  }

  return false;
}

/**
 * Admin URL for the License & Domain settings tab.
 */
function zippio_get_license_settings_admin_url(): string {
  return admin_url('admin.php?page='.Zippio_Admin_Access::PAGE_SETTINGS);
}

/**
 * Render the license admin notice inside plugin page templates.
 */
function zippio_render_license_notice(): void {
  if (!current_user_can('manage_options')) {
    return;
  }

  $notice = Zippio_License::get_admin_notice();
  if ($notice === null) {
    return;
  }

  $account_url = Zippio_License::get_account_url();

  printf('<div class="%s"><p>', esc_attr($notice['type']));
  echo esc_html($notice['message']);
  if ($account_url !== '' && $notice['account_link_text'] !== '') {
    echo ' <a href="'.esc_url($account_url).'">'.esc_html($notice['account_link_text']).'</a>';
  }
  echo '</p></div>';
}

/**
 * Admin notice on the forms list when setup was dismissed or left incomplete.
 */
function zippio_render_setup_wizard_resume_notice(): void {
  if (!Zippio_Setup_Wizard::should_show_resume_notice()) {
    return;
  }

  $resume_url = Zippio_Setup_Wizard::get_admin_url(Zippio_Setup_Wizard::get_current_step());
  $settings_url = admin_url('admin.php?page='.Zippio_Admin_Access::PAGE_SETTINGS);

  echo '<div class="notice notice-info"><p>';
  esc_html_e(
    'Zippio setup is not finished. You can resume the guided setup or configure the same options manually in Settings and Edit Form.',
    'zippio',
  );
  printf(
    ' <a href="%1$s">%2$s</a>',
    esc_url($resume_url),
    esc_html__('Resume setup', 'zippio'),
  );
  printf(
    ' <a href="%1$s">%2$s</a>',
    esc_url($settings_url),
    esc_html__('Open settings', 'zippio'),
  );
  echo '</p></div>';
}

/**
 * Rewrite a zippio-proxy base URL for server-side HTTP from WordPress in Docker.
 *
 * Traefik URLs such as localhost:8200 and api.localhost:8200 reach the proxy on the host
 * but not from the WordPress container; the shared Compose service hostname works there.
 */
function zippio_resolve_zippio_proxy_internal_base_url(string $configured): string {
  $configured = untrailingslashit($configured);
  if ($configured === '') {
    return '';
  }

  $parsed = wp_parse_url($configured);
  if (!is_array($parsed)) {
    return $configured;
  }

  $host = strtolower((string) ($parsed['host'] ?? ''));
  $port = isset($parsed['port']) ? (int) $parsed['port'] : null;
  $is_local_traefik = ($host === 'localhost' || $host === 'api.localhost') && $port === 8200;

  if (!$is_local_traefik) {
    return $configured;
  }

  $path = $parsed['path'] ?? '';

  return untrailingslashit('http://zippio-proxy-api'.$path);
}

/**
 * Rewrite a zippio-proxy base URL for browser redirects from wp-admin.
 *
 * Docker internal hostnames are not reachable from the site operator's browser.
 */
function zippio_resolve_zippio_proxy_browser_base_url(string $configured): string {
  $configured = untrailingslashit($configured);
  if ($configured === '') {
    return '';
  }

  $parsed = wp_parse_url($configured);
  if (!is_array($parsed)) {
    return $configured;
  }

  $host = strtolower((string) ($parsed['host'] ?? ''));
  if ($host !== 'zippio-proxy-api') {
    return $configured;
  }

  $path = $parsed['path'] ?? '';

  return untrailingslashit('http://localhost:8200'.$path);
}

/**
 * Whether ServiceM8 OAuth can run via zippio-proxy (base URL + Freemius install auth).
 */
function zippio_servicem8_oauth_proxy_is_configured(): bool {
  return (new Zippio_ServiceM8_OAuth_Proxy_Config())->is_configured();
}

/**
 * Admin notice when the ServiceM8 OAuth proxy is not configured on the server.
 */
function zippio_get_servicem8_oauth_proxy_not_configured_message(): string {
  $missing = [];

  if (!defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL') || ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL === '') {
    $missing[] = 'ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL';
  }

  if ($missing === [] && !Zippio_Proxy_Install_Auth::can_authenticate()) {
    return __(
      'ServiceM8 OAuth is unavailable until this site has an active Zippio license with valid Freemius install credentials.',
      'zippio',
    );
  }

  if ($missing === []) {
    return __(
      'ServiceM8 OAuth is unavailable because the OAuth proxy is not configured on this server. Contact your hosting provider or plugin vendor to complete setup.',
      'zippio',
    );
  }

  return sprintf(
    /* translators: %s: comma-separated environment variable names */
    __(
      'ServiceM8 OAuth is unavailable until the server environment defines %s (ServiceM8 app credentials are configured on the OAuth proxy, not in WordPress).',
      'zippio',
    ),
    implode(', ', $missing),
  );
}

/**
 * Admin URL for the ServiceM8 OAuth connect action.
 *
 * @param int|null $wizard_step When set, OAuth completion redirects back to this setup wizard step.
 */
function zippio_get_servicem8_oauth_connect_url(?int $wizard_step = null): string {
  $url = admin_url('admin-post.php?action=zippio_servicem8_oauth_connect');

  if ($wizard_step !== null && Zippio_Setup_Wizard_Constants::is_valid_step($wizard_step)) {
    $url = add_query_arg(
      [
        Zippio_ServiceM8_OAuth::RETURN_TO_ARG => Zippio_ServiceM8_OAuth::RETURN_TO_WIZARD,
        Zippio_ServiceM8_OAuth::RETURN_STEP_ARG => (string) $wizard_step,
      ],
      $url,
    );
  }

  return wp_nonce_url(
    $url,
    Zippio_ServiceM8_OAuth::NONCE_CONNECT,
  );
}

/**
 * Admin URL for the ServiceM8 OAuth disconnect action.
 *
 * @param int|null $wizard_step When set, redirect back to this setup wizard step after disconnect.
 */
function zippio_get_servicem8_oauth_disconnect_url(?int $wizard_step = null): string {
  $url = admin_url('admin-post.php?action=zippio_servicem8_oauth_disconnect');

  if ($wizard_step !== null && Zippio_Setup_Wizard_Constants::is_valid_step($wizard_step)) {
    $url = add_query_arg(
      [
        Zippio_ServiceM8_OAuth::RETURN_TO_ARG => Zippio_ServiceM8_OAuth::RETURN_TO_WIZARD,
        Zippio_ServiceM8_OAuth::RETURN_STEP_ARG => (string) $wizard_step,
      ],
      $url,
    );
  }

  return wp_nonce_url(
    $url,
    Zippio_ServiceM8_OAuth::NONCE_DISCONNECT,
  );
}

/**
 * User-facing message for a ServiceM8 OAuth error code.
 */
function zippio_servicem8_oauth_error_message(string $error_code): string {
  $messages = [
    'nonce_failed' => __('Security check failed. Please try again.', 'zippio'),
    'license_inactive' => __('ServiceM8 requires an active subscription on this domain.', 'zippio'),
    'not_configured' => zippio_get_servicem8_oauth_proxy_not_configured_message(),
    'oauth_denied' => __('ServiceM8 authorization was denied.', 'zippio'),
    'token_exchange_failed' => __(
      'Could not complete the ServiceM8 connection handoff. The authorization may have expired — try Connect again.',
      'zippio',
    ),
    'store_failed' => __('Could not save the ServiceM8 connection. Please try again.', 'zippio'),
  ];

  return $messages[$error_code] ?? __('ServiceM8 connection failed. Please try again.', 'zippio');
}

/**
 * Format granted OAuth scopes for display in admin settings.
 */
function zippio_format_servicem8_scope_summary(string $scope): string {
  $scopes = array_values(array_filter(array_map('trim', explode(' ', $scope))));
  if ($scopes === []) {
    return '';
  }

  return sprintf(
    /* translators: %s: comma-separated OAuth scope names */
    __('Granted permissions: %s', 'zippio'),
    implode(', ', $scopes),
  );
}

/**
 * Whether the settings API error queue contains entries of the given type.
 */
function zippio_admin_settings_has_errors(string $type = 'error'): bool {
  foreach (get_settings_errors() as $error) {
    if (!is_array($error)) {
      continue;
    }
    $entry_type = is_string($error['type'] ?? null) ? $error['type'] : 'error';
    if ($type === '' || $entry_type === $type) {
      return true;
    }
  }

  return false;
}

/**
 * Render settings API errors and a save-success notice on Zippio options pages.
 */
function zippio_render_admin_settings_api_notices(): void {
  if (!current_user_can('manage_options')) {
    return;
  }

  settings_errors();

  // phpcs:disable WordPress.Security.NonceVerification.Recommended -- display-only redirect query args.
  if (
    isset($_GET['settings-updated'])
    && $_GET['settings-updated'] === 'true'
    && !zippio_admin_settings_has_errors()
  ) {
    echo '<div class="notice notice-success"><p>'.esc_html__('Settings saved!', 'zippio').'</p></div>';
  }
  // phpcs:enable
}

/**
 * Render ServiceM8 OAuth handoff and connect-flow notices on the settings page.
 */
function zippio_render_servicem8_oauth_notice(): void {
  if (!current_user_can('manage_options')) {
    return;
  }

  // phpcs:disable WordPress.Security.NonceVerification.Recommended
  $notice = isset($_GET[Zippio_ServiceM8_OAuth::NOTICE_ARG])
    ? sanitize_key(wp_unslash((string) $_GET[Zippio_ServiceM8_OAuth::NOTICE_ARG]))
    : '';
  $error_code = isset($_GET[Zippio_ServiceM8_OAuth::ERROR_CODE_ARG])
    ? sanitize_key(wp_unslash((string) $_GET[Zippio_ServiceM8_OAuth::ERROR_CODE_ARG]))
    : '';
  $handoff = isset($_GET[Zippio_ServiceM8_OAuth::HANDOFF_ARG])
    ? sanitize_text_field(wp_unslash((string) $_GET[Zippio_ServiceM8_OAuth::HANDOFF_ARG]))
    : '';
  // phpcs:enable

  if ($notice === '') {
    return;
  }

  if ($notice === Zippio_ServiceM8_OAuth::NOTICE_CONNECTED && $handoff !== '') {
    return;
  }

  switch ($notice) {
    case Zippio_ServiceM8_OAuth::NOTICE_CONNECTED:
      $type = 'success';
      $message = __('ServiceM8 connected successfully.', 'zippio');
      break;
    case Zippio_ServiceM8_OAuth::NOTICE_DISCONNECTED:
      $type = 'success';
      $message = __('ServiceM8 disconnected.', 'zippio');
      break;
    case Zippio_ServiceM8_OAuth::NOTICE_ERROR:
      $type = 'error';
      $message = zippio_servicem8_oauth_error_message($error_code);
      break;
    default:
      return;
  }

  printf('<div class="notice notice-%1$s is-dismissible"><p>', esc_attr($type));
  echo esc_html($message);

  if (
    $notice === Zippio_ServiceM8_OAuth::NOTICE_ERROR
    && $error_code === 'token_exchange_failed'
    && Zippio_License::can_use_servicem8()
    && zippio_servicem8_oauth_proxy_is_configured()
  ) {
    $wizard_step = null;
    if (
      isset($_GET['page'])
      && sanitize_text_field(wp_unslash((string) $_GET['page']))
        === Zippio_Admin_Access::PAGE_SETUP_WIZARD
    ) {
      $display_step = Zippio_Setup_Wizard::resolve_display_step();
      if (
        Zippio_Setup_Wizard_Constants::slug_for_step($display_step)
        === Zippio_Setup_Wizard_Constants::STEP_SLUG_SERVICEM8_CONNECT
      ) {
        $wizard_step = $display_step;
      }
    }

    echo ' <a href="'.esc_url(zippio_get_servicem8_oauth_connect_url($wizard_step)).'">';
    echo esc_html__('Connect to ServiceM8', 'zippio');
    echo '</a>';
  }

  if ($notice === Zippio_ServiceM8_OAuth::NOTICE_ERROR) {
    $install_offer_link = zippio_install_checkout_offer_link();
    if ($install_offer_link !== '') {
      echo ' '.$install_offer_link;
    }
  }

  echo '</p></div>';
}

/**
 * @param array<string, mixed>|null $settings
 * @param string[] $required_fields
 */
function zippio_render_integration_status_icon(
  ?array $settings,
  string $label,
  array $required_fields = [],
  bool $premium_gated = false,
): void {
  if ($premium_gated && Zippio_License::is_premium_unavailable()) {
    echo '<span class="zippio-status-icon" title="'.esc_attr(
      $label.' unavailable — active subscription required',
    ).'" style="color:#dc2626;">&#10007;</span>';

    return;
  }

  $has_empty = false;

  if (is_array($settings)) {
    foreach ($required_fields as $field) {
      if (empty($settings[$field])) {
        $has_empty = true;
        break;
      }
    }
  }

  $enabled = is_array($settings) && zippio_setting_is_enabled($settings);

  if ($enabled && $has_empty && $required_fields !== []) {
    echo '<span class="zippio-status-icon" title="'.esc_attr($label.' enabled, but not all fields filled').'" style="color:#f59e42;">&#9888;</span>';
    return;
  }

  if ($enabled) {
    echo '<span class="zippio-status-icon" title="'.esc_attr($label.' enabled').'" style="color:#16a34a;">&#10003;</span>';
    return;
  }

  echo '<span class="zippio-status-icon" title="'.esc_attr($label.' disabled').'" style="color:#dc2626;">&#10007;</span>';
}

/**
 * @param object|null $form
 * @return array{name: string, fields: array<int, mixed>, email: array<string, mixed>, customer_email: array<string, mixed>, servicem8: array<string, mixed>}
 */
/**
 * Stable id for a labeled public form control.
 */
function zippio_public_form_field_control_id(int $form_id, string $variable): string {
  return 'zippio-form-'.$form_id.'-'.$variable;
}

/**
 * @param array<string, mixed> $field
 */
function zippio_public_form_field_data_label_attr(array $field): string {
  $label = !empty($field['label']) && is_string($field['label']) ? $field['label'] : '';

  if ($label === '') {
    return '';
  }

  return ' data-label="'.esc_attr($label).'"';
}

/**
 * @param array<string, mixed> $field
 */
function zippio_public_form_field_aria_required_attr(array $field): string {
  return !empty($field['is_required']) ? ' aria-required="true"' : '';
}

/**
 * @param array<string, mixed> $field
 */
function zippio_public_form_field_label_html(array $field, string $control_id): string {
  $label = !empty($field['label']) && is_string($field['label']) ? $field['label'] : '';
  $text = esc_html($label);

  return '<label for="'.esc_attr($control_id).'" class="zippio-field__label">'.$text.'</label>';
}

/**
 * Render validation constraint data-* attributes for a public form field.
 *
 * @param array<string, mixed> $field
 */
function zippio_field_validation_attributes(array $field): string {
  $constraints = Zippio_Form_Validator::get_field_markup_constraints($field);
  $attributes = '';

  foreach ($constraints as $key => $value) {
    $attribute_name = 'data-'.str_replace('_', '-', $key);
    $attributes .= ' '.$attribute_name.'="'.esc_attr((string) $value).'"';
  }

  return $attributes;
}

if (!function_exists('zippio_form_shortcode_text')) {
  function zippio_form_shortcode_text(int|string $form_id): string {
    return '[zippio-form id="'.(string) $form_id.'"]';
  }
}

if (!function_exists('zippio_render_form_shortcode')) {
  function zippio_render_form_shortcode(int|string $form_id): void {
    $shortcode = zippio_form_shortcode_text($form_id);
    ?>
    <span class="zippio-shortcode">
      <code
        class="zippio-shortcode__code"
        data-copy-text="<?php echo esc_attr($shortcode); ?>"
        role="button"
        tabindex="0"
        aria-label="<?php echo esc_attr__('Copy shortcode', 'zippio'); ?>"
        title="<?php echo esc_attr__('Copy shortcode', 'zippio'); ?>"
      ><?php echo esc_html($shortcode); ?></code>
    </span>
    <?php
  }
}

/**
 * Parse and sanitize appearance JSON from a form save POST payload.
 *
 * @param int $form_id Existing form id when updating; used to retain stored brandColor on invalid submit.
 * @return array<string, mixed>|null Sanitized settings, or null when absent/invalid.
 */
function zippio_parse_form_appearance_from_post(int $form_id = 0): ?array {
  if (!isset($_POST['appearance'])) {
    return null;
  }

  $raw = wp_unslash((string) $_POST['appearance']);
  if ($raw === '') {
    return null;
  }

  $decoded = json_decode($raw, true);
  if (!is_array($decoded)) {
    return null;
  }

  $stored = null;
  if ($form_id > 0) {
    $form = zippio_form_repository()->find_by_id($form_id);
    if ($form !== null && isset($form['appearance']) && $form['appearance'] !== '') {
      $stored_decoded = json_decode((string) $form['appearance'], true);
      if (is_array($stored_decoded)) {
        $stored = $stored_decoded;
      }
    }
  }

  return Zippio_Form_Appearance::sanitize_settings($decoded, $stored);
}

/**
 * @return array<string, mixed>
 */
function zippio_get_global_form_appearance_defaults(): array {
  $stored = get_option(
    Zippio_Form_Appearance::OPTION_DEFAULTS,
    Zippio_Form_Appearance::get_defaults()
  );

  return Zippio_Form_Appearance::sanitize_settings(is_array($stored) ? $stored : []);
}

/**
 * @return array<string, mixed>
 */
function zippio_get_form_appearance_settings(?object $form = null): array {
  if ($form !== null) {
    if (isset($form->appearance) && $form->appearance !== null && $form->appearance !== '') {
      $decoded = json_decode((string) $form->appearance, true);
      if (is_array($decoded)) {
        return Zippio_Form_Appearance::sanitize_settings($decoded);
      }
    }

    // Existing form without stored appearance: do not bind to live global defaults.
    return Zippio_Form_Appearance::get_defaults();
  }

  return zippio_get_global_form_appearance_defaults();
}

/**
 * @param array<string, mixed>|null $palette_raw Optional fixture for tests.
 *
 * @return list<array{color: string, name: string, slug: string}>
 */
function zippio_get_theme_color_palette(?array $palette_raw = null): array {
  if ($palette_raw === null) {
    $palette_raw = apply_filters('zippio_theme_color_palette_raw', null);
  }

  if ($palette_raw === null && function_exists('wp_get_global_settings')) {
    $settings = wp_get_global_settings(['color', 'palette']);
    $palette_raw = is_array($settings) ? $settings : [];
  }

  if (!is_array($palette_raw)) {
    $palette_raw = [];
  }

  return Zippio_Form_Appearance_Palette::read_palette($palette_raw);
}

/**
 * @param array<string, mixed>|null $typography_raw
 * @param array<string, mixed>|null $font_presets_raw
 */
function zippio_get_theme_font_family(?array $typography_raw = null, ?array $font_presets_raw = null): string {
  if ($typography_raw === null) {
    $typography_raw = apply_filters('zippio_theme_typography_raw', null);
  }

  if ($typography_raw === null && function_exists('wp_get_global_settings')) {
    $typography_raw = wp_get_global_settings(['typography']);
  }

  if ($font_presets_raw === null) {
    $font_presets_raw = apply_filters('zippio_theme_font_presets_raw', null);
  }

  if ($font_presets_raw === null && function_exists('wp_get_global_settings')) {
    $font_presets_raw = wp_get_global_settings(['typography', 'fontFamilies']);
  }

  return Zippio_Form_Appearance_Theme_Font::resolve_font_family($typography_raw, $font_presets_raw);
}

/**
 * @return array<string, mixed>
 */
function zippio_maybe_sync_wizard_form_appearance_defaults(string $appearance_json): void {
  if (!class_exists('Zippio_Setup_Wizard') || !Zippio_Setup_Wizard::is_post_wizard_context()) {
    return;
  }

  $step = Zippio_Setup_Wizard::get_current_step();
  if (Zippio_Setup_Wizard_Constants::slug_for_step($step) !== Zippio_Setup_Wizard_Constants::STEP_SLUG_FORM_APPEARANCE) {
    return;
  }

  $decoded = json_decode($appearance_json, true);
  if (!is_array($decoded)) {
    return;
  }

  update_option(
    Zippio_Form_Appearance::OPTION_DEFAULTS,
    Zippio_Form_Appearance::sanitize_settings($decoded),
    false,
  );
}

function zippio_get_form_appearance_editor_payload(?object $form = null): array {
  $global_defaults = zippio_get_global_form_appearance_defaults();

  $payload = [
    'defaults' => Zippio_Form_Appearance::get_defaults(),
    'globalDefaults' => $global_defaults,
    'appearance' => $form === null ? $global_defaults : zippio_get_form_appearance_settings($form),
    'context' => $form === null ? 'settings' : 'form',
    'themePalette' => zippio_get_theme_color_palette(),
    'themeFontFamily' => zippio_get_theme_font_family(),
  ];

  if ($form !== null) {
    $fields = json_decode($form->fields ?? '[]', true);
    $payload['formFields'] = is_array($fields) ? $fields : [];
  }

  return $payload;
}

function zippio_get_form_editor_data(?object $form = null): array {
  if ($form === null) {
    return [
      'name' => '',
      'fields' => [],
      'email' => [],
      'customer_email' => [],
      'servicem8' => [],
      'appearance' => zippio_get_form_appearance_settings(null),
    ];
  }

  $email = json_decode($form->email ?? '{}', true);
  $customer_email = json_decode($form->customer_email ?? '{}', true);
  $servicem8 = json_decode($form->servicem8 ?? '{}', true);

  return [
    'name' => sanitize_text_field((string) ($form->name ?? '')),
    'fields' => json_decode($form->fields ?? '[]', true) ?: [],
    'email' => is_array($email) ? zippio_sanitize_email_integration($email) : [],
    'customer_email' => is_array($customer_email) ? zippio_sanitize_email_integration($customer_email) : [],
    'servicem8' => is_array($servicem8) ? zippio_sanitize_servicem8_integration($servicem8) : [],
    'appearance' => zippio_get_form_appearance_settings($form),
  ];
}

/**
 * Hidden inputs so wizard form steps can POST a subset of tabs without wiping other integrations.
 *
 * @param 'email'|'customer_email'|'servicem8'|'appearance' $active_integration Integration edited on the current wizard step.
 */
function zippio_render_wizard_form_preservation_fields(
  array $formData,
  string $active_integration,
): void {
  $fields_json = wp_json_encode($formData['fields'] ?? []);
  if (!is_string($fields_json)) {
    $fields_json = '[]';
  }

  echo '<input type="hidden" name="name" value="'.esc_attr((string) ($formData['name'] ?? '')).'" />';
  echo '<input type="hidden" name="fields" value="'.esc_attr($fields_json).'" />';

  foreach (['email', 'customer_email'] as $integration_key) {
    if ($integration_key === $active_integration) {
      continue;
    }

    $integration = is_array($formData[$integration_key] ?? null)
      ? $formData[$integration_key]
      : [];

    if (!empty($integration['enabled'])) {
      printf(
        '<input type="hidden" name="%1$s[enabled]" value="1" />',
        esc_attr($integration_key),
      );
    }

    printf(
      '<input type="hidden" name="%1$s[subject]" value="%2$s" />',
      esc_attr($integration_key),
      esc_attr((string) ($integration['subject'] ?? '')),
    );
    printf(
      '<input type="hidden" name="%1$s[message]" value="%2$s" />',
      esc_attr($integration_key),
      esc_attr((string) ($integration['message'] ?? '')),
    );

    if ($integration_key === 'email') {
      printf(
        '<input type="hidden" name="%1$s[to]" value="%2$s" />',
        esc_attr($integration_key),
        esc_attr((string) ($integration['to'] ?? '')),
      );
    }
  }

  $servicem8 = is_array($formData['servicem8'] ?? null) ? $formData['servicem8'] : [];
  if ($active_integration !== 'servicem8') {
    if (!empty($servicem8['enabled'])) {
      echo '<input type="hidden" name="servicem8[enabled]" value="1" />';
    }

    $servicem8_scalar_fields = [
      'staff_uuid',
      'job_category_uuid',
      'job_address',
      'job_description',
      'work_completed',
      'job_date',
      'job_time',
      'job_contact_first',
      'job_contact_last',
      'job_contact_email',
      'job_contact_phone',
      'job_contact_mobile',
    ];

    foreach ($servicem8_scalar_fields as $field_key) {
      printf(
        '<input type="hidden" name="servicem8[%1$s]" value="%2$s" />',
        esc_attr($field_key),
        esc_attr((string) ($servicem8[$field_key] ?? '')),
      );
    }
  }
}

function zippio_form_repository(): Zippio_Form_Repository {
  static $repository = null;

  if ($repository === null) {
    $repository = new Zippio_Form_Repository();
  }

  return $repository;
}

function zippio_servicem8_cache_repository(): Zippio_ServiceM8_Cache_Repository {
  static $repository = null;

  if ($repository === null) {
    $repository = new Zippio_ServiceM8_Cache_Repository();
  }

  return $repository;
}

function zippio_submission_job_repository(): Zippio_Submission_Job_Repository {
  static $repository = null;

  if ($repository === null) {
    $repository = new Zippio_Submission_Job_Repository();
  }

  return $repository;
}

/**
 * Whether a plugin settings group is enabled.
 *
 * WordPress checkboxes store enabled as the string '1', not boolean true.
 */
function zippio_setting_is_enabled(array $settings): bool {
  if (!isset($settings['enabled'])) {
    return false;
  }

  $enabled = $settings['enabled'];

  if (is_bool($enabled)) {
    return $enabled;
  }

  if (is_int($enabled)) {
    return $enabled === 1;
  }

  if (is_string($enabled)) {
    return in_array(strtolower($enabled), ['1', 'true', 'on', 'yes'], true);
  }

  return false;
}

/**
 * Escape a string for use inside an OData single-quoted string literal.
 *
 * Single quotes are doubled per OData rules; control characters are removed.
 */
function zippio_escape_odata_string(string $value): string {
  $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';

  return str_replace("'", "''", $value);
}

/**
 * Verify a reCAPTCHA v3 token with Google's siteverify API.
 *
 * @return array{success: bool, message?: string}
 */
function zippio_verify_recaptcha(
  string $token,
  string $secret_key,
  float $min_score = 0.5,
  string $expected_action = 'zippio_submit'
): array {
  if ($token === '') {
    return [
      'success' => false,
      'message' => 'reCAPTCHA token is required',
    ];
  }

  $remote_ip = '';
  if (isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])) {
    $remote_ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']));
  }

  $response = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', [
    'body' => [
      'secret' => $secret_key,
      'response' => $token,
      'remoteip' => $remote_ip,
    ],
    'timeout' => 10,
  ]);

  if (is_wp_error($response)) {
    return [
      'success' => false,
      'message' => 'reCAPTCHA verification failed',
    ];
  }

  $body = json_decode(wp_remote_retrieve_body($response), true);
  if (!is_array($body) || empty($body['success'])) {
    return [
      'success' => false,
      'message' => 'reCAPTCHA verification failed',
    ];
  }

  if (!isset($body['score'])) {
    return [
      'success' => false,
      'message' => 'reCAPTCHA verification failed',
    ];
  }

  if ((float) $body['score'] < $min_score) {
    return [
      'success' => false,
      'message' => 'reCAPTCHA verification failed',
    ];
  }

  if (isset($body['action']) && $body['action'] !== $expected_action) {
    return [
      'success' => false,
      'message' => 'reCAPTCHA verification failed',
    ];
  }

  return ['success' => true];
}

/**
 * Allowed MIME types for form file uploads (extension => MIME).
 *
 * @return array<string, string>
 */
function zippio_get_allowed_upload_mimes(): array {
  $mimes = [
    'pdf' => 'application/pdf',
    'jpg|jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
  ];

  return apply_filters('zippio_allowed_upload_mimes', $mimes);
}

/**
 * Maximum upload size per file in bytes (default 5 MB).
 */
function zippio_get_max_upload_size(): int {
  return (int) apply_filters('zippio_max_upload_size', 5 * 1024 * 1024);
}

/**
 * Maximum aggregate upload size per submission in bytes (default 25 MB).
 */
function zippio_get_max_submission_upload_size(): int {
  return (int) apply_filters('zippio_max_submission_upload_size', 25 * 1024 * 1024);
}

/**
 * Sum on-disk byte size of files in a submission upload directory.
 */
function zippio_get_submission_upload_dir_size(string $dir): int {
  if ($dir === '' || !is_dir($dir)) {
    return 0;
  }

  $real_dir = realpath($dir);
  if ($real_dir === false) {
    return 0;
  }

  $total = 0;
  $items = scandir($real_dir);
  if (!is_array($items)) {
    return 0;
  }

  foreach ($items as $item) {
    if ($item === '.' || $item === '..') {
      continue;
    }

    $path = $real_dir.'/'.$item;
    if (is_file($path)) {
      $total += (int) filesize($path);
    }
  }

  return $total;
}

/**
 * Executable and script extensions that must always be rejected.
 *
 * @return string[]
 */
function zippio_get_blocked_upload_extensions(): array {
  $blocked = [
    'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar',
    'exe', 'com', 'bat', 'cmd', 'sh', 'bash', 'csh', 'ksh',
    'js', 'vbs', 'wsf', 'scr', 'msi', 'dll', 'cgi', 'pl', 'py', 'rb',
    'htaccess', 'svg',
  ];

  return apply_filters('zippio_blocked_upload_extensions', $blocked);
}

/**
 * Normalize a $_FILES entry into individual file arrays.
 *
 * @param array<string, mixed> $file_entries
 * @return array<int, array<string, mixed>>
 */
function zippio_normalize_file_entries(array $file_entries): array {
  if (!isset($file_entries['tmp_name']) || !is_array($file_entries['tmp_name'])) {
    return [$file_entries];
  }

  $normalized = [];
  foreach ($file_entries['tmp_name'] as $index => $tmp_name) {
    $normalized[] = [
      'name' => $file_entries['name'][$index] ?? '',
      'type' => $file_entries['type'][$index] ?? '',
      'tmp_name' => $tmp_name,
      'error' => $file_entries['error'][$index] ?? UPLOAD_ERR_NO_FILE,
      'size' => $file_entries['size'][$index] ?? 0,
    ];
  }

  return $normalized;
}

/**
 * Whether a detected MIME type matches an allowed declared type.
 */
function zippio_upload_mime_is_allowed(string $detected_mime, string $declared_mime, array $allowed_mimes): bool {
  $allowed_values = array_values($allowed_mimes);

  if (!in_array($declared_mime, $allowed_values, true)) {
    return false;
  }

  if ($detected_mime === $declared_mime) {
    return true;
  }

  return in_array($detected_mime, $allowed_values, true);
}

/**
 * Validate a single uploaded file before it is moved to temp storage.
 *
 * @param array<string, mixed> $file
 * @return array{valid: bool, message?: string}
 */
function zippio_validate_upload_file(array $file): array {
  if (!isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
    return [
      'valid' => false,
      'message' => 'File upload failed. Please try again.',
    ];
  }

  if (empty($file['tmp_name']) || !zippio_is_uploaded_file($file['tmp_name'])) {
    return [
      'valid' => false,
      'message' => 'Invalid file upload.',
    ];
  }

  $filename = isset($file['name']) && is_string($file['name']) ? $file['name'] : '';
  $display_name = $filename !== '' ? $filename : 'uploaded file';

  $max_size = zippio_get_max_upload_size();
  $file_size = isset($file['size']) ? (int) $file['size'] : 0;
  if ($file_size <= 0 || $file_size > $max_size) {
    return [
      'valid' => false,
      'message' => sprintf(
        'File "%s" exceeds the maximum size of %s.',
        sanitize_file_name($display_name),
        size_format($max_size)
      ),
    ];
  }

  $blocked_extensions = zippio_get_blocked_upload_extensions();
  $original_extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
  if ($original_extension !== '' && in_array($original_extension, $blocked_extensions, true)) {
    return [
      'valid' => false,
      'message' => sprintf('File type not allowed: "%s".', sanitize_file_name($display_name)),
    ];
  }

  $allowed_mimes = zippio_get_allowed_upload_mimes();
  $checked = wp_check_filetype_and_ext($file['tmp_name'], $filename, $allowed_mimes);
  if (empty($checked['ext']) || empty($checked['type'])) {
    return [
      'valid' => false,
      'message' => sprintf('File type not allowed: "%s".', sanitize_file_name($display_name)),
    ];
  }

  $checked_extension = strtolower($checked['ext']);
  if (in_array($checked_extension, $blocked_extensions, true)) {
    return [
      'valid' => false,
      'message' => sprintf('File type not allowed: "%s".', sanitize_file_name($display_name)),
    ];
  }

  if (!in_array($checked['type'], array_values($allowed_mimes), true)) {
    return [
      'valid' => false,
      'message' => sprintf('File type not allowed: "%s".', sanitize_file_name($display_name)),
    ];
  }

  if (function_exists('finfo_open')) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo !== false) {
      $detected_mime = finfo_file($finfo, $file['tmp_name']);

      if (
        $detected_mime === false
        || !zippio_upload_mime_is_allowed($detected_mime, $checked['type'], $allowed_mimes)
      ) {
        return [
          'valid' => false,
          'message' => sprintf('File type not allowed: "%s".', sanitize_file_name($display_name)),
        ];
      }
    }
  }

  return ['valid' => true];
}

/**
 * Write index.php and .htaccess deny rules to block direct web access.
 */
function zippio_harden_upload_directory(string $dir): void {
  if ($dir === '' || !is_dir($dir)) {
    return;
  }

  $index_file = trailingslashit($dir).'index.php';
  if (!is_file($index_file)) {
    file_put_contents($index_file, "<?php\n// Silence is golden.\n");
  }

  $htaccess_file = trailingslashit($dir).'.htaccess';
  if (!is_file($htaccess_file)) {
    file_put_contents($htaccess_file, "Require all denied\n");
  }
}

/**
 * Ensure the Zippio temp upload directory exists and is hardened.
 */
function zippio_get_upload_temp_dir(): string {
  $upload_dir = wp_upload_dir();
  if (!empty($upload_dir['error'])) {
    return '';
  }

  $temp_dir = trailingslashit($upload_dir['basedir']).'zippio-temp';
  if (!wp_mkdir_p($temp_dir)) {
    return '';
  }

  zippio_harden_upload_directory($temp_dir);

  return $temp_dir;
}

/**
 * Create a unique per-submission upload directory under the temp base.
 */
function zippio_create_submission_upload_dir(): string {
  $base_dir = zippio_get_upload_temp_dir();
  if ($base_dir === '') {
    return '';
  }

  $submission_dir = trailingslashit($base_dir).wp_generate_password(32, false);
  if (!wp_mkdir_p($submission_dir)) {
    return '';
  }

  zippio_harden_upload_directory($submission_dir);

  return trailingslashit($submission_dir);
}

/**
 * Move a validated upload into a per-submission directory with an opaque filename.
 *
 * @param array<string, mixed> $file
 * @return array{valid: bool, path?: string, name?: string, message?: string}
 */
function zippio_store_uploaded_file(array $file, string $submission_dir): array {
  if (empty($file['tmp_name']) || !zippio_is_uploaded_file($file['tmp_name'])) {
    return [
      'valid' => false,
      'message' => 'Invalid file upload.',
    ];
  }

  if ($submission_dir === '' || !is_dir($submission_dir)) {
    return [
      'valid' => false,
      'message' => 'Unable to store uploaded file.',
    ];
  }

  $original_name = isset($file['name']) && is_string($file['name']) ? $file['name'] : 'upload';
  $display_name = sanitize_file_name($original_name);
  if ($display_name === '') {
    $display_name = 'upload';
  }

  $allowed_mimes = zippio_get_allowed_upload_mimes();
  $checked = wp_check_filetype_and_ext($file['tmp_name'], $original_name, $allowed_mimes);
  if (empty($checked['ext'])) {
    return [
      'valid' => false,
      'message' => 'Unable to store uploaded file.',
    ];
  }

  $stored_filename = wp_generate_password(16, false).'.'.strtolower($checked['ext']);
  $destination = trailingslashit($submission_dir).$stored_filename;
  if (!zippio_move_uploaded_file($file['tmp_name'], $destination)) {
    return [
      'valid' => false,
      'message' => 'Unable to store uploaded file.',
    ];
  }

  return [
    'valid' => true,
    'path' => $destination,
    'name' => $display_name,
  ];
}

/**
 * Ensure the daily orphan upload sweeper cron is scheduled.
 */
function zippio_schedule_orphan_upload_cleanup(): void {
  if (!wp_next_scheduled('zippio_cleanup_orphan_uploads')) {
    wp_schedule_event(time(), 'daily', 'zippio_cleanup_orphan_uploads');
  }
}

/**
 * Ensure the hourly submission job retry cron is scheduled.
 */
function zippio_schedule_submission_retry_cron(): void {
  if (!wp_next_scheduled('zippio_retry_submission_jobs')) {
    wp_schedule_event(time(), 'hourly', 'zippio_retry_submission_jobs');
  }
}

/**
 * Ensure the daily submission retention purge cron is scheduled.
 */
function zippio_schedule_submission_retention_purge_cron(): void {
  if (!wp_next_scheduled(Zippio_Submission_Queue::RETENTION_CRON_HOOK)) {
    wp_schedule_event(time(), 'daily', Zippio_Submission_Queue::RETENTION_CRON_HOOK);
  }
}

/**
 * Ensure the ServiceM8 OAuth token refresh cron is scheduled.
 */
function zippio_schedule_servicem8_token_refresh_cron(): void {
  if (class_exists('Zippio_ServiceM8_Token_Refresher')) {
    Zippio_ServiceM8_Token_Refresher::schedule_next_refresh();
  }
}

/**
 * Maximum age for orphan submission upload directories before sweeper removal.
 */
function zippio_orphan_upload_dir_ttl(): int {
  return (int) apply_filters('zippio_orphan_upload_dir_ttl', DAY_IN_SECONDS);
}

/**
 * Whether a path is a submission directory under the Zippio temp upload base.
 */
function zippio_is_submission_upload_dir(string $dir): bool {
  if ($dir === '') {
    return false;
  }

  $base_dir = zippio_get_upload_temp_dir();
  if ($base_dir === '') {
    return false;
  }

  $real_base = realpath($base_dir);
  if ($real_base === false) {
    return false;
  }

  $normalized_dir = wp_normalize_path(rtrim($dir, '/\\'));
  $normalized_base = wp_normalize_path(rtrim($real_base, '/\\'));

  if ($normalized_dir === $normalized_base) {
    return false;
  }

  if (!str_starts_with($normalized_dir, $normalized_base.'/')) {
    return false;
  }

  if (!is_dir($dir)) {
    return false;
  }

  $real_dir = realpath($dir);
  if ($real_dir === false) {
    return false;
  }

  $normalized_real_dir = wp_normalize_path(rtrim($real_dir, '/\\'));

  return $normalized_real_dir !== $normalized_base
    && str_starts_with($normalized_real_dir, $normalized_base.'/');
}

/**
 * Delete a file path inside a submission upload directory, logging failures instead of warning.
 */
function zippio_delete_submission_upload_path(string $path): bool {
  if (!is_file($path)) {
    return true;
  }

  if (@unlink($path)) {
    return true;
  }

  @chmod($path, 0666);

  if (@unlink($path)) {
    return true;
  }

  zippio_log_error('submission_upload_cleanup', 'Unable to delete file: '.$path);

  return false;
}

/**
 * Recursively delete the contents of a submission upload directory.
 */
function zippio_delete_submission_upload_dir_contents(string $dir): void {
  $items = scandir($dir);
  if (!is_array($items)) {
    return;
  }

  foreach ($items as $item) {
    if ($item === '.' || $item === '..') {
      continue;
    }

    $path = $dir.'/'.$item;
    if (is_dir($path)) {
      zippio_delete_submission_upload_dir_contents($path);
      if (is_dir($path) && !@rmdir($path)) {
        @chmod($path, 0777);
        if (!@rmdir($path)) {
          zippio_log_error('submission_upload_cleanup', 'Unable to remove directory: '.$path);
        }
      }

      continue;
    }

    zippio_delete_submission_upload_path($path);
  }
}

/**
 * Delete a per-submission upload directory and its contents.
 */
function zippio_delete_submission_upload_dir(string $dir): void {
  if (!zippio_is_submission_upload_dir($dir)) {
    return;
  }

  $real_dir = realpath($dir);
  if ($real_dir === false) {
    return;
  }

  zippio_delete_submission_upload_dir_contents($real_dir);

  if (!is_dir($real_dir)) {
    return;
  }

  if (@rmdir($real_dir)) {
    return;
  }

  @chmod($real_dir, 0777);
  if (!@rmdir($real_dir)) {
    zippio_log_error('submission_upload_cleanup', 'Unable to remove upload directory: '.$real_dir);
  }
}

/**
 * Delete submission upload directories older than the orphan TTL.
 */
function zippio_cleanup_orphan_upload_dirs(): void {
  $base_dir = zippio_get_upload_temp_dir();
  if ($base_dir === '' || !is_dir($base_dir)) {
    return;
  }

  $threshold = time() - zippio_orphan_upload_dir_ttl();
  $items = scandir($base_dir);
  if (!is_array($items)) {
    return;
  }

  foreach ($items as $item) {
    if ($item === '.' || $item === '..') {
      continue;
    }

    $subdir = trailingslashit($base_dir).$item;
    if (!zippio_is_submission_upload_dir($subdir)) {
      continue;
    }

    $mtime = filemtime($subdir);
    if ($mtime !== false && $mtime < $threshold) {
      zippio_delete_submission_upload_dir($subdir);
    }
  }
}

/**
 * Remove temporary files created during a failed upload batch.
 *
 * @param string[] $paths
 */
function zippio_cleanup_temp_files(array $paths): void {
  foreach ($paths as $path) {
    if (is_string($path) && $path !== '' && is_file($path)) {
      wp_delete_file($path);
    }
  }
}

/**
 * Remove uploaded files for a submission, preferring whole-directory cleanup.
 */
function zippio_cleanup_submission_uploads(array $data): void {
  if (
    !empty($data['submission_upload_dir'])
    && is_string($data['submission_upload_dir'])
  ) {
    zippio_delete_submission_upload_dir($data['submission_upload_dir']);

    return;
  }

  if (!empty($data['files']) && is_array($data['files'])) {
    $paths = [];
    foreach ($data['files'] as $file) {
      if (is_array($file) && isset($file['path']) && is_string($file['path'])) {
        $paths[] = $file['path'];
      }
    }

    zippio_cleanup_temp_files($paths);
  }
}

/**
 * Collect, validate, and store file uploads for a form submission.
 *
 * @param array<int, array<string, mixed>> $form_fields
 * @return array{valid: bool, files?: array<int, array<string, string>>, submission_upload_dir?: string, message?: string}
 */
function zippio_collect_form_files(array $form_fields, string $submission_dir = ''): array {
  $files = [];
  $stored_paths = [];
  $submission_byte_total = 0;
  $max_submission_size = zippio_get_max_submission_upload_size();

  foreach ($form_fields as $field) {
    if (empty($field['type']) || $field['type'] !== 'file' || empty($field['variable'])) {
      continue;
    }

    $variable = $field['variable'];
    if (empty($_FILES[$variable]) || empty($_FILES[$variable]['tmp_name'])) {
      continue;
    }

    $max_files = isset($field['max_files']) ? (int) $field['max_files'] : Zippio_Field_Types_Schema::DEFAULT_MAX_FILES;
    if ($max_files < 1) {
      $max_files = 1;
    }

    $entries = zippio_normalize_file_entries($_FILES[$variable]);
    $uploaded_count = 0;

    foreach ($entries as $entry) {
      if (empty($entry['tmp_name'])) {
        continue;
      }

      $validation = zippio_validate_upload_file($entry);
      if (!$validation['valid']) {
        if ($submission_dir !== '') {
          zippio_delete_submission_upload_dir($submission_dir);
        } else {
          zippio_cleanup_temp_files($stored_paths);
        }

        return $validation;
      }

      $file_size = isset($entry['size']) ? (int) $entry['size'] : 0;
      if ($file_size > 0) {
        $submission_byte_total += $file_size;
        if ($submission_byte_total > $max_submission_size) {
          if ($submission_dir !== '') {
            zippio_delete_submission_upload_dir($submission_dir);
          } else {
            zippio_cleanup_temp_files($stored_paths);
          }

          return [
            'valid' => false,
            'message' => sprintf(
              'Total upload size exceeds the maximum of %s per submission.',
              size_format($max_submission_size)
            ),
          ];
        }
      }

      $uploaded_count++;
      if ($uploaded_count > $max_files) {
        if ($submission_dir !== '') {
          zippio_delete_submission_upload_dir($submission_dir);
        } else {
          zippio_cleanup_temp_files($stored_paths);
        }
        $field_label = !empty($field['label']) ? $field['label'] : $variable;

        return [
          'valid' => false,
          'message' => sprintf('Too many files uploaded for "%s".', sanitize_text_field($field_label)),
        ];
      }

      if ($submission_dir === '') {
        zippio_cleanup_temp_files($stored_paths);

        return [
          'valid' => false,
          'message' => 'Unable to store uploaded file.',
        ];
      }

      $stored = zippio_store_uploaded_file($entry, $submission_dir);
      if (!$stored['valid']) {
        zippio_delete_submission_upload_dir($submission_dir);

        return $stored;
      }

      $stored_paths[] = $stored['path'];
      $files[] = [
        'field' => $variable,
        'path' => $stored['path'],
        'name' => $stored['name'],
      ];
    }
  }

  $result = [
    'valid' => true,
    'files' => $files,
  ];

  if ($submission_dir !== '') {
    $result['submission_upload_dir'] = $submission_dir;
  }

  return $result;
}

/**
 * Timezone for enquiry date/time in emails and ServiceM8 when the site has no offset configured.
 */
function zippio_submission_timezone(): DateTimeZone {
  $site = wp_timezone();
  if ($site->getName() !== 'UTC' || (float) get_option('gmt_offset', 0) !== 0.0) {
    return $site;
  }

  return new DateTimeZone('Australia/Melbourne');
}

/**
 * Parse a submission date string into a Unix timestamp.
 *
 * @return int|null Null when the date is non-empty but unparseable.
 */
function zippio_parse_submission_date_timestamp(string $date): ?int {
  $date = trim($date);
  if ($date === '') {
    return null;
  }

  if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $date, $matches)) {
    $normalized = $matches[3].'-'.$matches[2].'-'.$matches[1];
    $timestamp = zippio_submission_datetime_timestamp($normalized);
  } else {
    $parsed = date_create($date, zippio_submission_timezone());
    $timestamp = $parsed instanceof DateTimeInterface ? $parsed->getTimestamp() : false;
  }

  if ($timestamp === false || $timestamp === null) {
    zippio_log_error('servicem8_api', 'Unparseable job date field');

    return null;
  }

  return $timestamp;
}

/**
 * Format a submission time for ServiceM8 (H:i:s in site timezone).
 *
 * @return string|null Null when the time is non-empty but unparseable.
 */
function zippio_format_submission_time(string $time, string $date): ?string {
  $time = trim($time);
  if ($time === '') {
    return null;
  }

  $timestamp = zippio_submission_datetime_timestamp($date, $time);
  if ($timestamp === null) {
    zippio_log_error('servicem8_api', 'Unparseable job time field');

    return null;
  }

  return wp_date('H:i:s', $timestamp, zippio_submission_timezone());
}

/**
 * Build a Unix timestamp from date/time parts in the site timezone.
 */
function zippio_submission_datetime_timestamp(string $date, ?string $time = null): ?int {
  $zone = zippio_submission_timezone();
  $time = $time !== null && $time !== '' ? trim($time) : '00:00:00';

  $attempts = [];
  if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $time)) {
    $attempts[] = ['Y-m-d H:i:s', $time];
  } else {
    $normalized = zippio_normalize_time_option_value($time);
    if ($normalized !== null) {
      $attempts[] = ['Y-m-d H:i', $normalized];
    }
    $attempts[] = ['Y-m-d H:i:s', $time];
    $attempts[] = ['Y-m-d H:i', $time];
  }

  foreach ($attempts as [$format, $time_part]) {
    $datetime = DateTime::createFromFormat('!'.$format, $date.' '.$time_part, $zone);
    if (!$datetime instanceof DateTime) {
      continue;
    }

    $errors = DateTime::getLastErrors();
    if (!empty($errors['warning_count']) || !empty($errors['error_count'])) {
      continue;
    }

    return $datetime->getTimestamp();
  }

  return null;
}

/**
 * Parse submission date/time for ServiceM8 payloads.
 *
 * @return array{date: string, time: ?string, timestamp: int}|null Null when a non-empty date is unparseable.
 */
function zippio_parse_submission_datetime(string $date, ?string $time = null): ?array {
  $date = trim($date);
  $time = $time !== null ? trim($time) : null;

  $zone = zippio_submission_timezone();
  if ($date === '') {
    $formatted_date = wp_date('Y-m-d', null, $zone);
  } else {
    $timestamp = zippio_parse_submission_date_timestamp($date);
    if ($timestamp === null) {
      return null;
    }
    $formatted_date = wp_date('Y-m-d', $timestamp, $zone);
  }

  $formatted_time = null;
  if ($time !== null && $time !== '') {
    $formatted_time = zippio_format_submission_time($time, $formatted_date);
  }

  $start_timestamp = zippio_submission_datetime_timestamp($formatted_date, $formatted_time);
  if ($start_timestamp === null) {
    return null;
  }

  return [
    'date' => $formatted_date,
    'time' => $formatted_time,
    'timestamp' => $start_timestamp,
  ];
}

/**
 * Mask a plaintext secret for display (same length, all asterisks).
 */
function zippio_mask_secret_display(string $plaintext): string {
  if ($plaintext === '') {
    return '';
  }

  return str_repeat('*', strlen($plaintext));
}

/**
 * Render a secret settings input with show/hide toggle.
 *
 * @param array{disabled?: bool, class?: string} $attrs
 */
function zippio_render_secret_field(string $name, string $encrypted_value, array $attrs = []): void {
  $plaintext = $encrypted_value !== '' ? Zippio_Secrets::decrypt($encrypted_value) : '';
  $masked = zippio_mask_secret_display($plaintext);
  $has_secret = $plaintext !== '';

  $disabled = !empty($attrs['disabled']);
  $input_class = 'regular-text js-secret-field-input';
  if (!empty($attrs['class'])) {
    $input_class .= ' '.$attrs['class'];
  }

  $disabled_attr = $disabled ? ' disabled' : '';
  $toggle_hidden_class = $has_secret ? '' : ' zippio-hidden';

  echo '<div class="zippio-secret-field">';
  printf(
    '<input type="text" name="%s" value="%s" class="%s" autocomplete="new-password" data-secret-value="%s" data-masked-value="%s" data-masked="true" data-modified="false"%s />',
    esc_attr($name),
    esc_attr($masked),
    esc_attr($input_class),
    esc_attr($plaintext),
    esc_attr($masked),
    $disabled_attr,
  );
  printf(
    '<button type="button" class="zippio-secret-field__toggle js-secret-field-toggle%s" aria-label="%s" aria-pressed="false"%s>',
    esc_attr($toggle_hidden_class),
    esc_attr__('Show value', 'zippio'),
    $disabled_attr,
  );
  echo '<span class="dashicons dashicons-visibility"></span>';
  echo '</button>';
  echo '</div>';
}

/**
 * Decrypted secret values that must never appear in logs.
 *
 * @return string[]
 */
function zippio_get_log_redaction_secrets(): array {
  $secrets = [];

  $email_settings = get_option('zippio_email_settings', []);
  if (!empty($email_settings['smtp_password']) && is_string($email_settings['smtp_password'])) {
    $secrets[] = Zippio_Secrets::decrypt($email_settings['smtp_password']);
  }

  $google_recaptcha_settings = get_option('zippio_google_recaptcha_settings', []);
  if (!empty($google_recaptcha_settings['secret_key']) && is_string($google_recaptcha_settings['secret_key'])) {
    $secrets[] = Zippio_Secrets::decrypt($google_recaptcha_settings['secret_key']);
  }

  return array_values(array_filter($secrets, static fn (string $secret): bool => $secret !== ''));
}

/**
 * Redact known secrets before writing details to logs.
 */
function zippio_redact_log_secrets(string $message): string {
  foreach (zippio_get_log_redaction_secrets() as $secret) {
    $message = str_replace($secret, '[REDACTED]', $message);
  }

  return $message;
}

/**
 * Generate a correlation ID for API request tracing in logs.
 */
function zippio_generate_correlation_id(): string {
  return wp_generate_uuid4();
}

/**
 * Normalize error detail for logging.
 */
function zippio_format_log_detail($detail): string {
  if ($detail instanceof Throwable) {
    return zippio_redact_log_secrets($detail->getMessage());
  }

  if (is_wp_error($detail)) {
    return zippio_redact_log_secrets($detail->get_error_message());
  }

  if (is_scalar($detail) || $detail === null) {
    return zippio_redact_log_secrets((string) $detail);
  }

  $encoded = wp_json_encode($detail);
  if (!is_string($encoded)) {
    return zippio_redact_log_secrets('Unable to encode error detail');
  }

  return zippio_redact_log_secrets($encoded);
}

/**
 * Log an error with full detail only when WP_DEBUG is enabled.
 */
function zippio_log_error(
  string $context,
  $detail,
  ?int $http_status = null,
  ?string $correlation_id = null
): void {
  if (!empty($GLOBALS['zippio_test_suppress_log_errors'])) {
    return;
  }

  $correlation_id ??= zippio_generate_correlation_id();
  $prefix = 'Zippio ['.$context.']';
  $line = $http_status !== null
    ? $prefix.': HTTP '.$http_status.' (ID: '.$correlation_id.')'
    : $prefix.': ID: '.$correlation_id;

  if (defined('WP_DEBUG') && WP_DEBUG) {
    $line .= ' '.zippio_format_log_detail($detail);
  }

  if (!empty($GLOBALS['zippio_test_capture_log_errors'])) {
    $GLOBALS['zippio_test_captured_logs'][] = [
      'context' => $context,
      'detail' => is_string($detail) ? $detail : zippio_format_log_detail($detail),
      'line' => $line,
    ];

    return;
  }

  error_log($line);
}

/**
 * Generic user-facing error message for a known context.
 */
function zippio_user_error_message(string $context): string {
  $messages = [
    'servicem8_not_connected' => 'ServiceM8 is not connected. Connect in Settings to resume CRM sync.',
    'servicem8_auth_revoked' => 'ServiceM8 connection lost. Reconnect in Settings to resume CRM sync.',
    'servicem8_payment_required' => 'Your ServiceM8 account is not in good standing (for example, an expired trial or unpaid invoice). Choose or renew a ServiceM8 plan, then try again.',
    'servicem8_load_staffs' => 'Unable to load staff. Please try again.',
    'servicem8_load_categories' => 'Unable to load categories. Please try again.',
    'servicem8_api' => 'ServiceM8 sync failed. Please try again.',
    'servicem8_api_request' => 'ServiceM8 request failed. Please try again.',
    'servicem8_api_response' => 'ServiceM8 returned an unexpected response.',
    'servicem8_attachment' => 'ServiceM8 attachment upload failed.',
    'customer_email_missing' => 'Customer email address is missing.',
  ];

  return $messages[$context] ?? 'An error occurred. Please try again.';
}

/**
 * Rewrite a URL for server-side loopback when the public site URL is not reachable locally.
 *
 * Common behind reverse proxies (e.g. Traefik on :8000 while PHP listens on :80) where
 * admin_url() points at the public host:port but the container can only reach 127.0.0.1:80.
 *
 * @return array{url: string, headers: array<string, string>}
 */
function zippio_submission_loopback_request(string $url): array {
  $headers = [];
  $parsed = wp_parse_url($url);
  if (!is_array($parsed)) {
    return [
      'url' => $url,
      'headers' => $headers,
    ];
  }

  $site = wp_parse_url(site_url());
  if (!is_array($site)) {
    return [
      'url' => $url,
      'headers' => $headers,
    ];
  }

  $request_host = isset($parsed['host']) ? strtolower((string) $parsed['host']) : '';
  $public_host = isset($site['host']) ? strtolower((string) $site['host']) : '';
  $request_scheme = isset($parsed['scheme']) ? strtolower((string) $parsed['scheme']) : 'http';
  $request_port = isset($parsed['port'])
    ? (int) $parsed['port']
    : ($request_scheme === 'https' ? 443 : 80);
  $public_port = isset($site['port'])
    ? (int) $site['port']
    : ((isset($site['scheme']) && strtolower((string) $site['scheme']) === 'https') ? 443 : 80);
  $internal_port = isset($_SERVER['SERVER_PORT']) ? (int) $_SERVER['SERVER_PORT'] : 80;

  $targets_site = $public_host !== ''
    && $request_host !== ''
    && ($request_host === $public_host
      || ($request_host === 'localhost' && $public_host === 'localhost')
      || ($request_host === '127.0.0.1' && in_array($public_host, ['127.0.0.1', 'localhost'], true)));

  if (!$targets_site || $request_port === $internal_port) {
    return [
      'url' => $url,
      'headers' => $headers,
    ];
  }

  $path = isset($parsed['path']) ? (string) $parsed['path'] : '/';
  $query = isset($parsed['query']) ? '?'.(string) $parsed['query'] : '';
  $loopback_url = 'http://127.0.0.1';
  if ($internal_port !== 80) {
    $loopback_url .= ':'.$internal_port;
  }
  $loopback_url .= $path.$query;

  $host_header = $public_host !== '' ? $public_host : $request_host;
  if ($public_port !== 80 && $public_port !== 443) {
    $host_header .= ':'.$public_port;
  }
  if ($host_header !== '') {
    $headers['Host'] = $host_header;
  }

  return [
    'url' => (string) apply_filters('zippio_submission_loopback_url', $loopback_url, $url, $headers),
    'headers' => $headers,
  ];
}

/**
 * Whether the AJAX success response was followed by detaching the visitor connection.
 */
function zippio_ajax_client_connection_was_released(): bool {
  if (!empty($GLOBALS['zippio_test_ajax_client_released'])) {
    return true;
  }

  return !empty($GLOBALS['zippio_ajax_client_connection_released']);
}

/**
 * Close the visitor HTTP connection while PHP keeps running (post-success job work).
 */
function zippio_release_ajax_client_connection(): bool {
  if (function_exists('fastcgi_finish_request')) {
    return fastcgi_finish_request();
  }

  if (function_exists('litespeed_finish_request')) {
    litespeed_finish_request();

    return true;
  }

  return false;
}

/**
 * Emit a JSON success response and flush it to the client when possible.
 *
 * @param mixed $data
 */
function zippio_emit_ajax_success_response(mixed $data = null, ?int $status_code = null): void {
  $payload = [
    'success' => true,
  ];
  if ($data !== null) {
    $payload['data'] = $data;
  }

  $GLOBALS['zippio_test_last_json_response'] = [
    'success' => true,
    'data' => $data,
    'status_code' => $status_code,
  ];
  $GLOBALS['zippio_ajax_client_connection_released'] = false;

  if (!empty($GLOBALS['zippio_test_skip_ajax_emit'])) {
    return;
  }

  $body = wp_json_encode($payload);
  if ($body === false) {
    wp_send_json_error(['message' => 'Internal error.'], 500);
  }

  if (!headers_sent()) {
    if ($status_code !== null) {
      status_header($status_code);
    }
    header('Content-Type: application/json; charset='.get_option('blog_charset'));
    header('Content-Length: '.strlen($body));
    header('Connection: close');
    header('X-Accel-Buffering: no');
  }

  echo $body;

  if (function_exists('session_write_close')) {
    @session_write_close();
  }

  while (ob_get_level() > 0) {
    @ob_end_flush();
  }

  @flush();
  @ignore_user_abort(true);
  $GLOBALS['zippio_ajax_client_connection_released'] = zippio_release_ajax_client_connection();
}

/**
 * Schedule WP-Cron runs without spawn_cron() so buffered hosts return JSON promptly.
 *
 * @param list<string> $job_ids
 */
function zippio_schedule_submission_jobs_for_async_processing(array $job_ids): void {
  foreach ($job_ids as $job_id) {
    if (!is_string($job_id) || $job_id === '') {
      continue;
    }

    if (wp_next_scheduled(Zippio_Submission_Queue::CRON_HOOK, [$job_id]) === false) {
      wp_schedule_single_event(time(), Zippio_Submission_Queue::CRON_HOOK, [$job_id]);
    }

    zippio_submission_schedule_shutdown_async_fallback($job_id);
  }
}

/**
 * Process queued submission jobs by ID.
 *
 * @param list<string> $job_ids
 */
function zippio_process_submission_jobs(array $job_ids): void {
  $repository = zippio_submission_job_repository();

  foreach ($job_ids as $job_id) {
    if (!is_string($job_id) || $job_id === '') {
      continue;
    }

    $row = $repository->find_by_job_id($job_id);
    if ($row === null) {
      continue;
    }

    Zippio_Submission_Queue::process_job_row($row);
  }
}

/**
 * End the current AJAX request after the response body has been emitted.
 */
function zippio_finish_ajax_request(): void {
  if (!empty($GLOBALS['zippio_test_finish_ajax_request'])) {
    throw new RuntimeException('zippio_finish_ajax_request called in unit test');
  }

  exit;
}

/**
 * Flush any buffered HTTP response so the visitor receives JSON before background work.
 */
function zippio_flush_http_response(): void {
  if (!defined('DOING_AJAX') || !DOING_AJAX) {
    return;
  }

  if (function_exists('session_write_close')) {
    @session_write_close();
  }

  while (ob_get_level() > 0) {
    @ob_end_flush();
  }

  @flush();
}

/**
 * Kick background processing for a submission job via WP-Cron (non-blocking HTTP).
 *
 * When DISABLE_WP_CRON is true, processes synchronously as a last resort.
 */
function zippio_kick_submission_job_processing(string $job_id): void {
  if ($job_id === '') {
    return;
  }

  if (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON) {
    $repository = zippio_submission_job_repository();
    $row = $repository->find_by_job_id($job_id);
    if ($row === null) {
      return;
    }

    $status = isset($row['status']) ? (string) $row['status'] : '';
    if (
      $status === Zippio_Submission_Job_Repository::STATUS_SENT
      || $status === Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER
    ) {
      return;
    }

    Zippio_Submission_Queue::process_job_row($row);

    return;
  }

  if (wp_next_scheduled(Zippio_Submission_Queue::CRON_HOOK, [$job_id]) === false) {
    wp_schedule_single_event(time(), Zippio_Submission_Queue::CRON_HOOK, [$job_id]);
  }

  if (function_exists('spawn_cron')) {
    spawn_cron();
  }
}

/**
 * After the AJAX response is flushed, ensure pending jobs are kicked via WP-Cron.
 *
 * Non-blocking admin-ajax loopback is unreliable on some hosts; spawn_cron() fires a
 * separate HTTP request to wp-cron.php without blocking the visitor on email delivery.
 */
function zippio_submission_schedule_shutdown_async_fallback(string $job_id): void {
  static $scheduled = [];

  if ($job_id === '' || isset($scheduled[$job_id])) {
    return;
  }

  $scheduled[$job_id] = true;

  add_action('shutdown', static function () use ($job_id): void {
    zippio_flush_http_response();

    $repository = zippio_submission_job_repository();
    $row = $repository->find_by_job_id($job_id);
    if ($row === null) {
      return;
    }

    $status = isset($row['status']) ? (string) $row['status'] : '';
    if (
      $status === Zippio_Submission_Job_Repository::STATUS_SENT
      || $status === Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER
    ) {
      return;
    }

    zippio_kick_submission_job_processing($job_id);
  }, 1);
}

/**
 * @deprecated Use zippio_submission_schedule_shutdown_async_fallback().
 */
function zippio_submission_schedule_shutdown_process(string $job_id): void {
  zippio_submission_schedule_shutdown_async_fallback($job_id);
}

/**
 * Generate a deterministic async-processing token for a submission job.
 */
function zippio_submission_async_token(string $job_id, int $created_at): string {
  return wp_hash($job_id.'|'.$created_at, 'zippio_async');
}

/**
 * Verify an async-processing token for a submission job.
 */
function zippio_submission_verify_async_token(string $job_id, int $created_at, string $token): bool {
  return hash_equals(zippio_submission_async_token($job_id, $created_at), $token);
}

/**
 * Log error detail safely and return a generic AJAX error response.
 *
 * @param string|array<string, mixed> $response
 */
function zippio_send_ajax_error(string $context, $detail, ?int $http_status = null, $response = null): void {
  zippio_log_error($context, $detail, $http_status);

  if ($response === null) {
    $response = zippio_user_error_message($context);
  }

  wp_send_json_error($response, $http_status ?? 500);
}

/**
 * Resolve which date field variable a time field pairs with for booking rules.
 *
 * @param array<int, array<string, mixed>> $fields
 * @param array<string, mixed> $time_field
 */
function zippio_read_minimum_notice_hours(mixed $value): int {
  if ($value === null || $value === false) {
    return 0;
  }

  if (is_string($value) && trim($value) === '') {
    return 0;
  }

  if (is_int($value)) {
    return max(0, $value);
  }

  if (is_float($value)) {
    if ($value < 0 || (float) (int) $value !== $value) {
      return 0;
    }

    return (int) $value;
  }

  if (is_string($value)) {
    if (!preg_match('/^-?\d+$/', trim($value))) {
      return 0;
    }

    $hours = (int) trim($value);

    return max(0, $hours);
  }

  return 0;
}

function zippio_resolve_time_display_format(mixed $raw): string {
  return is_string($raw) && $raw === '24' ? '24' : '12';
}

/**
 * Parse admin or legacy time option text into canonical HH:MM (24-hour).
 */
function zippio_normalize_time_option_value(string $raw): ?string {
  $trimmed = trim($raw);
  if ($trimmed === '') {
    return null;
  }

  if (preg_match('/^(\d{1,2}):(\d{2})\s*([AaPp][Mm])$/i', $trimmed, $matches)) {
    return zippio_hour_minute_to_hm24((int) $matches[1], (int) $matches[2], strtoupper($matches[3]) === 'PM');
  }

  if (preg_match('/^(\d{1,2}):(\d{2})$/', $trimmed, $matches)) {
    $hour = (int) $matches[1];
    $minute = (int) $matches[2];
    if ($hour < 0 || $hour > 23 || $minute < 0 || $minute > 59) {
      return null;
    }

    return sprintf('%02d:%02d', $hour, $minute);
  }

  return null;
}

/**
 * Format canonical HH:MM for public display.
 */
function zippio_format_time_option_label(string $hm24, string $time_format = '12'): string {
  if (!preg_match('/^(\d{2}):(\d{2})$/', $hm24, $matches)) {
    return $hm24;
  }

  $hour24 = (int) $matches[1];
  $minute = (int) $matches[2];
  if ($hour24 < 0 || $hour24 > 23 || $minute < 0 || $minute > 59) {
    return $hm24;
  }

  if (zippio_resolve_time_display_format($time_format) === '24') {
    return sprintf('%02d:%02d', $hour24, $minute);
  }

  $period = $hour24 >= 12 ? 'PM' : 'AM';
  $hour12 = $hour24 % 12;
  if ($hour12 === 0) {
    $hour12 = 12;
  }

  return sprintf('%d:%02d %s', $hour12, $minute, $period);
}

/**
 * @return string|null Canonical HH:MM or null when invalid.
 */
function zippio_hour_minute_to_hm24(int $hour12, int $minute, bool $is_pm): ?string {
  if ($hour12 < 1 || $hour12 > 12 || $minute < 0 || $minute > 59) {
    return null;
  }

  $hour24 = $hour12 % 12;
  if ($is_pm) {
    $hour24 += 12;
  }

  return sprintf('%02d:%02d', $hour24, $minute);
}

function zippio_time_field_paired_date_variable(array $fields, array $time_field): ?string {
  $date_variables = [];

  foreach ($fields as $field) {
    if (!is_array($field) || ($field['type'] ?? '') !== 'date') {
      continue;
    }

    if (!isset($field['variable']) || !is_string($field['variable']) || $field['variable'] === '') {
      continue;
    }

    $date_variables[] = $field['variable'];
  }

  if ($date_variables === []) {
    return null;
  }

  if (isset($time_field['date_variable']) && is_string($time_field['date_variable'])) {
    $candidate = sanitize_key($time_field['date_variable']);
    if ($candidate !== '' && in_array($candidate, $date_variables, true)) {
      return $candidate;
    }
  }

  return $date_variables[0];
}

function zippio_slot_hold_repository(): Zippio_Slot_Hold_Repository {
  static $repository = null;

  if ($repository === null) {
    $repository = new Zippio_Slot_Hold_Repository();
  }

  return $repository;
}

function zippio_slot_diary(): Zippio_Slot_Diary {
  if (isset($GLOBALS['zippio_test_slot_diary_override'])
    && $GLOBALS['zippio_test_slot_diary_override'] instanceof Zippio_Slot_Diary
  ) {
    return $GLOBALS['zippio_test_slot_diary_override'];
  }

  static $diary = null;

  if ($diary === null) {
    $client = apply_filters(
      'zippio_slot_diary_api_client',
      Zippio_CRM_Factory::create_servicem8_client(),
    );
    $diary = new Zippio_Slot_Diary($client);
  }

  return $diary;
}

function zippio_test_set_slot_diary(?Zippio_Slot_Diary $diary): void {
  if ($diary === null) {
    unset($GLOBALS['zippio_test_slot_diary_override']);

    return;
  }

  $GLOBALS['zippio_test_slot_diary_override'] = $diary;
}

/**
 * @param array<string, mixed> $form
 */
function zippio_servicem8_diary_check_applies(array $form): bool {
  if (!Zippio_License::can_use_servicem8()) {
    return false;
  }

  $servicem8 = is_array($form['servicem8'] ?? null) ? $form['servicem8'] : [];
  if (empty($servicem8['enabled'])) {
    return false;
  }

  $staff_uuid = trim((string) ($servicem8['staff_uuid'] ?? ''));

  return $staff_uuid !== '';
}

/**
 * @param array<int, array<string, mixed>> $fields
 */
function zippio_servicem8_single_field_variable(
  string $template,
  array $fields,
  string $field_type,
): ?string {
  $trimmed = trim($template);
  if (!preg_match('/^\[([^\]]+)\]$/', $trimmed, $matches)) {
    return null;
  }

  $variable = $matches[1];
  foreach ($fields as $field) {
    if (!is_array($field)) {
      continue;
    }

    if (($field['type'] ?? '') !== $field_type) {
      continue;
    }

    if (($field['variable'] ?? '') === $variable) {
      return $variable;
    }
  }

  return null;
}

/**
 * @param array<string, mixed> $servicem8
 * @param array<int, array<string, mixed>> $fields
 *
 * @return array{date: string, time: string}|null
 */
function zippio_servicem8_diary_list_field_variables(array $servicem8, array $fields): ?array {
  if (!zippio_servicem8_diary_check_applies(['servicem8' => $servicem8])) {
    return null;
  }

  $date = zippio_servicem8_single_field_variable(
    (string) ($servicem8['job_date'] ?? ''),
    $fields,
    'date',
  );
  $time = zippio_servicem8_single_field_variable(
    (string) ($servicem8['job_time'] ?? ''),
    $fields,
    'time',
  );

  if ($date === null || $time === null) {
    return null;
  }

  return ['date' => $date, 'time' => $time];
}

/**
 * Whether a submission will receive a timed scheduled job activity in ServiceM8.
 *
 * Matches {@see Zippio_Slot_Claim::evaluate()} prerequisites (before diary/hold reads), not
 * {@see zippio_servicem8_diary_list_field_variables()} field-type rules. Used to omit timed
 * `job.date` so the staff diary shows one block per booking.
 *
 * @param array<string, mixed> $form
 * @param array<string, mixed> $data
 */
function zippio_servicem8_timed_booking_sync_applies(array $form, array $data): bool {
  if (!zippio_servicem8_diary_check_applies($form)) {
    return false;
  }

  $servicem8 = is_array($form['servicem8'] ?? null) ? $form['servicem8'] : [];
  if ($servicem8 === []) {
    $decoded = json_decode((string) ($form['servicem8'] ?? ''), true);
    $servicem8 = is_array($decoded) ? $decoded : [];
  }

  $date_template = (string) ($servicem8['job_date'] ?? '');
  $time_template = (string) ($servicem8['job_time'] ?? '');
  if ($date_template === '' || $time_template === '') {
    return false;
  }

  $date = Zippio_Template_Sanitizer::substitute($data, $date_template);
  $raw_time = trim(Zippio_Template_Sanitizer::substitute($data, $time_template));
  if ($raw_time === '') {
    return false;
  }

  $parsed = zippio_parse_submission_datetime($date, $raw_time);

  return $parsed !== null && $parsed['time'] !== null;
}

/**
 * @param array<int, array<string, mixed>> $fields
 */
function zippio_field_label_for_variable(array $fields, string $variable): string {
  foreach ($fields as $field) {
    if (!is_array($field)) {
      continue;
    }

    if (($field['variable'] ?? '') === $variable) {
      $label = (string) ($field['label'] ?? '');

      return $label !== '' ? $label : $variable;
    }
  }

  return $variable;
}

/**
 * @param array{date: string, time: string, timestamp: int} $parsed
 */
function zippio_slot_start_from_submission_parts(string $date, string $time_hm): ?string {
  $timestamp = zippio_parse_submission_date_timestamp($date);
  if ($timestamp === null) {
    return null;
  }

  $zone = zippio_submission_timezone();
  $formatted_date = wp_date('Y-m-d', $timestamp, $zone);
  $slot = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $formatted_date.' '.$time_hm, $zone);
  if (!$slot instanceof DateTimeImmutable) {
    return null;
  }

  return $slot->setTime(
    (int) $slot->format('H'),
    (int) $slot->format('i'),
    0,
  )->format('Y-m-d H:i:s');
}

function zippio_slot_start_from_parsed_datetime(array $parsed): ?string {
  $zone = zippio_submission_timezone();
  $time = (string) ($parsed['time'] ?? '');
  $formatted = DateTimeImmutable::createFromFormat(
    '!Y-m-d H:i:s',
    $parsed['date'].' '.$time,
    $zone,
  );

  if (!$formatted instanceof DateTimeImmutable) {
    $formatted = DateTimeImmutable::createFromFormat(
      '!Y-m-d H:i',
      $parsed['date'].' '.$time,
      $zone,
    );
  }

  if (!$formatted instanceof DateTimeImmutable) {
    return null;
  }

  return $formatted->setTime(
    (int) $formatted->format('H'),
    (int) $formatted->format('i'),
    0,
  )->format('Y-m-d H:i:s');
}

function zippio_slot_end_from_start(string $slot_start): ?string {
  $zone = zippio_submission_timezone();
  $start = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $slot_start, $zone);
  if (!$start instanceof DateTimeImmutable) {
    return null;
  }

  return $start->modify('+1 hour')->format('Y-m-d H:i:s');
}

/**
 * @return array{window_start: string, window_end: string}
 */
function zippio_slot_diary_window_bounds(): array {
  $zone = zippio_submission_timezone();
  $window_start = new DateTimeImmutable('today', $zone);
  $window_end = $window_start->modify('+366 days')->setTime(23, 59, 59);

  return [
    'window_start' => $window_start->format('Y-m-d H:i:s'),
    'window_end' => $window_end->format('Y-m-d H:i:s'),
  ];
}

function zippio_slot_interval_strings_overlap_half_open(
  string $slot_start,
  string $slot_end,
  string $interval_start,
  string $interval_end,
): bool {
  $zone = zippio_submission_timezone();

  $start_a = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $slot_start, $zone);
  $end_a = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $slot_end, $zone);
  $start_b = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $interval_start, $zone);
  $end_b = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $interval_end, $zone);

  if (
    !$start_a instanceof DateTimeImmutable
    || !$end_a instanceof DateTimeImmutable
    || !$start_b instanceof DateTimeImmutable
    || !$end_b instanceof DateTimeImmutable
  ) {
    return false;
  }

  return Zippio_Slot_Overlap::intervals_overlap_half_open($start_a, $end_a, $start_b, $end_b);
}

/**
 * @param list<array{start: string, end: string}> $intervals
 * @param list<array<string, mixed>> $holds
 *
 * @return list<array{start: string, end: string}>
 */
function zippio_merge_slot_holds_into_intervals(array $intervals, array $holds): array {
  foreach ($holds as $hold) {
    $slot_start = (string) ($hold['slot_start'] ?? '');
    $slot_end = zippio_slot_end_from_start($slot_start);
    if ($slot_end === null) {
      continue;
    }

    $intervals[] = [
      'start' => $slot_start,
      'end' => $slot_end,
    ];
  }

  return $intervals;
}
