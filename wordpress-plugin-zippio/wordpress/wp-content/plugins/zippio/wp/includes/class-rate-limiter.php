<?php

defined('ABSPATH') || exit;

class Zippio_Rate_Limiter {
  private const DEFAULT_MAX_ATTEMPTS = 5;
  private const DEFAULT_WINDOW_SECONDS = 900;

  /**
   * Check whether an action is within rate limits and record the attempt.
   *
   * Uses a fixed window: the expiry is set on the first attempt and preserved
   * for subsequent attempts within that window.
   *
   * @return array{allowed: bool, message?: string}
   */
  public static function check(string $action, int $form_id, string $ip): array {
    $defaults = self::get_action_defaults($action);

    $config = apply_filters('zippio_rate_limit', $defaults, $action, $form_id, $ip);

    if ($config === false) {
      return ['allowed' => true];
    }

    if (!is_array($config)) {
      $config = $defaults;
    }

    $max_attempts = (int) ($config['max_attempts'] ?? $defaults['max_attempts']);
    $window_seconds = (int) ($config['window_seconds'] ?? $defaults['window_seconds']);

    if ($max_attempts <= 0 || $window_seconds <= 0) {
      return ['allowed' => true];
    }

    $transient_key = self::get_transient_key($action, $form_id, $ip);
    $stored = get_transient($transient_key);
    $count = 0;
    $window_end = 0;

    if (is_array($stored) && isset($stored['count'], $stored['window_end'])) {
      $count = (int) $stored['count'];
      $window_end = (int) $stored['window_end'];
    } elseif ($stored !== false) {
      $count = (int) $stored;
      $window_end = time() + $window_seconds;
    }

    if ($count >= $max_attempts) {
      return [
        'allowed' => false,
        'message' => 'Too many submissions. Please try again later.',
      ];
    }

    $count++;
    if ($window_end === 0) {
      $window_end = time() + $window_seconds;
    }

    $remaining_seconds = max(1, $window_end - time());
    set_transient(
      $transient_key,
      ['count' => $count, 'window_end' => $window_end],
      $remaining_seconds
    );

    return ['allowed' => true];
  }

  public static function get_client_ip(): string {
    if (!isset($_SERVER['REMOTE_ADDR'])) {
      return '';
    }

    return sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']));
  }

  private static function get_transient_key(string $action, int $form_id, string $ip): string {
    return 'zippio_rl_'.md5($action.'_'.$form_id.'_'.$ip);
  }

  /**
   * @return array{max_attempts: int, window_seconds: int}
   */
  private static function get_action_defaults(string $action): array {
    if ($action === 'slot_list') {
      return [
        'max_attempts' => 60,
        'window_seconds' => 60,
      ];
    }

    return [
      'max_attempts' => self::DEFAULT_MAX_ATTEMPTS,
      'window_seconds' => self::DEFAULT_WINDOW_SECONDS,
    ];
  }
}
