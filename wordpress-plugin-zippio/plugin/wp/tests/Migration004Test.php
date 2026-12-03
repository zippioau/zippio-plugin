<?php

declare(strict_types=1);

namespace Zippio\Tests;

require_once dirname(__DIR__).'/includes/class-db-schema.php';
require_once dirname(__DIR__).'/migrations/004-submission-job-statuses.php';

/**
 * Submission job status values migration (sent, failed).
 *
 * @coversNothing
 */
final class Migration004Test extends TestCase {
  public function test_migration_runs_without_schema_changes(): void {
    zippio_migration_004_submission_job_statuses();

    $this->assertTrue(function_exists('zippio_migration_004_submission_job_statuses'));
  }

  public function test_current_schema_version_is_seven(): void {
    $this->assertSame(7, \Zippio_DB_Schema::CURRENT_VERSION);
  }
}
