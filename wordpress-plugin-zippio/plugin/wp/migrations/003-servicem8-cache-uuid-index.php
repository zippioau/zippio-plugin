<?php

defined('ABSPATH') || exit;

/**
 * Migration 3: unique index on ServiceM8 cache table uuid columns for upsert writes.
 */
function zippio_migration_003_servicem8_cache_uuid_index(): void {
  global $wpdb;

  $tables = [
    $wpdb->prefix.'zippio_servicem8_job_staffs',
    $wpdb->prefix.'zippio_servicem8_job_categories',
  ];

  foreach ($tables as $table) {
    if (Zippio_DB_Schema::table_has_index($table, 'uuid')) {
      continue;
    }

    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from trusted prefix.
    $wpdb->query("ALTER TABLE `{$table}` ADD UNIQUE KEY uuid (uuid)");
  }
}
