<?php

defined('ABSPATH') || exit;

class Zippio_Settings_Sanitizer {
  /**
   * @param mixed $input Raw settings input.
   * @return array<string, mixed>
   */
  public static function sanitize_email_settings($input): array {
    $existing = get_option('zippio_email_settings', []);
    if (!is_array($existing)) {
      $existing = [];
    }

    if (!is_array($input)) {
      return [];
    }

    $input = map_deep($input, 'wp_unslash');

    $sanitized = [];

    if (array_key_exists('from', $input)) {
      $sanitized['from'] = sanitize_email((string) $input['from']);
    }

    if (array_key_exists('fromName', $input)) {
      $sanitized['fromName'] = sanitize_text_field((string) $input['fromName']);
    }

    if (array_key_exists('to', $input)) {
      $raw_to = (string) $input['to'];
      if (!zippio_recipient_list_is_strictly_valid($raw_to)) {
        add_settings_error(
          'zippio_email_settings',
          'zippio_invalid_recipient_to',
          __('One or more recipient addresses are invalid. Previous value kept.', 'zippio'),
          'error'
        );
        if (is_string($existing['to'] ?? null)) {
          $sanitized['to'] = $existing['to'];
        }
      } else {
        $sanitized['to'] = zippio_normalize_recipient_list_string($raw_to);
      }
    }

    if (array_key_exists('use_smtp', $input)) {
      $sanitized['use_smtp'] = self::sanitize_boolean($input['use_smtp']);
    }

    if (array_key_exists('smtp_host', $input)) {
      $sanitized['smtp_host'] = sanitize_text_field((string) ($input['smtp_host'] ?? ''));
    }

    if (array_key_exists('smtp_encryption', $input)) {
      $sanitized['smtp_encryption'] = self::sanitize_smtp_encryption($input['smtp_encryption'] ?? 'ssl');
    }

    if (array_key_exists('smtp_port', $input)) {
      $port = absint($input['smtp_port'] ?? 0);
      $sanitized['smtp_port'] = $port > 0 ? $port : 465;
    }

    if (array_key_exists('smtp_username', $input)) {
      $sanitized['smtp_username'] = sanitize_text_field((string) ($input['smtp_username'] ?? ''));
    }

    if (array_key_exists('smtp_password', $input)) {
      $smtp_password = self::sanitize_and_encrypt_secret((string) ($input['smtp_password'] ?? ''));
      if ($smtp_password === '' && !empty($existing['smtp_password']) && is_string($existing['smtp_password'])) {
        $smtp_password = $existing['smtp_password'];
      }
      $sanitized['smtp_password'] = $smtp_password;
    }

    if (!empty($sanitized['use_smtp'])) {
      $sanitized['smtp_host'] = $sanitized['smtp_host'] ?? '';
      $sanitized['smtp_port'] = $sanitized['smtp_port'] ?? 465;
      $sanitized['smtp_username'] = $sanitized['smtp_username'] ?? '';
      $sanitized['smtp_encryption'] = $sanitized['smtp_encryption'] ?? 'ssl';
    }

    return $sanitized;
  }

  /**
   * @param mixed $input Raw settings input.
   * @return array<string, string>
   */
  public static function sanitize_servicem8_settings($input): array {
    $existing = get_option('zippio_servicem8_settings', []);
    if (!is_array($existing)) {
      return [];
    }

    // ServiceM8 credentials are managed via OAuth admin_post actions, not the settings form.
    return $existing;
  }

  /**
   * @param mixed $input Raw settings input.
   * @return array<string, mixed>
   */
  public static function sanitize_places_settings($input): array {
    $existing = get_option('zippio_places_settings', []);
    if (!is_array($existing)) {
      $existing = [];
    }

    if (!is_array($input)) {
      $input = [];
    }

    $input = map_deep($input, 'wp_unslash');

    if (!Zippio_License::can_use_places()) {
      return [
        'enabled' => false,
        'country' => self::sanitize_country_code($existing['country'] ?? ''),
      ];
    }

    return [
      'enabled' => self::sanitize_boolean($input['enabled'] ?? false),
      'country' => self::sanitize_country_code($input['country'] ?? ($existing['country'] ?? '')),
    ];
  }

  /**
   * @param mixed $input Raw settings input.
   * @return array<string, mixed>
   */
  public static function sanitize_google_recaptcha_settings($input): array {
    $existing = get_option('zippio_google_recaptcha_settings', []);
    if (!is_array($existing)) {
      $existing = [];
    }

    if (!is_array($input)) {
      return [
        'enabled' => false,
        'public_key' => sanitize_text_field((string) ($existing['public_key'] ?? '')),
        'secret_key' => is_string($existing['secret_key'] ?? null) ? $existing['secret_key'] : '',
      ];
    }

    $input = map_deep($input, 'wp_unslash');

    $secret_key = self::sanitize_and_encrypt_secret((string) ($input['secret_key'] ?? ''));
    if ($secret_key === '' && !empty($existing['secret_key']) && is_string($existing['secret_key'])) {
      $secret_key = $existing['secret_key'];
    }

    return [
      'enabled' => self::sanitize_boolean($input['enabled'] ?? false),
      'public_key' => sanitize_text_field((string) ($input['public_key'] ?? '')),
      'secret_key' => $secret_key,
    ];
  }

  private static function sanitize_boolean(mixed $value): bool {
    return (bool) rest_sanitize_boolean($value);
  }

  private static function sanitize_smtp_encryption(mixed $value): string {
    $encryption = sanitize_text_field((string) $value);

    return in_array($encryption, ['ssl', 'tls'], true) ? $encryption : 'ssl';
  }

  private static function sanitize_country_code(mixed $value): string {
    $country = strtoupper(sanitize_text_field((string) $value));

    if ($country === '') {
      return '';
    }

    return preg_match('/^[A-Z]{2}$/', $country) === 1 ? $country : '';
  }

  /**
   * Trim secrets and strip tags/newlines without HTML-encoding stored values.
   */
  private static function sanitize_secret(string $value): string {
    $value = wp_strip_all_tags($value);
    $value = preg_replace('/[\r\n]/', '', $value);

    return trim($value);
  }

  private static function sanitize_and_encrypt_secret(string $value): string {
    $value = self::sanitize_secret($value);
    if ($value === '') {
      return '';
    }

    return Zippio_Secrets::encrypt($value);
  }
}
