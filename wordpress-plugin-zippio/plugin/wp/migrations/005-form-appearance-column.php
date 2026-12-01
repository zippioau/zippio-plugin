<?php

defined('ABSPATH') || exit;

/**
 * Migration 5: per-form appearance JSON column and global defaults option.
 */
function zippio_migration_005_form_appearance_column(): void {
  global $wpdb;

  $table = $wpdb->prefix.'zippio_forms';

  if (!Zippio_DB_Schema::table_has_column($table, 'appearance')) {
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from trusted prefix.
    $wpdb->query("ALTER TABLE `{$table}` ADD COLUMN appearance longtext NULL AFTER servicem8");
  }

  if (get_option(Zippio_Form_Appearance::OPTION_DEFAULTS, false) === false) {
    add_option(
      Zippio_Form_Appearance::OPTION_DEFAULTS,
      Zippio_Form_Appearance::get_defaults(),
      '',
      false,
    );
  }
}
