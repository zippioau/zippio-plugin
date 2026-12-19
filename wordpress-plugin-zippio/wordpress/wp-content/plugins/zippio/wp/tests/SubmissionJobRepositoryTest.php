<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Submission_Job_Repository;

/**
 * @covers \Zippio_Submission_Job_Repository
 */
final class SubmissionJobRepositoryTest extends TestCase {
  private Zippio_Submission_Job_Repository $repository;

  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_submission_jobs();
    $this->repository = new Zippio_Submission_Job_Repository();
  }

  protected function tearDown(): void {
    zippio_test_reset_submission_jobs();
    parent::tearDown();
  }

  public function test_create_and_find_by_job_id_round_trip(): void {
    $id = $this->repository->create(
      'job-123',
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      7,
      ['first' => 'Jane'],
      3,
      '2026-08-23 10:00:00',
    );

    $this->assertIsInt($id);

    $job = $this->repository->find_by_job_id('job-123');
    $this->assertNotNull($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_PENDING, $job['status']);
    $this->assertSame(7, $job['form_id']);
    $this->assertSame('{"first":"Jane"}', $job['payload']);
  }

  public function test_find_due_pending_returns_jobs_before_deadline(): void {
    $this->repository->create('due', Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN, 1, [], 3, '2026-08-23 09:00:00');
    $this->repository->create('future', Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN, 1, [], 3, '2026-08-23 12:00:00');

    $due = $this->repository->find_due_pending('2026-08-23 10:00:00');

    $this->assertCount(1, $due);
    $this->assertSame('due', $due[0]['job_id']);
  }

  public function test_count_by_status_returns_matching_jobs(): void {
    $this->repository->create('pending-1', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 10:00:00');
    $this->repository->create('pending-2', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 10:00:00');

    $this->assertSame(2, $this->repository->count_by_status(Zippio_Submission_Job_Repository::STATUS_PENDING));
  }

  public function test_find_by_status_returns_only_matching_rows(): void {
    $this->repository->create('dead-1', Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN, 1, [], 3, '2026-08-23 10:00:00');
    $this->repository->create('pending-1', Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN, 1, [], 3, '2026-08-23 10:00:00');
    $this->repository->update_by_job_id('dead-1', [
      'status' => Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER,
    ]);

    $dead = $this->repository->find_by_status(Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER);

    $this->assertCount(1, $dead);
    $this->assertSame('dead-1', $dead[0]['job_id']);
  }

  public function test_update_by_job_id_changes_allowed_fields(): void {
    $this->repository->create('job-update', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 10:00:00');

    $this->assertTrue($this->repository->update_by_job_id('job-update', [
      'status' => Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER,
      'attempts' => 2,
      'last_error' => 'timeout',
    ]));

    $job = $this->repository->find_by_job_id('job-update');
    $this->assertNotNull($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER, $job['status']);
    $this->assertSame(2, $job['attempts']);
    $this->assertSame('timeout', $job['last_error']);
  }

  public function test_delete_by_job_id_removes_job(): void {
    $this->repository->create('job-delete', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 10:00:00');

    $this->assertTrue($this->repository->delete_by_job_id('job-delete'));
    $this->assertNull($this->repository->find_by_job_id('job-delete'));
  }

  public function test_status_constants_match_expected_values(): void {
    $this->assertSame('sent', Zippio_Submission_Job_Repository::STATUS_SENT);
    $this->assertSame('failed', Zippio_Submission_Job_Repository::STATUS_FAILED);
    $this->assertSame('processing', Zippio_Submission_Job_Repository::STATUS_PROCESSING);
  }

  public function test_try_claim_for_processing_claims_pending_job_once(): void {
    $this->repository->create('claim-once', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 09:00:00');
    $now = '2026-08-23 10:00:00';

    $this->assertTrue($this->repository->try_claim_for_processing('claim-once', $now));
    $this->assertFalse($this->repository->try_claim_for_processing('claim-once', $now));

    $job = $this->repository->find_by_job_id('claim-once');
    $this->assertNotNull($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_PROCESSING, $job['status']);
  }

  public function test_try_claim_for_processing_skips_future_next_run_at(): void {
    $this->repository->create('claim-future', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 12:00:00');

    $this->assertFalse($this->repository->try_claim_for_processing('claim-future', '2026-08-23 10:00:00'));
  }

  public function test_mark_sent_updates_status(): void {
    $this->repository->create('job-sent', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 10:00:00');

    $this->assertTrue($this->repository->mark_sent('job-sent'));

    $job = $this->repository->find_by_job_id('job-sent');
    $this->assertNotNull($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
    $this->assertSame(1, $this->repository->count_by_status(Zippio_Submission_Job_Repository::STATUS_SENT));
  }

  public function test_mark_sent_returns_false_for_unknown_job_id(): void {
    $this->assertFalse($this->repository->mark_sent('missing-job'));
  }

  public function test_mark_sent_preserves_other_fields(): void {
    $this->repository->create('job-preserve', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 5, ['x' => 1], 3, '2026-08-23 10:00:00');
    $this->repository->update_by_job_id('job-preserve', [
      'attempts' => 2,
      'last_error' => 'transient timeout',
      'next_run_at' => '2026-08-23 11:00:00',
    ]);

    $this->assertTrue($this->repository->mark_sent('job-preserve'));

    $job = $this->repository->find_by_job_id('job-preserve');
    $this->assertNotNull($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
    $this->assertSame(2, $job['attempts']);
    $this->assertSame('transient timeout', $job['last_error']);
    $this->assertSame('2026-08-23 11:00:00', $job['next_run_at']);
    $this->assertSame(5, $job['form_id']);
    $this->assertSame('{"x":1}', $job['payload']);
  }

  public function test_mark_sent_is_idempotent(): void {
    $this->repository->create('job-idempotent', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 10:00:00');

    $this->assertTrue($this->repository->mark_sent('job-idempotent'));
    $this->assertTrue($this->repository->mark_sent('job-idempotent'));

    $job = $this->repository->find_by_job_id('job-idempotent');
    $this->assertNotNull($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
  }

  public function test_find_retryable_returns_pending_and_failed_due_jobs(): void {
    $this->repository->create('pending-due', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 09:00:00');
    $this->repository->create('failed-due', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 09:30:00');
    $this->repository->create('pending-future', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 12:00:00');
    $this->repository->create('sent-due', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 09:00:00');

    $this->repository->mark_sent('sent-due');
    $this->repository->update_by_job_id('failed-due', [
      'status' => Zippio_Submission_Job_Repository::STATUS_FAILED,
    ]);

    $retryable = $this->repository->find_retryable('2026-08-23 10:00:00');

    $this->assertCount(2, $retryable);
    $this->assertSame(['pending-due', 'failed-due'], array_column($retryable, 'job_id'));
  }

  public function test_find_retryable_returns_only_pending_due_jobs_when_none_failed(): void {
    $this->repository->create('pending-a', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 09:00:00');
    $this->repository->create('pending-b', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 09:30:00');

    $retryable = $this->repository->find_retryable('2026-08-23 10:00:00');

    $this->assertCount(2, $retryable);
    $this->assertSame(
      [Zippio_Submission_Job_Repository::STATUS_PENDING, Zippio_Submission_Job_Repository::STATUS_PENDING],
      array_column($retryable, 'status'),
    );
  }

  public function test_find_retryable_returns_only_failed_due_jobs_when_none_pending(): void {
    $this->repository->create('failed-a', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 09:00:00');
    $this->repository->create('failed-b', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 09:30:00');
    $this->repository->update_by_job_id('failed-a', [
      'status' => Zippio_Submission_Job_Repository::STATUS_FAILED,
    ]);
    $this->repository->update_by_job_id('failed-b', [
      'status' => Zippio_Submission_Job_Repository::STATUS_FAILED,
    ]);

    $retryable = $this->repository->find_retryable('2026-08-23 10:00:00');

    $this->assertCount(2, $retryable);
    $this->assertSame(
      [Zippio_Submission_Job_Repository::STATUS_FAILED, Zippio_Submission_Job_Repository::STATUS_FAILED],
      array_column($retryable, 'status'),
    );
    $this->assertSame(['failed-a', 'failed-b'], array_column($retryable, 'job_id'));
  }

  public function test_find_retryable_excludes_sent_dead_letter_and_future_jobs(): void {
    $this->repository->create('pending-due', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 09:00:00');
    $this->repository->create('pending-future', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 12:00:00');
    $this->repository->create('failed-future', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 12:00:00');
    $this->repository->create('sent-due', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 09:00:00');
    $this->repository->create('dead-letter-due', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 09:00:00');

    $this->repository->mark_sent('sent-due');
    $this->repository->update_by_job_id('failed-future', [
      'status' => Zippio_Submission_Job_Repository::STATUS_FAILED,
    ]);
    $this->repository->update_by_job_id('dead-letter-due', [
      'status' => Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER,
    ]);

    $retryable = $this->repository->find_retryable('2026-08-23 10:00:00');

    $this->assertCount(1, $retryable);
    $this->assertSame('pending-due', $retryable[0]['job_id']);
  }

  public function test_find_retryable_orders_by_next_run_at_ascending(): void {
    $this->repository->create('later', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 09:30:00');
    $this->repository->create('earlier', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 09:00:00');
    $this->repository->update_by_job_id('later', [
      'status' => Zippio_Submission_Job_Repository::STATUS_FAILED,
    ]);

    $retryable = $this->repository->find_retryable('2026-08-23 10:00:00');

    $this->assertSame(['earlier', 'later'], array_column($retryable, 'job_id'));
  }

  public function test_find_retryable_respects_limit(): void {
    $this->repository->create('job-1', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 09:00:00');
    $this->repository->create('job-2', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 09:10:00');
    $this->repository->create('job-3', Zippio_Submission_Job_Repository::TYPE_SERVICEM8, 1, [], 3, '2026-08-23 09:20:00');

    $retryable = $this->repository->find_retryable('2026-08-23 10:00:00', 2);

    $this->assertCount(2, $retryable);
    $this->assertSame(['job-1', 'job-2'], array_column($retryable, 'job_id'));
  }
}
