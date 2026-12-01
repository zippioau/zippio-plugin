<?php

defined('ABSPATH') || exit;

/**
 * Migration 1: create baseline plugin tables.
 */
function zippio_migration_001_baseline_tables(): void {
  Zippio_DB_Schema::install_baseline_tables();
}
