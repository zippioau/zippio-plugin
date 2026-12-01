<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Submission_Job_Repository;
use Zippio_Submission_Processor;

/**
 * @covers \Zippio_Submission_Processor
 */
class SubmissionProcessorTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_transients();
    zippio_test_reset_filters();
    zippio_test_reset_actions();
    zippio_test_reset_scheduled_events();
    zippio_test_reset_json_responses();
    zippio_test_reset_wp_die();
    zippio_test_reset_submission_jobs();
    zippio_test_reset_wp_mail();
    unset($_POST['job_id'], $_POST['token']);
  }

  protected function tearDown(): void {
    zippio_test_reset_transients();
    zippio_test_reset_filters();
    zippio_test_reset_actions();
    zippio_test_reset_scheduled_events();
    zippio_test_reset_json_responses();
    zippio_test_reset_wp_die();
    zippio_test_reset_submission_jobs();
    zippio_test_reset_wp_mail();
    unset($_POST['job_id'], $_POST['token']);
    parent::tearDown();
  }

  /**
   * @return array<string, mixed>
   */
  private function sample_form(): array {
    return [
      'email' => ['enabled' => true, 'to' => 'admin@example.com'],
    ];
  }

  /**
   * @return array{job_id: string, created_at: int}
   */
  private function seed_pending_email_admin_job(): array {
    $job_id = 'processor-test-job';
    $created_at = 1_700_000_000;
    $payload = [
      'data' => ['name' => 'Jane Doe', 'email' => 'jane@example.com'],
      'form' => $this->sample_form(),
      'created_at' => $created_at,
    ];

    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN,
      1,
      $payload,
      3,
      gmdate('Y-m-d H:i:s', $created_at),
    );

    return [
      'job_id' => $job_id,
      'created_at' => $created_at,
    ];
  }

  private function invoke_processor(): void {
    Zippio_Submission_Processor::handle_process_submission();
  }

  private function expect_json_error(int $expected_status): void {
    try {
      $this->invoke_processor();
      $this->fail('Expected wp_send_json_error to be called.');
    } catch (\RuntimeException $exception) {
      $this->assertSame('wp_send_json_error called in unit test', $exception->getMessage());
    }

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertFalse($response['success']);
    $this->assertSame($expected_status, $response['status_code']);
  }

  private function expect_success_response(): void {
    try {
      $this->invoke_processor();
      $this->fail('Expected wp_die to be called.');
    } catch (\RuntimeException $exception) {
      $this->assertSame('wp_die called in unit test: ', $exception->getMessage());
    }

    $response = zippio_test_get_last_wp_die();
    $this->assertNotNull($response);
    $this->assertSame(204, $response['response']);
  }

  public function test_register_registers_process_submission_ajax_hooks(): void {
    Zippio_Submission_Processor::register();

    $hooks = $GLOBALS['zippio_test_action_hooks'] ?? [];

    $this->assertArrayHasKey('wp_ajax_zippio_process_submission', $hooks);
    $this->assertArrayHasKey('wp_ajax_nopriv_zippio_process_submission', $hooks);
  }

  public function test_rejects_missing_job_id(): void {
    $_POST['token'] = 'any-token';

    $this->expect_json_error(403);
  }

  public function test_rejects_empty_job_id(): void {
    $_POST['job_id'] = '';
    $_POST['token'] = 'any-token';

    $this->expect_json_error(403);
  }

  public function test_rejects_missing_token(): void {
    $seed = $this->seed_pending_email_admin_job();
    $_POST['job_id'] = $seed['job_id'];

    $this->expect_json_error(403);
  }

  public function test_rejects_invalid_token(): void {
    $seed = $this->seed_pending_email_admin_job();
    $_POST['job_id'] = $seed['job_id'];
    $_POST['token'] = 'invalid-token';

    $this->expect_json_error(403);
  }

  public function test_rejects_job_payload_without_created_at(): void {
    $job_id = 'processor-no-created-at';
    $created_at = 1_700_000_010;

    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN,
      1,
      [
        'data' => ['name' => 'Jane Doe', 'email' => 'jane@example.com'],
        'form' => $this->sample_form(),
      ],
      3,
      gmdate('Y-m-d H:i:s', $created_at),
    );

    $_POST['job_id'] = $job_id;
    $_POST['token'] = zippio_submission_async_token($job_id, $created_at);

    $this->expect_json_error(403);
  }

  public function test_accepts_numeric_string_created_at_in_payload(): void {
    add_filter(
      'zippio_submission_queue_send_email_result',
      static fn(mixed $result): bool => true,
      10,
      1,
    );

    $job_id = 'processor-numeric-created-at';
    $created_at = 1_700_000_011;

    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN,
      1,
      [
        'data' => ['name' => 'Jane Doe', 'email' => 'jane@example.com'],
        'form' => $this->sample_form(),
        'created_at' => (string) $created_at,
      ],
      3,
      gmdate('Y-m-d H:i:s', $created_at),
    );

    $_POST['job_id'] = $job_id;
    $_POST['token'] = zippio_submission_async_token($job_id, $created_at);

    $this->expect_success_response();

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
  }

  public function test_returns_404_for_unknown_job_id(): void {
    $_POST['job_id'] = 'missing-job-id';
    $_POST['token'] = zippio_submission_async_token('missing-job-id', 1_700_000_000);

    $this->expect_json_error(404);
  }

  public function test_processes_valid_token_and_completes_job(): void {
    add_filter(
      'zippio_submission_queue_send_email_result',
      static fn(mixed $result): bool => true,
      10,
      1,
    );

    $seed = $this->seed_pending_email_admin_job();
    $_POST['job_id'] = $seed['job_id'];
    $_POST['token'] = zippio_submission_async_token($seed['job_id'], $seed['created_at']);

    $this->expect_success_response();

    $job = zippio_submission_job_repository()->find_by_job_id($seed['job_id']);
    $this->assertIsArray($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
  }

  public function test_processes_valid_token_and_records_failure(): void {
    $GLOBALS['zippio_test_wp_mail_result'] = false;

    $seed = $this->seed_pending_email_admin_job();
    $_POST['job_id'] = $seed['job_id'];
    $_POST['token'] = zippio_submission_async_token($seed['job_id'], $seed['created_at']);

    $this->expect_success_response();

    $job = zippio_submission_job_repository()->find_by_job_id($seed['job_id']);
    $this->assertNotNull($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_FAILED, $job['status']);
    $this->assertSame(1, (int) $job['attempts']);
  }

  public function test_is_idempotent_when_job_already_sent(): void {
    $seed = $this->seed_pending_email_admin_job();
    zippio_submission_job_repository()->update_by_job_id($seed['job_id'], [
      'status' => Zippio_Submission_Job_Repository::STATUS_SENT,
    ]);

    $_POST['job_id'] = $seed['job_id'];
    $_POST['token'] = 'any-token';

    $this->expect_success_response();

    $job = zippio_submission_job_repository()->find_by_job_id($seed['job_id']);
    $this->assertNotNull($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
    $this->assertSame(0, (int) $job['attempts']);
  }

  public function test_is_idempotent_when_job_already_dead_letter(): void {
    $seed = $this->seed_pending_email_admin_job();
    zippio_submission_job_repository()->update_by_job_id($seed['job_id'], [
      'status' => Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER,
    ]);

    $_POST['job_id'] = $seed['job_id'];
    $_POST['token'] = 'any-token';

    $this->expect_success_response();

    $job = zippio_submission_job_repository()->find_by_job_id($seed['job_id']);
    $this->assertNotNull($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER, $job['status']);
    $this->assertSame(0, (int) $job['attempts']);
  }

  public function test_skips_failed_job_when_next_run_at_is_in_future(): void {
    $seed = $this->seed_pending_email_admin_job();
    zippio_submission_job_repository()->update_by_job_id($seed['job_id'], [
      'status' => Zippio_Submission_Job_Repository::STATUS_FAILED,
      'attempts' => 1,
      'next_run_at' => gmdate('Y-m-d H:i:s', time() + 3600),
      'last_error' => 'Queued admin email failed',
    ]);

    $_POST['job_id'] = $seed['job_id'];
    $_POST['token'] = zippio_submission_async_token($seed['job_id'], $seed['created_at']);

    $this->expect_success_response();

    $job = zippio_submission_job_repository()->find_by_job_id($seed['job_id']);
    $this->assertNotNull($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_FAILED, $job['status']);
    $this->assertSame(1, (int) $job['attempts']);
  }

  public function test_processes_failed_job_when_next_run_at_is_due(): void {
    add_filter(
      'zippio_submission_queue_send_email_result',
      static fn(mixed $result): bool => true,
      10,
      1,
    );

    $seed = $this->seed_pending_email_admin_job();
    zippio_submission_job_repository()->update_by_job_id($seed['job_id'], [
      'status' => Zippio_Submission_Job_Repository::STATUS_FAILED,
      'attempts' => 1,
      'next_run_at' => gmdate('Y-m-d H:i:s', time() - 60),
      'last_error' => 'Queued admin email failed',
    ]);

    $_POST['job_id'] = $seed['job_id'];
    $_POST['token'] = zippio_submission_async_token($seed['job_id'], $seed['created_at']);

    $this->expect_success_response();

    $job = zippio_submission_job_repository()->find_by_job_id($seed['job_id']);
    $this->assertNotNull($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
  }

  public function test_processes_failed_job_when_next_run_at_is_empty(): void {
    add_filter(
      'zippio_submission_queue_send_email_result',
      static fn(mixed $result): bool => true,
      10,
      1,
    );

    $seed = $this->seed_pending_email_admin_job();
    zippio_submission_job_repository()->update_by_job_id($seed['job_id'], [
      'status' => Zippio_Submission_Job_Repository::STATUS_FAILED,
      'attempts' => 1,
      'next_run_at' => '',
      'last_error' => 'Queued admin email failed',
    ]);

    $_POST['job_id'] = $seed['job_id'];
    $_POST['token'] = zippio_submission_async_token($seed['job_id'], $seed['created_at']);

    $this->expect_success_response();

    $job = zippio_submission_job_repository()->find_by_job_id($seed['job_id']);
    $this->assertNotNull($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
  }
}
