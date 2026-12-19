<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Encrypted ServiceM8 OAuth token storage (separate from general settings).
 */
class Zippio_ServiceM8_OAuth_Tokens {
  public const OPTION_KEY = 'zippio_servicem8_oauth';

  private const STATUS_CONNECTED = 'connected';

  private const STATUS_DISCONNECTED = 'disconnected';

  /**
   * Persist OAuth tokens and connection metadata (secrets encrypted at rest).
   *
   * @param array{
   *   access_token?: string,
   *   refresh_token?: string,
   *   expires_at?: int,
   *   scope?: string,
   * } $tokens
   */
  public function store_tokens(array $tokens): bool {
    $access_token = sanitize_text_field((string) ($tokens['access_token'] ?? ''));
    $refresh_token = sanitize_text_field((string) ($tokens['refresh_token'] ?? ''));
    $expires_at = (int) ($tokens['expires_at'] ?? 0);
    $scope = sanitize_text_field((string) ($tokens['scope'] ?? ''));

    if ($access_token === '' || $refresh_token === '' || $expires_at <= 0) {
      return false;
    }

    $existing = $this->get_raw();
    $connected_at = isset($existing['connected_at']) && (int) $existing['connected_at'] > 0
      ? (int) $existing['connected_at']
      : time();

    $data = [
      'access_token' => Zippio_Secrets::encrypt($access_token),
      'refresh_token' => Zippio_Secrets::encrypt($refresh_token),
      'expires_at' => $expires_at,
      'scope' => $scope,
      'connected_at' => $connected_at,
      'status' => self::STATUS_CONNECTED,
      'last_error' => '',
    ];

    return update_option(self::OPTION_KEY, $data);
  }

  public function get_access_token(): string {
    return $this->decrypt_token_field('access_token');
  }

  public function get_refresh_token(): string {
    return $this->decrypt_token_field('refresh_token');
  }

  public function get_expires_at(): int {
    $data = $this->get_raw();

    return isset($data['expires_at']) ? (int) $data['expires_at'] : 0;
  }

  public function is_connected(): bool {
    $data = $this->get_raw();

    if (($data['status'] ?? '') !== self::STATUS_CONNECTED) {
      return false;
    }

    return $this->get_refresh_token() !== '';
  }

  public function is_expired(int $skew_seconds = 300): bool {
    $data = $this->get_raw();
    $expires_at = isset($data['expires_at']) ? (int) $data['expires_at'] : 0;

    if ($expires_at <= 0) {
      return true;
    }

    $skew_seconds = max(0, $skew_seconds);

    return time() >= ($expires_at - $skew_seconds);
  }

  public function get_last_error(): string {
    $data = $this->get_raw();

    return isset($data['last_error']) ? (string) $data['last_error'] : '';
  }

  /**
   * Whether an admin reconnect notice should be shown (auth failure disconnect).
   */
  public function needs_reconnect_notice(): bool {
    $data = $this->get_raw();

    return ($data['status'] ?? '') === self::STATUS_DISCONNECTED
      && $this->get_last_error() !== '';
  }

  public function mark_disconnected(string $reason): bool {
    $data = $this->get_raw();

    if ($data === []) {
      $data = [
        'access_token' => '',
        'refresh_token' => '',
        'expires_at' => 0,
        'scope' => '',
        'connected_at' => 0,
      ];
    }

    $data['status'] = self::STATUS_DISCONNECTED;
    $data['last_error'] = $this->sanitize_error_code($reason);

    return update_option(self::OPTION_KEY, $data);
  }

  public function clear(): bool {
    return delete_option(self::OPTION_KEY);
  }

  /**
   * Connection status for admin UI: connected, disconnected, or error.
   */
  public function get_connection_status(): string {
    if ($this->is_connected()) {
      return 'connected';
    }

    if ($this->get_last_error() !== '') {
      return 'error';
    }

    return 'disconnected';
  }

  public function get_connected_at(): int {
    $data = $this->get_raw();

    return isset($data['connected_at']) ? (int) $data['connected_at'] : 0;
  }

  public function get_scope(): string {
    $data = $this->get_raw();

    return isset($data['scope']) ? (string) $data['scope'] : '';
  }

  /**
   * @return array<string, mixed>
   */
  private function get_raw(): array {
    $stored = get_option(self::OPTION_KEY, []);

    return is_array($stored) ? $stored : [];
  }

  private function decrypt_token_field(string $field): string {
    $data = $this->get_raw();
    $encrypted = isset($data[$field]) ? (string) $data[$field] : '';

    if ($encrypted === '') {
      return '';
    }

    return Zippio_Secrets::decrypt($encrypted);
  }

  private function sanitize_error_code(string $reason): string {
    $sanitized = sanitize_key($reason);

    return $sanitized !== '' ? $sanitized : 'unknown';
  }
}
