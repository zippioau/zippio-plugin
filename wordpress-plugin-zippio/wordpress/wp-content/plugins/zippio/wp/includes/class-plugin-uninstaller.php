<?php

defined('ABSPATH') || exit;

/**
 * Plugin uninstall cleanup via Freemius after_uninstall hook.
 */
class Zippio_Plugin_Uninstaller {
  public static function register_hook(): void {
    add_action('zippio_fs_loaded', [self::class, 'register_freemius_hook']);
  }

  public static function register_freemius_hook(): void {
    $fs = zippio_fs();

    if (!is_object($fs) || !method_exists($fs, 'add_action')) {
      return;
    }

    $fs->add_action('after_uninstall', [self::class, 'uninstall']);
  }

  public static function uninstall(): void {
    global $wpdb;

    $tables = [
      $wpdb->prefix.'zippio_forms',
      $wpdb->prefix.'zippio_servicem8_job_staffs',
      $wpdb->prefix.'zippio_servicem8_job_categories',
      $wpdb->prefix.'zippio_submission_jobs',
      $wpdb->prefix.'zippio_slot_holds',
    ];

    foreach ($tables as $table) {
      // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from trusted prefix.
      $wpdb->query("DROP TABLE IF EXISTS `{$table}`");
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
    $wpdb->query(
      $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        'zippio_%'
      )
    );

    $transient_patterns = [
      '_transient_zippio_rl_%',
      '_transient_timeout_zippio_rl_%',
      '_transient_zippio_form_validation_error_%',
      '_transient_timeout_zippio_form_validation_error_%',
      '_transient_zippio_sm8_job_%',
      '_transient_timeout_zippio_sm8_job_%',
    ];

    foreach ($transient_patterns as $pattern) {
      // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
      $wpdb->query(
        $wpdb->prepare(
          "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
          $pattern
        )
      );
    }

    $upload_dir = wp_upload_dir();

    if (empty($upload_dir['error'])) {
      $temp_dir = trailingslashit($upload_dir['basedir']).'zippio-temp';
      self::remove_temp_upload_directory($temp_dir);
    }
  }

  private static function remove_temp_upload_directory(string $temp_dir): void {
    if (!is_dir($temp_dir)) {
      return;
    }

    $items = scandir($temp_dir);
    if (!is_array($items)) {
      return;
    }

    foreach ($items as $item) {
      if ($item === '.' || $item === '..') {
        continue;
      }

      $path = $temp_dir.'/'.$item;
      if (is_dir($path)) {
        self::remove_temp_upload_directory($path);
      } elseif (is_file($path)) {
        wp_delete_file($path);
      }
    }

    rmdir($temp_dir);
  }
}
