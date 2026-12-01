<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Legacy address autocomplete settings cleanup and option rename.
 */
class Zippio_Places_Migration {
  private const LEGACY_OPTION = 'zippio_google_places_settings';

  private const OPTION = 'zippio_places_settings';

  /**
   * Whether stored settings still use the legacy option name or contain a legacy API key.
   */
  public static function has_legacy_data(): bool {
    return self::has_legacy_option() || self::has_legacy_api_key();
  }

  public static function has_legacy_option(): bool {
    return get_option(self::LEGACY_OPTION, false) !== false;
  }

  /**
   * Whether stored settings still contain a legacy API key field.
   */
  public static function has_legacy_api_key(): bool {
    $settings = self::get_current_settings();
    if ($settings === null) {
      return false;
    }

    return array_key_exists('api_key', $settings);
  }

  /**
   * Idempotent upgrade hook: rename option and strip legacy api_key when present.
   */
  public static function maybe_migrate(): void {
    self::migrate_option_name();
    self::clear_legacy_api_key();
  }

  /**
   * Move settings from the legacy option name to zippio_places_settings.
   */
  public static function migrate_option_name(): bool {
    $legacy = get_option(self::LEGACY_OPTION, false);
    if ($legacy === false) {
      return true;
    }

    $current = get_option(self::OPTION, false);
    if ($current === false && is_array($legacy)) {
      $settings = $legacy;
      unset($settings['api_key']);
      update_option(self::OPTION, $settings);
    }

    return delete_option(self::LEGACY_OPTION);
  }

  /**
   * Remove the legacy api_key field from address autocomplete settings.
   */
  public static function clear_legacy_api_key(): bool {
    $settings = self::get_current_settings();
    if ($settings === null || !array_key_exists('api_key', $settings)) {
      return true;
    }

    unset($settings['api_key']);

    return update_option(self::OPTION, $settings);
  }

  /**
   * @return array<string, mixed>|null
   */
  private static function get_current_settings(): ?array {
    $settings = get_option(self::OPTION, []);
    if (!is_array($settings)) {
      return null;
    }

    return $settings;
  }
}
