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

  /**
   * @return list<int>
   */
  public static function versions_to_run(int $installed, int $target): array {
    if ($installed >= $target) {
      return [];
    }

    $versions = [];
    for ($version = $installed + 1; $version <= $target; $version++) {
      $versions[] = $version;
    }

    return $versions;
  }

  public static function maybe_upgrade(): void {
    $installedVersion = (int) get_option(Zippio_DB_Schema::DB_VERSION_OPTION, 0);
    $steps = self::versions_to_run(
      $installedVersion,
      Zippio_DB_Schema::CURRENT_VERSION,
    );

    if ($steps === []) {
      return;
    }

    foreach ($steps as $step) {
      self::run_step($step);
    }

    update_option(Zippio_DB_Schema::DB_VERSION_OPTION, Zippio_DB_Schema::CURRENT_VERSION);
  }

  private static function run_step(int $step): void {
    if ($step === 1) {
      Zippio_DB_Schema::install_tables();
    }
  }
}