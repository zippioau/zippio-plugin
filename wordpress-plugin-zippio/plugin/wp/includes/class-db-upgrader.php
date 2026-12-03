<?php

defined('ABSPATH') || exit;

/**
 * Runs idempotent database migrations when the stored version lags behind.
 */
class Zippio_DB_Upgrader {
  public static function register(): void {
    if (function_exists('did_action') && did_action('plugins_loaded')) {
      self::maybe_upgrade();

      return;
    }

    add_action('plugins_loaded', [self::class, 'maybe_upgrade'], 5);
  }

  public static function maybe_upgrade(): void {
    Zippio_Places_Migration::maybe_migrate();

    $installedVersion = (int) get_option(Zippio_DB_Schema::DB_VERSION_OPTION, 0);

    if ($installedVersion >= 1) {
      return;
    }

    Zippio_DB_Schema::install_tables();
    update_option(Zippio_DB_Schema::DB_VERSION_OPTION, Zippio_DB_Schema::CURRENT_VERSION);
  }
}