<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Proactive and on-demand ServiceM8 OAuth access token refresh.
 */
class Zippio_ServiceM8_Token_Refresher {
  public const CRON_HOOK = 'zippio_servicem8_refresh_token';

  public const LOCK_TRANSIENT = 'zippio_servicem8_oauth_refresh_lock';

  public const FALLBACK_CRON_RECURRENCE = 'zippio_every_30_minutes';

  private const LOCK_TTL = 30;

  private const REFRESH_SKEW_SECONDS = 300;

  private Zippio_ServiceM8_OAuth_Proxy_Config $proxy_config;

  private Zippio_ServiceM8_OAuth_Tokens $tokens;

  public function __construct(
    ?Zippio_ServiceM8_OAuth_Proxy_Config $proxy_config = null,
    ?Zippio_ServiceM8_OAuth_Tokens $tokens = null,
  ) {
    $this->proxy_config = $proxy_config ?? new Zippio_ServiceM8_OAuth_Proxy_Config();
    $this->tokens = $tokens ?? new Zippio_ServiceM8_OAuth_Tokens();
  }

  public static function register(): void {
    add_action(self::CRON_HOOK, [self::class, 'handle_cron']);
    add_filter('cron_schedules', [self::class, 'register_cron_schedules']);
    add_filter('cron_request', [self::class, 'filter_cron_request_loopback'], 10, 1);
    zippio_schedule_servicem8_token_refresh_cron();
  }

  /**
   * @param array<string, array{interval: int, display: string}> $schedules
   *
   * @return array<string, array{interval: int, display: string}>
   */
  public static function register_cron_schedules(array $schedules): array {
    $schedules[self::FALLBACK_CRON_RECURRENCE] = [
      'interval' => 30 * MINUTE_IN_SECONDS,
      'display' => 'Every 30 Minutes',
    ];

    return $schedules;
  }

  /**
   * Rewrite wp-cron.php loopback URLs for reverse-proxy / Docker dev environments.
   *
   * @param array{url: string, key: string, args: array<string, mixed>} $cron_request
   *
   * @return array{url: string, key: string, args: array<string, mixed>}
   */
  public static function filter_cron_request_loopback(array $cron_request): array {
    if (!isset($cron_request['url']) || !is_string($cron_request['url'])) {
      return $cron_request;
    }

    if (!str_contains($cron_request['url'], self::CRON_HOOK)) {
      return $cron_request;
    }

    $loopback = zippio_submission_loopback_request($cron_request['url']);
    $cron_request['url'] = $loopback['url'];

    if ($loopback['headers'] === []) {
      return $cron_request;
    }

    $args = $cron_request['args'] ?? [];
    if (!is_array($args)) {
      $args = [];
    }

    $headers = $args['headers'] ?? [];
    if (!is_array($headers)) {
      $headers = [];
    }

    $args['headers'] = array_merge($headers, $loopback['headers']);
    $cron_request['args'] = $args;

    return $cron_request;
  }

  /**
   * Refresh when the access token is within the proactive skew window.
   */
  public function refresh_if_needed(): bool {
    if ($this->tokens->get_refresh_token() === '') {
      return false;
    }

    if (!$this->tokens->is_connected()) {
      if (!$this->tokens->is_expired(self::REFRESH_SKEW_SECONDS)) {
        return true;
      }

      return $this->refresh_with_lock();
    }

    if (!$this->tokens->is_expired(self::REFRESH_SKEW_SECONDS)) {
      return true;
    }

    return $this->refresh_with_lock();
  }

  /**
   * Force a refresh token exchange (used by cron and auth failure retry).
   */
  public function refresh_tokens(): bool {
    if ($this->tokens->get_refresh_token() === '') {
      return false;
    }

    return $this->refresh_with_lock();
  }

  /**
   * Return a usable access token, refreshing proactively when needed.
   */
  public function get_valid_access_token(): string {
    $this->refresh_if_needed();

    return $this->tokens->get_access_token();
  }

  public static function handle_cron(): void {
    $refresher = new self();
    $tokens = new Zippio_ServiceM8_OAuth_Tokens();

    if ($tokens->get_refresh_token() === '') {
      self::unschedule_refresh();

      return;
    }

    if (!$tokens->is_connected() || $tokens->is_expired(self::REFRESH_SKEW_SECONDS)) {
      $refresher->refresh_tokens();
    }
  }

  /**
   * Schedule the next refresh at expires_at minus the proactive skew window.
   */
  public static function schedule_next_refresh(): void {
    self::unschedule_refresh();

    $tokens = new Zippio_ServiceM8_OAuth_Tokens();
    if (!$tokens->is_connected()) {
      return;
    }

    $expires_at = $tokens->get_expires_at();
    if ($expires_at <= 0) {
      self::schedule_fallback_refresh();

      return;
    }

    $timestamp = max(time(), $expires_at - self::REFRESH_SKEW_SECONDS);
    if (wp_schedule_single_event($timestamp, self::CRON_HOOK)) {
      return;
    }

    self::schedule_fallback_refresh();
  }

  public static function unschedule_refresh(): void {
    while (($timestamp = wp_next_scheduled(self::CRON_HOOK)) !== false) {
      wp_unschedule_event($timestamp, self::CRON_HOOK);
    }
  }

  private function refresh_with_lock(): bool {
    if (get_transient(self::LOCK_TRANSIENT) !== false) {
      return !$this->tokens->is_expired(0);
    }

    set_transient(self::LOCK_TRANSIENT, '1', self::LOCK_TTL);

    try {
      $result = $this->perform_refresh();
      if ($result) {
        self::schedule_next_refresh();
      }

      return $result;
    } finally {
      delete_transient(self::LOCK_TRANSIENT);
    }
  }

  private function perform_refresh(): bool {
    if (!$this->proxy_config->is_configured()) {
      return false;
    }

    $refresh_token = $this->tokens->get_refresh_token();
    if ($refresh_token === '') {
      $this->handle_refresh_failure('refresh_failed');

      return false;
    }

    $token_payload = $this->proxy_config->refresh_tokens($refresh_token);
    if ($token_payload === null) {
      zippio_log_error('servicem8_oauth_refresh', 'token refresh failed');
      $this->handle_refresh_failure($this->proxy_config->get_last_refresh_failure_reason());

      return false;
    }

    if ($token_payload['scope'] === '') {
      $stored = get_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, []);
      $token_payload['scope'] = is_array($stored)
        ? sanitize_text_field((string) ($stored['scope'] ?? ''))
        : '';
    }

    if (!$this->tokens->store_tokens($token_payload)) {
      $this->handle_refresh_failure('refresh_failed');

      return false;
    }

    return true;
  }

  private function handle_refresh_failure(string $reason): void {
    $this->tokens->mark_disconnected($reason);
    self::unschedule_refresh();
  }

  private static function schedule_fallback_refresh(): void {
    if (!wp_next_scheduled(self::CRON_HOOK)) {
      wp_schedule_event(time(), self::FALLBACK_CRON_RECURRENCE, self::CRON_HOOK);
    }
  }
}
