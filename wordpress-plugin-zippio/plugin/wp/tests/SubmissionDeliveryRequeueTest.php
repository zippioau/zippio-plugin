<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @covers \Zippio_Submission_Queue::requeue_dead_letter
 * @covers \Zippio_Submission_Queue::requeue_all_dead_letters
 */
final class SubmissionDeliveryRequeueTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();

    zippio_test_reset_submission_jobs();
    zippio_test_reset_options();
    zippio_test_configure_active_license();
    zippio_test_set_option('zippio_email_settings', [
      'to' => 'admin@example.com',
    ]);
    add_filter(
      'zippio_submission_queue_send_email_result',
      static fn (mixed $result): bool => true,
      10,
      1,
    );
  }

  protected function tearDown(): void {
    zippio_test_reset_submission_jobs();
    zippio_test_reset_options();
    unset($GLOBALS['zippio_test_filters']['zippio_submission_queue_send_email_result']);
    parent::tearDown();
  }

  private function seed_dead_letter_email_job(string $job_id): void {
    zippio_submission_job_repository()->create(
      $job_id,
      \Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN,
      5,
      [
        'data' => ['name' => 'Jane Doe'],
        'form' => [
          'email' => ['enabled' => true, 'subject' => 'Hi', 'message' => 'Hello'],
        ],
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s'),
    );

    zippio_submission_job_repository()->update_by_job_id($job_id, [
      'status' => \Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER,
      'attempts' => 3,
      'last_error' => 'timeout',
    ]);
  }

  public function test_requeue_dead_letter_resets_job_and_marks_sent_when_delivery_succeeds(): void {
    $this->seed_dead_letter_email_job('retry-email-1');

    $this->assertTrue(\Zippio_Submission_Queue::requeue_dead_letter('retry-email-1'));

    $job = zippio_submission_job_repository()->find_by_job_id('retry-email-1');
    $this->assertIsArray($job);
    $this->assertSame(\Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
    $this->assertSame(0, \Zippio_Submission_Queue::get_dead_letter_count());
  }

  public function test_requeue_dead_letter_rejects_non_dead_letter_job(): void {
    zippio_submission_job_repository()->create(
      'pending-only',
      \Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN,
      1,
      [],
      3,
      gmdate('Y-m-d H:i:s'),
    );

    $this->assertFalse(\Zippio_Submission_Queue::requeue_dead_letter('pending-only'));
  }

  public function test_requeue_all_dead_letters_processes_each_job(): void {
    $this->seed_dead_letter_email_job('retry-email-a');
    $this->seed_dead_letter_email_job('retry-email-b');

    $requeued = \Zippio_Submission_Queue::requeue_all_dead_letters();

    $this->assertSame(2, $requeued);
    $this->assertSame(0, \Zippio_Submission_Queue::get_dead_letter_count());
  }
}