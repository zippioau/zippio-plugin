<?php

defined('ABSPATH') || exit;

/**
 * Migration 6: rename legacy crm_connect_* tables and options to zippio_*.
 */
function zippio_migration_006_technical_slug_rename(): void {
  zippio_migrate_legacy_crm_connect_database_artifacts();
}

/**
 * Idempotent upgrade path for sites that installed the plugin before the Zippio slug migration.
 */
function zippio_migrate_legacy_crm_connect_database_artifacts(): void {
  global $wpdb;

  $legacy_table_suffixes = [
    'crm_connect_forms' => 'zippio_forms',
    'crm_connect_servicem8_job_staffs' => 'zippio_servicem8_job_staffs',
    'crm_connect_servicem8_job_categories' => 'zippio_servicem8_job_categories',
    'crm_connect_submission_jobs' => 'zippio_submission_jobs',
  ];

  foreach ($legacy_table_suffixes as $legacy_suffix => $new_suffix) {
    $legacy_table = $wpdb->prefix.$legacy_suffix;
    $new_table = $wpdb->prefix.$new_suffix;

    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names from trusted prefix + fixed suffix.
    $legacy_exists = $wpdb->get_var("SHOW TABLES LIKE '{$legacy_table}'");
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $new_exists = $wpdb->get_var("SHOW TABLES LIKE '{$new_table}'");

    if ($legacy_exists !== $legacy_table || $new_exists === $new_table) {
      continue;
    }

    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $wpdb->query("RENAME TABLE `{$legacy_table}` TO `{$new_table}`");
  }

  $option_patterns = [
    'crm_connect_%',
    '_transient_crm_connect_%',
    '_transient_timeout_crm_connect_%',
  ];

  foreach ($option_patterns as $pattern) {
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $rows = $wpdb->get_results(
      $wpdb->prepare(
        "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s",
        $pattern
      ),
      ARRAY_A
    );

    if (!is_array($rows)) {
      continue;
    }

    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }

      $option_name = $row['option_name'] ?? '';
      if (!is_string($option_name) || $option_name === '') {
        continue;
      }

      $new_name = zippio_map_legacy_option_name($option_name);
      if ($new_name === $option_name) {
        continue;
      }

      if (get_option($new_name, null) !== null) {
        delete_option($option_name);

        continue;
      }

      $value = maybe_unserialize($row['option_value'] ?? '');
      update_option($new_name, $value);
      delete_option($option_name);
    }
  }
}

/**
 * Map a legacy crm_connect_* option or transient name to its zippio_* equivalent.
 */
function zippio_map_legacy_option_name(string $option_name): string {
  if (str_starts_with($option_name, '_transient_timeout_crm_connect_')) {
    return '_transient_timeout_zippio_'.substr($option_name, strlen('_transient_timeout_crm_connect_'));
  }

  if (str_starts_with($option_name, '_transient_crm_connect_')) {
    return '_transient_zippio_'.substr($option_name, strlen('_transient_crm_connect_'));
  }

  if (str_starts_with($option_name, 'crm_connect_')) {
    return 'zippio_'.substr($option_name, strlen('crm_connect_'));
  }

  return $option_name;
}
