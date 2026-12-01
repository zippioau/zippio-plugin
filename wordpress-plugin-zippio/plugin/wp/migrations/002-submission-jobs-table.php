<?php

defined('ABSPATH') || exit;

/**
 * Migration 2: submission job queue table for persisted CRM sync retries.
 */
function zippio_migration_002_submission_jobs_table(): void {
  Zippio_DB_Schema::install_submission_jobs_table();
}
