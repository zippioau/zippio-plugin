<?php

defined('ABSPATH') || exit;

/**
 * Migration 7: local slot holds for same-site double-booking prevention.
 */
function zippio_migration_007_slot_holds_table(): void {
  Zippio_DB_Schema::install_slot_holds_table();
}