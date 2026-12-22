<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * ServiceM8 OAuth proxy configuration and server-to-server token HTTP.
 *
 * Connect and token exchange use Freemius install auth (proxy validates license).
 */
class Zippio_ServiceM8_OAuth_Proxy_Config {
  private const OAUTH_CONNECT_PATH = '/oauth/connect';

  private const OAUTH_EXCHANGE_PATH = '/oauth/exchange';

  private const OAUTH_REFRESH_PATH = '/oauth/refresh';

  private ?string $last_refresh_failure_reason = null;

  public function get_proxy_base_url(): string {
    if (!defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
      return '';
    }

    return ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL;
  }

  /**
   * Proxy base URL for browser redirects (OAuth connect).
   */
  public function get_browser_proxy_base_url(): string {
    $configured = $this->get_proxy_base_url();
    if ($configured === '') {
      return '';
    }

    return zippio_resolve_zippio_proxy_browser_base_url($configured);
  }

  /**
   * Proxy base URL for server-side HTTP (handoff exchange, token refresh).
   */
  public function get_server_proxy_base_url(): string {
    $configured = $this->get_proxy_base_url();
    if ($configured === '') {
      return '';
    }

    return zippio_resolve_zippio_proxy_internal_base_url($configured);
  }

  /**
   * Whether the proxy base URL is set and Freemius install auth is available.
   */
  public function is_configured(): bool {
    if ($this->get_proxy_base_url() === '') {
      return false;
    }

    return Zippio_Proxy_Install_Auth::can_authenticate();
  }

  /**
   * Signed browser redirect URL to start ServiceM8 OAuth via the proxy.
   */
  public function get_connect_url(string $return_url): string {
    if (!$this->is_configured()) {
      return '';
    }

    if (function_exists('esc_url_raw')) {
      $return_url = esc_url_raw($return_url);
    } else {
      $return_url = esc_url($return_url);
    }
    if ($return_url === '') {
      return '';
    }

    $site_url = Zippio_Proxy_Install_Auth::normalize_site_url();
    if ($site_url === '') {
      $site_url = function_exists('home_url') ? home_url() : '';
    }
    $timestamp = (int) apply_filters('zippio_servicem8_oauth_connect_timestamp', time());

    $endpoint = rtrim($this->get_browser_proxy_base_url(), '/').self::OAUTH_CONNECT_PATH;

    $install_headers = Zippio_Proxy_Install_Auth::build_request_headers(
      'GET',
      self::OAUTH_CONNECT_PATH,
      '',
      $timestamp,
    );
    if (is_wp_error($install_headers)) {
      return '';
    }

    $signature = (string) ($install_headers['X-Zippio-Signature'] ?? '');
    if ($signature === '') {
      return '';
    }

    $query_params = [
      'return_url' => $return_url,
      'site_url' => $site_url,
      'ts' => (string) $timestamp,
      'sig' => $signature,
      'install_id' => (string) ($install_headers['X-Zippio-Install-Id'] ?? ''),
      'install_uid' => (string) ($install_headers['X-Zippio-Install-Uid'] ?? ''),
    ];

    $query = http_build_query($query_params, '', '&', PHP_QUERY_RFC3986);

    return $endpoint.'?'.$query;
  }

  /**
   * Redeem a one-time handoff code from the OAuth callback redirect.
   *
   * @return array{
   *   access_token: string,
   *   refresh_token: string,
   *   expires_at: int,
   *   scope: string,
   * }|null
   */
  public function exchange_handoff(string $handoff): ?array {
    $handoff = sanitize_text_field($handoff);
    if ($handoff === '') {
      return null;
    }

    $decoded = $this->post_json(self::OAUTH_EXCHANGE_PATH, ['handoff' => $handoff]);
    if ($decoded === null) {
      return null;
    }

    return $this->map_token_payload($decoded);
  }

  /**
   * Refresh OAuth tokens via the proxy (server-to-server).
   *
   * @return array{
   *   access_token: string,
   *   refresh_token: string,
   *   expires_at: int,
   *   scope: string,
   * }|null
   */
  public function refresh_tokens(string $refresh_token): ?array {
    $this->last_refresh_failure_reason = null;

    $refresh_token = sanitize_text_field($refresh_token);
    if ($refresh_token === '') {
      return null;
    }

    $decoded = $this->post_json(
      self::OAUTH_REFRESH_PATH,
      ['refresh_token' => $refresh_token],
      true,
    );
    if ($decoded === null) {
      if ($this->last_refresh_failure_reason === null) {
        $this->last_refresh_failure_reason = 'refresh_failed';
      }

      return null;
    }

    $mapped = $this->map_token_payload($decoded);
    if ($mapped === null) {
      $this->last_refresh_failure_reason = 'refresh_failed';

      return null;
    }

    return $mapped;
  }

  public function get_last_refresh_failure_reason(): string {
    return $this->last_refresh_failure_reason ?? 'refresh_failed';
  }

  /**
   * @param array<string, mixed> $body
   * @return array<string, mixed>|null
   */
  private function post_json(string $path, array $body, bool $is_refresh_request = false): ?array {
    if (!$this->is_configured()) {
      return null;
    }

    $url = rtrim($this->get_server_proxy_base_url(), '/').$path;
    $encoded_body = wp_json_encode($body) ?: '';

    $headers = $this->build_post_headers($path, $encoded_body);
    if ($headers === null) {
      return null;
    }

    $response = wp_remote_post($url, [
      'timeout' => 30,
      'headers' => $headers,
      'body' => $encoded_body,
    ]);

    if (is_wp_error($response)) {
      zippio_log_error('servicem8_oauth_proxy', $response->get_error_message());
      if ($is_refresh_request) {
        $this->last_refresh_failure_reason = 'refresh_failed';
      }

      return null;
    }

    $status_code = (int) wp_remote_retrieve_response_code($response);
    $response_body = wp_remote_retrieve_body($response);
    $decoded = json_decode($response_body, true);

    if (!is_array($decoded)) {
      zippio_log_error('servicem8_oauth_proxy', 'invalid JSON response', $status_code);
      if ($is_refresh_request) {
        $this->last_refresh_failure_reason = 'refresh_failed';
      }

      return null;
    }

    if ($status_code < 200 || $status_code >= 300) {
      zippio_log_error('servicem8_oauth_proxy', 'proxy request failed', $status_code);
      if ($is_refresh_request) {
        $this->last_refresh_failure_reason = $this->detect_refresh_failure_reason($decoded);
      }

      return null;
    }

    return $decoded;
  }

  /**
   * @return array<string, string>|null
   */
  private function build_post_headers(string $path, string $encoded_body): ?array {
    $base = [
      'Accept' => 'application/json',
      'Content-Type' => 'application/json',
    ];

    $install_headers = Zippio_Proxy_Install_Auth::build_request_headers('POST', $path, $encoded_body);
    if (is_wp_error($install_headers)) {
      zippio_log_error('servicem8_oauth_proxy', $install_headers->get_error_message());

      return null;
    }

    return array_merge($base, $install_headers);
  }

  /**
   * @param array<string, mixed> $decoded
   */
  private function detect_refresh_failure_reason(array $decoded): string {
    $error = sanitize_key((string) ($decoded['error'] ?? ''));

    return $error === 'invalid_grant' ? 'invalid_grant' : 'refresh_failed';
  }

  /**
   * @param array<string, mixed> $decoded
   * @return array{
   *   access_token: string,
   *   refresh_token: string,
   *   expires_at: int,
   *   scope: string,
   * }|null
   */
  private function map_token_payload(array $decoded): ?array {
    $data = $decoded['data'] ?? $decoded;
    if (!is_array($data)) {
      return null;
    }

    $access_token = sanitize_text_field((string) ($data['access_token'] ?? ''));
    $refresh_token = sanitize_text_field((string) ($data['refresh_token'] ?? ''));
    $expires_in = (int) ($data['expires_in'] ?? 0);
    $scope = sanitize_text_field((string) ($data['scope'] ?? ''));

    if ($access_token === '' || $refresh_token === '' || $expires_in <= 0) {
      return null;
    }

    return [
      'access_token' => $access_token,
      'refresh_token' => $refresh_token,
      'expires_at' => time() + $expires_in,
      'scope' => $scope,
    ];
  }
}
