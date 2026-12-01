<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Legacy ServiceM8 API key detection and cleanup after OAuth connect.
 */
class Zippio_ServiceM8_OAuth_Migration {
  /**
   * Whether stored ServiceM8 settings still contain a legacy API key.
   */
  public static function has_legacy_api_key(): bool {
    $settings = get_option('zippio_servicem8_settings', []);
    if (!is_array($settings)) {
      return false;
    }

    $stored = isset($settings['api_key']) ? (string) $settings['api_key'] : '';
    if ($stored === '') {
      return false;
    }

    return Zippio_Secrets::decrypt($stored) !== '';
  }

  /**
   * Whether admins should see the legacy-to-OAuth migration notice.
   */
  public static function needs_migration_notice(): bool {
    if (!Zippio_License::can_use_servicem8()) {
      return false;
    }

    if (!self::has_legacy_api_key()) {
      return false;
    }

    return !(new Zippio_ServiceM8_OAuth_Tokens())->is_connected();
  }

  /**
   * Remove the legacy api_key field from ServiceM8 settings after OAuth connect.
   */
  public static function clear_legacy_api_key(): bool {
    $settings = get_option('zippio_servicem8_settings', []);
    if (!is_array($settings) || !array_key_exists('api_key', $settings)) {
      return true;
    }

    unset($settings['api_key']);

    return update_option('zippio_servicem8_settings', $settings);
  }
}
