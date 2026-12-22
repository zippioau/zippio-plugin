<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * WordPress AJAX proxy for address autocomplete and place details.
 *
 * Forwards sanitized requests to the external proxy server configured in
 * Zippio_Places_Proxy_Config. The proxy API key never leaves the server.
 */
class Zippio_Places_Proxy {
  private const PROXY_AUTOCOMPLETE_PATH = '/autocomplete';

  private const PROXY_PLACE_DETAILS_PATH = '/place-details';

  private const RATE_LIMIT_ACTION_AUTOCOMPLETE = 'places_autocomplete';

  private const RATE_LIMIT_ACTION_PLACE_DETAILS = 'places_place_details';

  private const MAX_INPUT_LENGTH = 200;

  private const MAX_SESSION_TOKEN_LENGTH = 64;

  private Zippio_Places_Proxy_Config $config;

  public function __construct(?Zippio_Places_Proxy_Config $config = null) {
    $this->config = $config ?? new Zippio_Places_Proxy_Config();

    add_action('wp_ajax_zippio_places_autocomplete', [$this, 'handle_autocomplete']);
    add_action('wp_ajax_nopriv_zippio_places_autocomplete', [$this, 'handle_autocomplete']);
    add_action('wp_ajax_zippio_places_place_details', [$this, 'handle_place_details']);
    add_action('wp_ajax_nopriv_zippio_places_place_details', [$this, 'handle_place_details']);
    add_filter('zippio_rate_limit', [$this, 'apply_places_rate_limit'], 10, 4);
  }

  public function handle_autocomplete(): void {
    check_ajax_referer('zippio_nonce', 'nonce');

    $input = isset($_POST['input']) ? sanitize_text_field(wp_unslash($_POST['input'])) : '';
    if ($input === '') {
      wp_send_json_error(['message' => __('Input is required.', 'zippio')], 400);
    }

    if (strlen($input) > self::MAX_INPUT_LENGTH) {
      $input = substr($input, 0, self::MAX_INPUT_LENGTH);
    }

    $body = ['input' => $input];
    $country = $this->get_configured_country();
    if ($country !== '') {
      $body['country'] = $country;
    }

    $session_token = $this->parse_session_token_from_request();
    if ($session_token !== null) {
      $body['sessionToken'] = $session_token;
    }

    $this->handle_proxy_request(self::RATE_LIMIT_ACTION_AUTOCOMPLETE, self::PROXY_AUTOCOMPLETE_PATH, $body);
  }

  public function handle_place_details(): void {
    check_ajax_referer('zippio_nonce', 'nonce');

    $place_id = isset($_POST['place_id']) ? sanitize_text_field(wp_unslash($_POST['place_id'])) : '';
    if ($place_id === '') {
      wp_send_json_error(['message' => __('Place ID is required.', 'zippio')], 400);
    }

    $body = ['place_id' => $place_id];
    $session_token = $this->parse_session_token_from_request();
    if ($session_token !== null) {
      $body['sessionToken'] = $session_token;
    }

    $this->handle_proxy_request(
      self::RATE_LIMIT_ACTION_PLACE_DETAILS,
      self::PROXY_PLACE_DETAILS_PATH,
      $body,
    );
  }

  /**
   * @param array<string, mixed>|false $config
   * @return array<string, mixed>|false
   */
  public function apply_places_rate_limit($config, string $action, int $form_id, string $ip) {
    if ($action !== self::RATE_LIMIT_ACTION_AUTOCOMPLETE && $action !== self::RATE_LIMIT_ACTION_PLACE_DETAILS) {
      return $config;
    }

    return [
      'max_attempts' => $this->config->get_rate_limit_max_requests(),
      'window_seconds' => $this->config->get_rate_limit_window_seconds(),
    ];
  }

  /**
   * @param array<string, mixed> $body
   */
  private function handle_proxy_request(string $rate_limit_action, string $proxy_path, array $body): void {
    if (!$this->is_places_available()) {
      return;
    }

    $rate_limit = Zippio_Rate_Limiter::check(
      $rate_limit_action,
      0,
      Zippio_Rate_Limiter::get_client_ip(),
    );
    if (!$rate_limit['allowed']) {
      wp_send_json_error(
        ['message' => $rate_limit['message'] ?? __('Too many requests. Please try again later.', 'zippio')],
        429,
      );
    }

    $this->forward_to_proxy($proxy_path, $body);
  }

  private function is_places_available(): bool {
    if (!Zippio_License::can_use_places()) {
      wp_send_json_error(
        ['message' => Zippio_License::get_premium_paused_message()],
        403,
      );

      return false;
    }

    $places_settings = get_option('zippio_places_settings', []);
    if (!is_array($places_settings) || !zippio_setting_is_enabled($places_settings)) {
      wp_send_json_error(
        ['message' => __('Address autocomplete is not enabled.', 'zippio')],
        403,
      );

      return false;
    }

    if (!$this->config->is_configured()) {
      wp_send_json_error(
        ['message' => __('Address autocomplete is not available yet.', 'zippio')],
        503,
      );

      return false;
    }

    return true;
  }

  private function get_configured_country(): string {
    $places_settings = get_option('zippio_places_settings', []);
    if (!is_array($places_settings)) {
      return '';
    }

    $country = $places_settings['country'] ?? '';
    if (!is_string($country) || $country === '') {
      return '';
    }

    return sanitize_text_field($country);
  }

  private function parse_session_token_from_request(): ?string {
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified before proxy call.
    if (!isset($_POST['session_token'])) {
      return null;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Unslashed then sanitized below.
    $raw = wp_unslash($_POST['session_token']);
    if (!is_string($raw) || $raw === '') {
      return null;
    }

    $token = substr(sanitize_text_field($raw), 0, self::MAX_SESSION_TOKEN_LENGTH);
    $token = (string) preg_replace('/[^a-fA-F0-9-]/', '', $token);

    return $token !== '' ? $token : null;
  }

  /**
   * @return array<string, string>|WP_Error
   */
  private function build_proxy_request_headers(string $proxy_path, string $raw_body) {
    $headers = [
      'Accept' => 'application/json',
      'Content-Type' => 'application/json',
    ];

    $auth_headers = Zippio_Proxy_Install_Auth::build_request_headers(
      'POST',
      $proxy_path,
      $raw_body,
    );
    if (is_wp_error($auth_headers)) {
      return $auth_headers;
    }

    return array_merge($headers, $auth_headers);
  }

  private function forward_to_proxy(string $proxy_path, array $body): void {
    $url = rtrim(
      zippio_resolve_zippio_proxy_internal_base_url($this->config->get_proxy_base_url()),
      '/',
    ).$proxy_path;
    $raw_body = wp_json_encode($body);
    if (!is_string($raw_body)) {
      wp_send_json_error(
        ['message' => __('Address service is temporarily unavailable. Please try again later.', 'zippio')],
        502,
      );
    }

    $headers = $this->build_proxy_request_headers($proxy_path, $raw_body);
    if (is_wp_error($headers)) {
      zippio_log_error('places_proxy', $headers->get_error_message());
      wp_send_json_error(
        ['message' => __('Address autocomplete is not available yet.', 'zippio')],
        503,
      );
    }

    $response = wp_remote_post($url, [
      'timeout' => 15,
      'headers' => $headers,
      'body' => $raw_body,
    ]);

    if (is_wp_error($response)) {
      zippio_log_error('places_proxy', $response->get_error_message());
      wp_send_json_error(
        ['message' => __('Address service is temporarily unavailable. Please try again later.', 'zippio')],
        502,
      );
    }

    $status_code = (int) wp_remote_retrieve_response_code($response);
    $response_body = wp_remote_retrieve_body($response);
    $decoded = json_decode($response_body, true);

    if (!is_array($decoded)) {
      zippio_log_error('places_proxy', 'invalid JSON response', $status_code);
      wp_send_json_error(
        ['message' => __('Address service is temporarily unavailable. Please try again later.', 'zippio')],
        502,
      );
    }

    $this->strip_sensitive_response_fields($decoded);

    if ($status_code >= 200 && $status_code < 300) {
      wp_send_json_success($decoded);
    }

    zippio_log_error('places_proxy', 'proxy request failed', $status_code);
    wp_send_json_error(
      ['message' => $this->resolve_proxy_error_message($decoded)],
      $this->resolve_proxy_error_status_code($status_code),
    );
  }

  /**
   * @param array<string, mixed> $decoded
   */
  private function resolve_proxy_error_message(array $decoded): string {
    $message = $decoded['message'] ?? null;

    if (is_string($message) && $message !== '') {
      return $message;
    }

    return __('Address service is temporarily unavailable. Please try again later.', 'zippio');
  }

  private function resolve_proxy_error_status_code(int $status_code): int {
    if ($status_code >= 400 && $status_code < 600) {
      return $status_code;
    }

    return 502;
  }

  /**
   * @param array<string, mixed> $data
   */
  private function strip_sensitive_response_fields(array &$data): void {
    $redact = [];

    foreach (['api_key', 'proxy_api_key'] as $key) {
      if (isset($data[$key]) && is_string($data[$key]) && $data[$key] !== '') {
        $redact[] = $data[$key];
      }

      unset($data[$key]);
    }

    if ($redact === []) {
      return;
    }

    array_walk_recursive($data, static function (&$value) use ($redact): void {
      if (!is_string($value)) {
        return;
      }

      foreach ($redact as $secret) {
        if (str_contains($value, $secret)) {
          $value = '';

          return;
        }
      }
    });
  }
}
