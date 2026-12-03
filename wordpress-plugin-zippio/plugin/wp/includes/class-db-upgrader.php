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
    require_once ZIPPIO_PLUGIN_DIR.'migrations/006-technical-slug-rename.php';
    zippio_migrate_legacy_crm_connect_database_artifacts();

    Zippio_Places_Migration::maybe_migrate();

    $installedVersion = (int) get_option(Zippio_DB_Schema::DB_VERSION_OPTION, 0);
    $targetVersion = Zippio_DB_Schema::CURRENT_VERSION;

    if ($installedVersion >= $targetVersion) {
      return;
    }

    self::run_migrations($installedVersion, $targetVersion);
    update_option(Zippio_DB_Schema::DB_VERSION_OPTION, $targetVersion);
  }

  private static function run_migrations(int $fromVersion, int $toVersion): void {
    foreach (self::get_migrations() as $version => $callback) {
      if ($version <= $fromVersion || $version > $toVersion) {
        continue;
      }

      $callback();
    }
  }

  /**
   * @return array<int, callable(): void>
   */
  private static function get_migrations(): array {
    return [
      1 => static function (): void {
        require_once ZIPPIO_PLUGIN_DIR.'migrations/001-baseline-tables.php';
        zippio_migration_001_baseline_tables();
      },
      2 => static function (): void {
        require_once ZIPPIO_PLUGIN_DIR.'migrations/002-submission-jobs-table.php';
        zippio_migration_002_submission_jobs_table();
      },
      3 => static function (): void {
        require_once ZIPPIO_PLUGIN_DIR.'migrations/003-servicem8-cache-uuid-index.php';
        zippio_migration_003_servicem8_cache_uuid_index();
      },
      4 => static function (): void {
        require_once ZIPPIO_PLUGIN_DIR.'migrations/004-submission-job-statuses.php';
        zippio_migration_004_submission_job_statuses();
      },
      5 => static function (): void {
        require_once ZIPPIO_PLUGIN_DIR.'migrations/005-form-appearance-column.php';
        zippio_migration_005_form_appearance_column();
      },
      6 => static function (): void {
        require_once ZIPPIO_PLUGIN_DIR.'migrations/006-technical-slug-rename.php';
        zippio_migration_006_technical_slug_rename();
      },
      7 => static function (): void {
        require_once ZIPPIO_PLUGIN_DIR.'migrations/007-slot-holds-table.php';
        zippio_migration_007_slot_holds_table();
      },
    ];
  }
}
