<?php

defined('ABSPATH') || exit;

/**
 * Migration 4: extend submission job status values (sent, failed).
 *
 * No schema change required — status column is varchar(32). New values:
 * - sent: delivered successfully (row retained for audit)
 * - failed: delivery failed, eligible for hourly retry when attempts < max_attempts
 *
 * Existing values unchanged: pending, dead_letter.
 */
function zippio_migration_004_submission_job_statuses(): void {
  // Intentionally no-op: status values are application-level.
}
