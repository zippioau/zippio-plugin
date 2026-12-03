<?php

defined('ABSPATH') || exit;

/**
 * Shared database schema definitions for install and upgrade paths.
 */
class Zippio_DB_Schema {
  public const DB_VERSION_OPTION = 'zippio_db_version';

  public const CURRENT_VERSION = 7;

  public static function install_tables(): void {
    self::install_baseline_tables();
    self::install_submission_jobs_table();
    self::install_slot_holds_table();
  }

  public static function install_baseline_tables(): void {
    if (!function_exists('dbDelta')) {
      require_once ABSPATH.'wp-admin/includes/upgrade.php';
    }

    global $wpdb;

    $charsetCollate = $wpdb->get_charset_collate();

    foreach (self::get_baseline_table_definitions($charsetCollate) as $sql) {
      dbDelta($sql);
    }
  }

  public static function table_has_index(string $table, string $key_name): bool {
    global $wpdb;

    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from trusted prefix.
    $indexes = $wpdb->get_results(
      $wpdb->prepare(
        "SHOW INDEX FROM `{$table}` WHERE Key_name = %s",
        $key_name
      ),
      ARRAY_A
    );

    return !empty($indexes);
  }

  public static function table_has_column(string $table, string $column): bool {
    global $wpdb;

    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from trusted prefix.
    $columns = $wpdb->get_results(
      $wpdb->prepare(
        "SHOW COLUMNS FROM `{$table}` LIKE %s",
        $column
      ),
      ARRAY_A
    );

    return !empty($columns);
  }

  public static function install_submission_jobs_table(): void {
    if (!function_exists('dbDelta')) {
      require_once ABSPATH.'wp-admin/includes/upgrade.php';
    }

    global $wpdb;

    $charsetCollate = $wpdb->get_charset_collate();

    foreach (self::get_submission_jobs_table_definitions($charsetCollate) as $sql) {
      dbDelta($sql);
    }
  }

  public static function install_slot_holds_table(): void {
    if (!function_exists('dbDelta')) {
      require_once ABSPATH.'wp-admin/includes/upgrade.php';
    }

    global $wpdb;

    $charsetCollate = $wpdb->get_charset_collate();

    foreach (self::get_slot_holds_table_definitions($charsetCollate) as $sql) {
      dbDelta($sql);
    }
  }

  /**
   * @return list<string>
   */
  /**
   * @return list<string>
   */
  public static function get_table_definitions(string $charsetCollate): array {
    return array_merge(
      self::get_baseline_table_definitions($charsetCollate),
      self::get_submission_jobs_table_definitions($charsetCollate),
      self::get_slot_holds_table_definitions($charsetCollate),
    );
  }

  /**
   * @return list<string>
   */
  public static function get_baseline_table_definitions(string $charsetCollate): array {
    global $wpdb;

    $formsTable = $wpdb->prefix.'zippio_forms';
    $staffsTable = $wpdb->prefix.'zippio_servicem8_job_staffs';
    $categoriesTable = $wpdb->prefix.'zippio_servicem8_job_categories';

    return [
      "CREATE TABLE $formsTable (
      id mediumint(9) NOT NULL AUTO_INCREMENT,
      name varchar(255) NOT NULL,
      fields longtext NOT NULL,
      customer_email longtext NOT NULL,
      email longtext NOT NULL,
      servicem8 longtext NOT NULL,
      appearance longtext NULL,
      created_at datetime DEFAULT CURRENT_TIMESTAMP,
      updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id)
    ) $charsetCollate;",
      "CREATE TABLE $staffsTable (
      id mediumint(9) NOT NULL AUTO_INCREMENT,
      uuid varchar(255) NOT NULL,
      first varchar(255) NOT NULL,
      last varchar(255) NOT NULL,
      PRIMARY KEY (id),
      UNIQUE KEY uuid (uuid)
    ) $charsetCollate;",
      "CREATE TABLE $categoriesTable (
      id mediumint(9) NOT NULL AUTO_INCREMENT,
      uuid varchar(255) NOT NULL,
      name varchar(255) NOT NULL,
      PRIMARY KEY (id),
      UNIQUE KEY uuid (uuid)
    ) $charsetCollate;",
    ];
  }

  /**
   * @return list<string>
   */
  public static function get_submission_jobs_table_definitions(string $charsetCollate): array {
    global $wpdb;

    $jobsTable = $wpdb->prefix.'zippio_submission_jobs';

    return [
      "CREATE TABLE $jobsTable (
      id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
      job_id varchar(36) NOT NULL,
      type varchar(32) NOT NULL DEFAULT 'servicem8',
      form_id mediumint(9) NOT NULL DEFAULT 0,
      payload longtext NOT NULL,
      status varchar(32) NOT NULL DEFAULT 'pending',
      attempts tinyint(3) unsigned NOT NULL DEFAULT 0,
      max_attempts tinyint(3) unsigned NOT NULL DEFAULT 3,
      next_run_at datetime NOT NULL,
      last_error text NULL,
      created_at datetime DEFAULT CURRENT_TIMESTAMP,
      updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY job_id (job_id),
      KEY status_next_run (status, next_run_at)
    ) $charsetCollate;",
    ];
  }

  /**
   * @return list<string>
   */
  public static function get_slot_holds_table_definitions(string $charsetCollate): array {
    global $wpdb;

    $holdsTable = $wpdb->prefix.'zippio_slot_holds';

    return [
      "CREATE TABLE $holdsTable (
      id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
      staff_uuid varchar(255) NOT NULL,
      slot_start datetime NOT NULL,
      submission_job_id varchar(36) NOT NULL,
      created_at datetime DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY  (id),
      UNIQUE KEY staff_uuid_slot_start (staff_uuid, slot_start),
      KEY submission_job_id (submission_job_id)
    ) ENGINE=InnoDB $charsetCollate;",
    ];
  }
}
