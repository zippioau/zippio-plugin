<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Admin-ajax bridge from the Zia widget to the hosted proxy chat API.
 */
class Zippio_Zia_Chat {
  public const AJAX_ACTION = 'zippio_zia_chat';

  public const WAITLIST_AJAX_ACTION = 'zippio_zia_waitlist';

  public const INTRO_PLAYED_AJAX_ACTION = 'zippio_zia_after_setup_intro_played';

  public const INTRO_PLAYED_OPTION = 'zippio_zia_after_setup_intro_played';

  public const WAITLIST_OFFER_CLOSED_AJAX_ACTION = 'zippio_zia_waitlist_offer_closed';

  public const WAITLIST_OFFER_CLOSED_OPTION = 'zippio_zia_waitlist_offer_closed';

  public const NONCE_ACTION = 'zippio_zia_chat';

  /** Max conversation turns forwarded to the proxy (matches plugin widget client). */
  public const CHAT_HISTORY_MAX_TURNS = 12;

  private const PROXY_HTTP_PATH = '/plugin-chat';

  private const PROXY_AUTH_PATH = 'zia/plugin-chat';

  private const PROXY_WAITLIST_HTTP_PATH = '/plugin-waitlist';

  private const PROXY_WAITLIST_AUTH_PATH = 'zia/plugin-waitlist';

  private const PROXY_CONFIG_HTTP_PATH = '/plugin-config';

  private const PROXY_CONFIG_AUTH_PATH = 'zia/plugin-config';

  private const DEFAULT_SUPPORT_URL = 'mailto:support@zippio.com.au';

  /** @var list<string> */
  private const ALLOWED_HANDOFFS = [
    'waitlist',
    'website_quote',
    'install',
    'websites_seo',
    'contact',
    'support',
  ];

  private const SUPPORT_URL_TRANSIENT = 'zippio_zia_support_url';

  public function __construct() {
    add_action('wp_ajax_'.self::AJAX_ACTION, [$this, 'handle_chat']);
    add_action('wp_ajax_'.self::WAITLIST_AJAX_ACTION, [$this, 'handle_waitlist']);
    add_action('wp_ajax_'.self::INTRO_PLAYED_AJAX_ACTION, [$this, 'handle_mark_after_setup_intro_played']);
    add_action('wp_ajax_'.self::WAITLIST_OFFER_CLOSED_AJAX_ACTION, [$this, 'handle_mark_waitlist_offer_closed']);
  }

  public function handle_mark_after_setup_intro_played(): void {
    if (!Zippio_Admin_Access::user_can_manage()) {
      wp_send_json_error(['code' => 'forbidden'], 403);
    }

    $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if ($nonce === '' || !wp_verify_nonce($nonce, self::NONCE_ACTION)) {
      wp_send_json_error(['code' => 'forbidden'], 403);
    }

    if (!Zippio_License::can_use_zia()) {
      wp_send_json_error(['code' => 'license_required'], 403);
    }

    if (!self::is_after_setup_qualified()) {
      wp_send_json_error(['code' => 'not_qualified'], 400);
    }

    self::mark_after_setup_intro_played();
    wp_send_json_success(['played' => true]);
  }

  public function handle_mark_waitlist_offer_closed(): void {
    if (!Zippio_Admin_Access::user_can_manage()) {
      wp_send_json_error(['code' => 'forbidden'], 403);
    }

    $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if ($nonce === '' || !wp_verify_nonce($nonce, self::NONCE_ACTION)) {
      wp_send_json_error(['code' => 'forbidden'], 403);
    }

    if (!Zippio_License::can_use_zia()) {
      wp_send_json_error(['code' => 'license_required'], 403);
    }

    if (!self::is_after_setup_qualified()) {
      wp_send_json_error(['code' => 'not_qualified'], 400);
    }

    self::mark_waitlist_offer_closed();
    wp_send_json_success(['closed' => true]);
  }

  public function handle_chat(): void {
    if (!Zippio_Admin_Access::user_can_manage()) {
      wp_send_json_error(['code' => 'forbidden'], 403);
    }

    $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if ($nonce === '' || !wp_verify_nonce($nonce, self::NONCE_ACTION)) {
      wp_send_json_error(['code' => 'forbidden'], 403);
    }

    if (!Zippio_License::can_use_zia()) {
      wp_send_json_error(['code' => 'license_required'], 403);
    }

    $message = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
    $screenshots = self::parse_screenshots_from_request();
    if (is_wp_error($screenshots)) {
      wp_send_json_error(
        [
          'code' => $screenshots->get_error_code(),
          'message' => $screenshots->get_error_message(),
        ],
        400,
      );
    }

    if ($message === '' && $screenshots === []) {
      wp_send_json_error(['code' => 'message_required', 'message' => __('Message is required.', 'zippio')], 400);
    }

    $error_text = isset($_POST['error_text']) ? sanitize_textarea_field(wp_unslash($_POST['error_text'])) : '';

    $history = self::parse_history_from_request();

    $result = self::send($message, self::build_live_context($error_text), $history, $screenshots);
    if (is_wp_error($result)) {
      $status = (int) ($result->get_error_data('status') ?? 502);
      if ($status < 400 || $status > 599) {
        $status = 502;
      }

      wp_send_json_error(
        [
          'code' => $result->get_error_code(),
          'message' => $result->get_error_message(),
        ],
        $status,
      );
    }

    wp_send_json_success($result);
  }

  public function handle_waitlist(): void {
    if (!Zippio_Admin_Access::user_can_manage()) {
      wp_send_json_error(['code' => 'forbidden'], 403);
    }

    $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if ($nonce === '' || !wp_verify_nonce($nonce, self::NONCE_ACTION)) {
      wp_send_json_error(['code' => 'forbidden'], 403);
    }

    if (!Zippio_License::can_use_zia()) {
      wp_send_json_error(['code' => 'license_required'], 403);
    }

    $permission = isset($_POST['permission']) ? sanitize_text_field(wp_unslash($_POST['permission'])) : '';
    $payload = [
      'permission' => in_array($permission, ['1', 'true', 'yes', 'on'], true),
      'name' => isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '',
      'business' => isset($_POST['business']) ? sanitize_text_field(wp_unslash($_POST['business'])) : '',
      'email' => isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '',
      'phone' => isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '',
      'website' => isset($_POST['website']) ? esc_url_raw(wp_unslash($_POST['website'])) : '',
    ];

    $result = self::submit_waitlist($payload);
    if (is_wp_error($result)) {
      $status = (int) ($result->get_error_data('status') ?? 502);
      if ($status < 400 || $status > 599) {
        $status = 502;
      }

      wp_send_json_error(
        [
          'code' => $result->get_error_code(),
          'message' => $result->get_error_message(),
        ],
        $status,
      );
    }

    wp_send_json_success($result);
  }

  /**
   * @param  array{permission: bool, name: string, business: string, email: string, phone: string, website: string}  $payload
   * @return array{message: string}|WP_Error
   */
  public static function submit_waitlist(array $payload): array|WP_Error {
    $base_url = self::resolve_proxy_base_url();
    if ($base_url === '') {
      return new WP_Error(
        'zippio_zia_proxy_unconfigured',
        __('Zia is not available yet.', 'zippio'),
        ['status' => 503],
      );
    }

    $raw_body = wp_json_encode($payload);
    if (!is_string($raw_body)) {
      return new WP_Error(
        'zippio_zia_encode_failed',
        __('Zia is temporarily unavailable. Please try again later.', 'zippio'),
        ['status' => 502],
      );
    }

    $headers = self::build_proxy_request_headers('POST', self::PROXY_WAITLIST_AUTH_PATH, $raw_body);
    if (is_wp_error($headers)) {
      $status = 403;
      if ($headers->get_error_code() === 'zippio_zia_proxy_unconfigured') {
        $status = 503;
      }

      return new WP_Error($headers->get_error_code(), $headers->get_error_message(), ['status' => $status]);
    }

    $url = rtrim($base_url, '/').self::PROXY_WAITLIST_HTTP_PATH;
    $response = wp_remote_post($url, [
      'timeout' => 30,
      'headers' => $headers,
      'body' => $raw_body,
    ]);

    if (is_wp_error($response)) {
      zippio_log_error('zia_waitlist', $response->get_error_message());

      return new WP_Error(
        'zippio_zia_proxy_error',
        __('Something went wrong. Try again.', 'zippio'),
        ['status' => 502],
      );
    }

    $status_code = (int) wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    $decoded = json_decode($body, true);

    if (!is_array($decoded)) {
      return new WP_Error(
        'zippio_zia_invalid_response',
        __('Something went wrong. Try again.', 'zippio'),
        ['status' => 502],
      );
    }

    if ($status_code >= 200 && $status_code < 300) {
      $message = isset($decoded['message']) ? sanitize_text_field((string) $decoded['message']) : '';
      if ($message === '') {
        return new WP_Error(
          'zippio_zia_invalid_response',
          __('Something went wrong. Try again.', 'zippio'),
          ['status' => 502],
        );
      }

      return ['message' => $message];
    }

    $message_text = isset($decoded['message']) && is_string($decoded['message'])
      ? $decoded['message']
      : __('Something went wrong. Try again.', 'zippio');

    return new WP_Error(
      'zippio_zia_proxy_error',
      $message_text,
      ['status' => $status_code >= 400 && $status_code < 600 ? $status_code : 502],
    );
  }

  /**
   * @param  list<array{role: string, content: string}>  $history
   * @param  list<array{path: string, media_type: string, filename: string}>  $screenshot_files
   * @return array{reply: string, handoff: string|null, model_id?: string}|WP_Error
   */
  public static function send(string $message, array $context, array $history = [], array $screenshot_files = []): array|WP_Error {
    $base_url = self::resolve_proxy_base_url();
    if ($base_url === '') {
      return new WP_Error(
        'zippio_zia_proxy_unconfigured',
        __('Zia chat is not available yet.', 'zippio'),
        ['status' => 503],
      );
    }

    $url = rtrim($base_url, '/').self::PROXY_HTTP_PATH;

    if ($screenshot_files === []) {
      $payload = [
        'message' => $message,
        'plugin_version' => defined('ZIPPIO_VERSION') ? ZIPPIO_VERSION : '',
        'cap_mode' => self::resolve_cap_mode(),
        'context' => $context,
        'history' => $history,
      ];

      $raw_body = wp_json_encode($payload);
      if (!is_string($raw_body)) {
        return new WP_Error(
          'zippio_zia_encode_failed',
          __('Zia is temporarily unavailable. Please try again later.', 'zippio'),
          ['status' => 502],
        );
      }

      $headers = self::build_proxy_request_headers('POST', self::PROXY_AUTH_PATH, $raw_body);
      if (is_wp_error($headers)) {
        $status = 403;
        if ($headers->get_error_code() === 'zippio_zia_proxy_unconfigured') {
          $status = 503;
        }

        return new WP_Error($headers->get_error_code(), $headers->get_error_message(), ['status' => $status]);
      }

      $response = wp_remote_post($url, [
        'timeout' => 60,
        'headers' => $headers,
        'body' => $raw_body,
      ]);
    } else {
      $context_json = wp_json_encode($context);
      $history_json = wp_json_encode($history);
      if (!is_string($context_json) || !is_string($history_json)) {
        return new WP_Error(
          'zippio_zia_encode_failed',
          __('Zia is temporarily unavailable. Please try again later.', 'zippio'),
          ['status' => 502],
        );
      }

      $fields = [
        'message' => $message,
        'plugin_version' => defined('ZIPPIO_VERSION') ? ZIPPIO_VERSION : '',
        'cap_mode' => self::resolve_cap_mode(),
        'context' => $context_json,
        'history' => $history_json,
      ];

      $file_parts = self::multipart_file_parts_from_screenshot_uploads($screenshot_files);
      if (is_wp_error($file_parts)) {
        return $file_parts;
      }

      $multipart = self::build_multipart_form_body($fields, $file_parts);
      $headers = self::build_proxy_multipart_request_headers(self::PROXY_AUTH_PATH, $multipart['body'], $multipart['boundary']);
      if (is_wp_error($headers)) {
        $status = 403;
        if ($headers->get_error_code() === 'zippio_zia_proxy_unconfigured') {
          $status = 503;
        }

        return new WP_Error($headers->get_error_code(), $headers->get_error_message(), ['status' => $status]);
      }

      $response = wp_remote_post($url, [
        'timeout' => 60,
        'headers' => $headers,
        'body' => $multipart['body'],
      ]);
    }

    if (is_wp_error($response)) {
      zippio_log_error('zia_chat', $response->get_error_message());

      return new WP_Error(
        'zippio_zia_proxy_error',
        __('Zia is temporarily unavailable. Please try again later.', 'zippio'),
        ['status' => 502],
      );
    }

    $status_code = (int) wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    $decoded = json_decode($body, true);

    if (!is_array($decoded)) {
      return new WP_Error(
        'zippio_zia_invalid_response',
        __('Zia is temporarily unavailable. Please try again later.', 'zippio'),
        ['status' => 502],
      );
    }

    if ($status_code >= 200 && $status_code < 300) {
      $reply = isset($decoded['reply']) ? sanitize_textarea_field((string) $decoded['reply']) : '';
      if ($reply === '') {
        return new WP_Error(
          'zippio_zia_invalid_response',
          __('Zia is temporarily unavailable. Please try again later.', 'zippio'),
          ['status' => 502],
        );
      }

      $result = [
        'reply' => $reply,
        'handoff' => self::normalize_proxy_handoff($decoded['handoff'] ?? null),
      ];
      if (isset($decoded['model_id']) && is_string($decoded['model_id'])) {
        $result['model_id'] = sanitize_text_field($decoded['model_id']);
      }

      return $result;
    }

    $message_text = isset($decoded['message']) && is_string($decoded['message'])
      ? $decoded['message']
      : __('Zia is temporarily unavailable. Please try again later.', 'zippio');

    return new WP_Error(
      'zippio_zia_proxy_error',
      $message_text,
      ['status' => $status_code >= 400 && $status_code < 600 ? $status_code : 502],
    );
  }

  /**
   * @return array<string, mixed>
   */
  public static function build_live_context(string $error_text = ''): array {
    return [
      'wizard_step' => Zippio_Setup_Wizard::get_current_step(),
      'wizard_status' => Zippio_Setup_Wizard::get_status(),
      'wordpress_version' => function_exists('get_bloginfo') ? (string) get_bloginfo('version') : '',
      'php_version' => PHP_VERSION,
      'error_text' => $error_text,
    ];
  }

  public static function resolve_cap_mode(): string {
    return self::is_after_setup_qualified() ? 'post_setup' : 'setup';
  }

  public static function resolve_shell_mode(): string {
    return self::is_after_setup_qualified() ? 'after_setup' : 'setup';
  }

  public static function is_after_setup_qualified(): bool {
    if (!class_exists('Zippio_Setup_Wizard', false)) {
      return false;
    }

    if (Zippio_Setup_Wizard::get_status() !== Zippio_Setup_Wizard_Constants::STATUS_COMPLETED) {
      return false;
    }

    return zippio_submission_job_repository()->has_sent_job_of_type(
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
    );
  }

  /**
   * @return array{congratulations: string, waitlist_mention: string}
   */
  public static function after_setup_intro_copy(): array {
    return [
      'congratulations' => __(
        'You did it — your Zippio setup is complete and your test enquiry reached ServiceM8.',
        'zippio',
      ),
      'waitlist_mention' => __(
        'Coming soon, I can answer your phone too, so missed calls become ServiceM8 jobs as well. Want to be first to know?',
        'zippio',
      ),
    ];
  }

  public static function after_setup_intro_was_played(): bool {
    return get_option(self::INTRO_PLAYED_OPTION, '') === '1';
  }

  public static function mark_after_setup_intro_played(): void {
    update_option(self::INTRO_PLAYED_OPTION, '1', false);
  }

  public static function waitlist_offer_was_closed(): bool {
    return get_option(self::WAITLIST_OFFER_CLOSED_OPTION, '') === '1';
  }

  public static function mark_waitlist_offer_closed(): void {
    update_option(self::WAITLIST_OFFER_CLOSED_OPTION, '1', false);
  }

  public static function website_first_open_instruction(): string {
    return __(
      'To see if Zippio will work on your site, what WordPress version are you running? In your WordPress dashboard, open Dashboard — the version is shown in the At a Glance box.',
      'zippio',
    );
  }

  public static function after_setup_first_open_instruction(): string {
    return __(
      'Need a hand with Zippio or ServiceM8? Tell me what you’re working on.',
      'zippio',
    );
  }

  public static function resolve_first_open_instruction(): string {
    $shell_mode = self::resolve_shell_mode();
    if ($shell_mode === 'setup') {
      return self::setup_first_open_instruction();
    }

    if ($shell_mode === 'after_setup') {
      return self::after_setup_first_open_instruction();
    }

    return '';
  }

  public static function setup_first_open_instruction(): string {
    if (!class_exists('Zippio_Setup_Wizard', false)) {
      return '';
    }

    $step = Zippio_Setup_Wizard::resolve_display_step();
    $steps = Zippio_Setup_Wizard_Constants::get_steps();
    $label = $steps[$step]['label'] ?? '';
    if ($label === '') {
      return '';
    }

    return sprintf(
      /* translators: %s: current setup wizard step title */
      __('You’re on the %s step. Tell me what you’re seeing or if anything’s unclear.', 'zippio'),
      $label,
    );
  }

  public static function normalize_proxy_handoff(mixed $value): ?string {
    if (!is_string($value)) {
      return null;
    }

    return in_array($value, self::ALLOWED_HANDOFFS, true) ? $value : null;
  }

  public static function email_from_support_mailto(string $mailto_url): string {
    if (str_starts_with($mailto_url, 'mailto:')) {
      $address = explode('?', substr($mailto_url, strlen('mailto:')), 2)[0];
      $sanitized = sanitize_email($address);
      if ($sanitized !== '') {
        return $sanitized;
      }
    }

    return 'support@zippio.com.au';
  }

  public static function support_label_for_mailto(string $mailto_url): string {
    return __('Email support', 'zippio');
  }

  public static function resolve_support_url(): string {
    $fetched = self::fetch_support_url_from_proxy();
    if ($fetched !== null) {
      return $fetched;
    }

    return self::DEFAULT_SUPPORT_URL;
  }

  private static function fetch_support_url_from_proxy(): ?string {
    $cached = get_transient(self::SUPPORT_URL_TRANSIENT);
    if (is_string($cached) && $cached !== '') {
      return $cached;
    }

    $base_url = self::resolve_proxy_base_url();
    if ($base_url === '') {
      return null;
    }

    $headers = self::build_proxy_request_headers('GET', self::PROXY_CONFIG_AUTH_PATH, '');
    if (is_wp_error($headers)) {
      return null;
    }

    $url = rtrim($base_url, '/').self::PROXY_CONFIG_HTTP_PATH;

    $response = wp_remote_request($url, [
      'method' => 'GET',
      'timeout' => 15,
      'headers' => $headers,
    ]);

    if (is_wp_error($response)) {
      zippio_log_error('zia_support_url', $response->get_error_message());

      return null;
    }

    $status_code = (int) wp_remote_retrieve_response_code($response);
    if ($status_code < 200 || $status_code >= 300) {
      return null;
    }

    $body = wp_remote_retrieve_body($response);
    $decoded = json_decode($body, true);
    if (!is_array($decoded)) {
      return null;
    }

    $support_url = isset($decoded['support_url']) ? sanitize_text_field((string) $decoded['support_url']) : '';
    if ($support_url === '' || !str_starts_with($support_url, 'mailto:')) {
      return null;
    }

    set_transient(self::SUPPORT_URL_TRANSIENT, $support_url, 5 * MINUTE_IN_SECONDS);

    return $support_url;
  }

  public static function resolve_proxy_base_url(): string {
    if (defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL') && ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL !== '') {
      $base = rtrim((string) ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL, '/');
      if (str_ends_with($base, '/servicem8')) {
        return (string) preg_replace('#/servicem8$#', '/proxy/zia', $base);
      }

      return $base.'/proxy/zia';
    }

    if (defined('ZIPPIO_PLACES_PROXY_URL') && ZIPPIO_PLACES_PROXY_URL !== '') {
      $base = rtrim((string) ZIPPIO_PLACES_PROXY_URL, '/');
      if (str_ends_with($base, '/proxy/google')) {
        return (string) preg_replace('#/proxy/google$#', '/proxy/zia', $base);
      }

      return $base.'/proxy/zia';
    }

    return '';
  }

  /**
   * @return list<array{path: string, media_type: string, filename: string}>|WP_Error
   */
  public static function parse_screenshots_from_request(): array|WP_Error {
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in handle_chat().
    if (isset($_FILES['screenshots']) && is_array($_FILES['screenshots'])) {
      return self::validated_screenshot_list_from_upload($_FILES['screenshots']);
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in handle_chat().
    $file_screenshot = self::validated_screenshot($_FILES['screenshot'] ?? null);
    if (is_wp_error($file_screenshot)) {
      return $file_screenshot;
    }

    return $file_screenshot !== null ? [$file_screenshot] : [];
  }

  /**
   * @param  array<string, mixed>  $files_field
   * @return list<array{path: string, media_type: string, filename: string}>|WP_Error
   */
  public static function validated_screenshot_list_from_upload(array $files_field): array|WP_Error {
    $tmp_names = $files_field['tmp_name'] ?? null;
    if (!is_array($tmp_names)) {
      $single = self::validated_screenshot($files_field);
      if (is_wp_error($single)) {
        return $single;
      }

      return $single !== null ? [$single] : [];
    }

    $count = count($tmp_names);
    if ($count < 1) {
      return [];
    }

    if ($count > 10) {
      return new WP_Error(
        'screenshot_invalid',
        __('Screenshot must be a JPEG, PNG, or WebP image up to 5 MB.', 'zippio'),
      );
    }

    $validated = [];
    for ($i = 0; $i < $count; $i++) {
      $item = [
        'name' => $files_field['name'][$i] ?? '',
        'type' => $files_field['type'][$i] ?? '',
        'tmp_name' => $files_field['tmp_name'][$i] ?? '',
        'error' => $files_field['error'][$i] ?? UPLOAD_ERR_NO_FILE,
        'size' => $files_field['size'][$i] ?? 0,
      ];

      $screenshot = self::validated_screenshot($item);
      if (is_wp_error($screenshot)) {
        return $screenshot;
      }

      if ($screenshot !== null) {
        $validated[] = $screenshot;
      }
    }

    return $validated;
  }

  /**
   * @param  array<string, mixed>|null  $file_field
   * @return array{path: string, media_type: string, filename: string}|WP_Error|null
   */
  public static function validated_screenshot(?array $file_field): array|WP_Error|null {
    if ($file_field === null || !is_array($file_field)) {
      return null;
    }

    $error = isset($file_field['error']) ? (int) $file_field['error'] : UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
      return null;
    }

    if ($error !== UPLOAD_ERR_OK) {
      return null;
    }

    $tmp_name = isset($file_field['tmp_name']) ? (string) $file_field['tmp_name'] : '';
    if ($tmp_name === '' || !zippio_is_uploaded_file($tmp_name)) {
      return null;
    }

    $invalid = new WP_Error(
      'screenshot_invalid',
      __('Screenshot must be a JPEG, PNG, or WebP image up to 5 MB.', 'zippio'),
    );

    $size = isset($file_field['size']) ? (int) $file_field['size'] : 0;
    if ($size < 1 || $size > 5_242_880) {
      return $invalid;
    }

    $binary = file_get_contents($tmp_name);
    if (!is_string($binary) || $binary === '') {
      return $invalid;
    }

    $media_type = self::detect_screenshot_media_type($binary);
    if ($media_type === null) {
      return $invalid;
    }

    $filename = isset($file_field['name']) ? sanitize_file_name((string) $file_field['name']) : '';
    if ($filename === '') {
      $filename = 'screenshot.png';
    }

    return [
      'path' => $tmp_name,
      'media_type' => $media_type,
      'filename' => $filename,
    ];
  }

  /**
   * @param  list<array{path: string, media_type: string, filename: string}>  $screenshot_files
   * @return list<array{name: string, filename: string, mime: string, contents: string}>|WP_Error
   */
  private static function multipart_file_parts_from_screenshot_uploads(array $screenshot_files): array|WP_Error {
    $invalid = new WP_Error(
      'screenshot_invalid',
      __('Screenshot must be a JPEG, PNG, or WebP image up to 5 MB.', 'zippio'),
    );

    $parts = [];
    $use_array_field = count($screenshot_files) > 1;

    foreach ($screenshot_files as $screenshot) {
      $contents = file_get_contents($screenshot['path']);
      if (!is_string($contents) || $contents === '') {
        return $invalid;
      }

      $parts[] = [
        'name' => $use_array_field ? 'screenshots[]' : 'screenshot',
        'filename' => $screenshot['filename'],
        'mime' => $screenshot['media_type'],
        'contents' => $contents,
      ];
    }

    return $parts;
  }

  /**
   * @param  array<string, string>  $fields
   * @param  list<array{name: string, filename: string, mime: string, contents: string}>  $files
   * @return array{body: string, boundary: string}
   */
  private static function build_multipart_form_body(array $fields, array $files): array {
    $boundary = 'zippio_'.wp_generate_password(24, false);
    $body = '';

    foreach ($fields as $name => $value) {
      $body .= '--'.$boundary."\r\n";
      $body .= 'Content-Disposition: form-data; name="'.$name."\"\r\n\r\n";
      $body .= $value."\r\n";
    }

    foreach ($files as $file) {
      $body .= '--'.$boundary."\r\n";
      $body .= 'Content-Disposition: form-data; name="'.$file['name'].'"; filename="'.$file['filename']."\"\r\n";
      $body .= 'Content-Type: '.$file['mime']."\r\n\r\n";
      $body .= $file['contents']."\r\n";
    }

    $body .= '--'.$boundary."--\r\n";

    return [
      'body' => $body,
      'boundary' => $boundary,
    ];
  }

  /**
   * @return array<string, string>|WP_Error
   */
  private static function build_proxy_multipart_request_headers(
    string $auth_path,
    string $raw_body,
    string $boundary,
  ): array|WP_Error {
    $auth_headers = Zippio_Proxy_Install_Auth::build_request_headers('POST', $auth_path, '');
    if (is_wp_error($auth_headers)) {
      return $auth_headers;
    }

    return array_merge([
      'Accept' => 'application/json',
      'Content-Type' => 'multipart/form-data; boundary='.$boundary,
    ], $auth_headers);
  }

  private static function detect_screenshot_media_type(string $binary): ?string {
    if (str_starts_with($binary, "\x89PNG\r\n\x1a\n")) {
      return 'image/png';
    }

    if (str_starts_with($binary, "\xFF\xD8\xFF")) {
      return 'image/jpeg';
    }

    if (strlen($binary) >= 12 && substr($binary, 0, 4) === 'RIFF' && substr($binary, 8, 4) === 'WEBP') {
      return 'image/webp';
    }

    return null;
  }

  /**
   * @return list<array{role: string, content: string}>
   */
  public static function parse_history_from_request(): array {
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in handle_chat.
    if (!isset($_POST['history']) || !is_string($_POST['history'])) {
      return [];
    }

    $decoded = json_decode(wp_unslash($_POST['history']), true);
    if (!is_array($decoded)) {
      return [];
    }

    $history = [];
    foreach ($decoded as $turn) {
      if (!is_array($turn)) {
        continue;
      }

      $role = isset($turn['role']) ? sanitize_key((string) $turn['role']) : '';
      $content = isset($turn['content']) ? sanitize_textarea_field((string) $turn['content']) : '';
      if (!in_array($role, ['user', 'assistant'], true) || $content === '') {
        continue;
      }

      $history[] = [
        'role' => $role,
        'content' => $content,
      ];
    }

    $max = self::CHAT_HISTORY_MAX_TURNS;
    if (count($history) > $max) {
      $history = array_slice($history, -$max);
    }

    return $history;
  }

  /**
   * @return array<string, string>|WP_Error
   */
  private static function build_proxy_request_headers(
    string $method,
    string $auth_path,
    string $raw_body = '',
  ): array|WP_Error {
    $base = [
      'Accept' => 'application/json',
      'Content-Type' => 'application/json',
    ];

    $auth_headers = Zippio_Proxy_Install_Auth::build_request_headers($method, $auth_path, $raw_body);
    if (is_wp_error($auth_headers)) {
      return $auth_headers;
    }

    return array_merge($base, $auth_headers);
  }
}