<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Submission_Job_Repository;
use Zippio_Submission_Queue;
use Zippio\Tests\Support\Crm_Handler_Spy;

/**
 * @covers \Zippio_Submission_Queue
 */
class SubmissionQueueTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_filters();
    zippio_test_reset_scheduled_events();
    zippio_test_reset_remote_post();
    zippio_test_reset_fs_stub();
    zippio_test_reset_password_counter();
    zippio_test_reset_submission_jobs();
    zippio_test_reset_spawn_cron_calls();
    zippio_test_reset_wp_mail();
    $this->remove_temp_upload_tree();
    $this->remove_send_data_override();
    $this->restore_crm_factory();
  }

  protected function tearDown(): void {
    $this->remove_temp_upload_tree();
    $this->remove_send_data_override();
    $this->restore_crm_factory();
    zippio_test_reset_transients();
    zippio_test_reset_filters();
    zippio_test_reset_scheduled_events();
    zippio_test_reset_remote_post();
    zippio_test_reset_fs_stub();
    zippio_test_reset_submission_jobs();
    zippio_test_reset_spawn_cron_calls();
    zippio_test_reset_wp_mail();
    parent::tearDown();
  }

  /**
   * @return array<string, mixed>
   */
  private function sample_form(): array {
    return [
      'servicem8' => ['enabled' => true],
    ];
  }

  private function force_successful_send_data(): void {
    add_filter(
      'zippio_submission_queue_send_data_result',
      static fn(mixed $result): bool => true,
      10,
      1,
    );
  }

  private function force_successful_send_email(): void {
    add_filter(
      'zippio_submission_queue_send_email_result',
      static fn(mixed $result): bool => true,
      10,
      1,
    );
  }

  private function remove_send_data_override(): void {
    unset($GLOBALS['zippio_test_filters']['zippio_submission_queue_send_data_result']);
    unset($GLOBALS['zippio_test_filters']['zippio_submission_queue_send_email_result']);
  }

  private function restore_crm_factory(): void {
    \Zippio_CRM_Factory::register('servicem8', [\Zippio_CRM_Factory::class, 'create_servicem8_handler']);
  }

  /**
   * @return Crm_Handler_Spy
   */
  private function register_servicem8_handler_spy(bool $return_value = true): Crm_Handler_Spy {
    $spy = new Crm_Handler_Spy($return_value);
    \Zippio_CRM_Factory::register('servicem8', fn (): \Zippio_CRM_Handler => $spy);

    return $spy;
  }

  /**
   * @return array<string, mixed>
   */
  private function find_job_by_form_id(int $form_id): ?array {
    foreach (zippio_test_get_submission_jobs() as $job) {
      if ((int) ($job['form_id'] ?? 0) === $form_id) {
        return $job;
      }
    }

    return null;
  }

  private function assert_enqueue_did_not_schedule_cron(): void {
    $events = zippio_test_get_scheduled_events();
    $this->assertSame([], $events, 'Enqueue must not call wp_schedule_single_event.');

    foreach ($events as $event) {
      $this->assertNotSame(
        Zippio_Submission_Queue::CRON_HOOK,
        $event['hook'],
        'Enqueue must not schedule the legacy submission cron hook.',
      );
    }
  }

  private function assert_last_dispatch_for_job(string $job_id, int $created_at): void {
    $request = zippio_test_get_last_remote_post();
    $this->assertNotNull($request);
    $this->assertFalse($request['args']['blocking']);
    $this->assertSame('zippio_process_submission', $request['args']['body']['action']);
    $this->assertSame($job_id, $request['args']['body']['job_id']);
    $this->assertSame(
      zippio_submission_async_token($job_id, $created_at),
      $request['args']['body']['token'],
    );
  }

  public function test_consecutive_enqueues_produce_distinct_job_ids(): void {
    zippio_test_configure_active_license();

    $form = $this->sample_form();
    $first = Zippio_Submission_Queue::enqueue_servicem8(1, ['name' => 'First'], $form);
    $second = Zippio_Submission_Queue::enqueue_servicem8(2, ['name' => 'Second'], $form);

    $this->assertTrue($first['queued']);
    $this->assertTrue($second['queued']);
    $this->assertSame([], zippio_test_get_scheduled_events());

    $jobs = zippio_test_get_submission_jobs();
    $this->assertCount(2, $jobs);

    $first_job_id = (string) $jobs[0]['job_id'];
    $second_job_id = (string) $jobs[1]['job_id'];
    $this->assertNotSame($first_job_id, $second_job_id);

    $first_job = zippio_submission_job_repository()->find_by_job_id($first_job_id);
    $second_job = zippio_submission_job_repository()->find_by_job_id($second_job_id);
    $this->assertIsArray($first_job);
    $this->assertIsArray($second_job);
    $this->assertSame('1', (string) $first_job['form_id']);
    $this->assertSame('2', (string) $second_job['form_id']);
  }

  public function test_enqueue_servicem8_dispatches_instead_of_scheduling_cron(): void {
    zippio_test_configure_active_license();

    $form_id = 31;
    $data = ['name' => 'Jane Doe'];
    $form = $this->sample_form();

    $result = Zippio_Submission_Queue::enqueue_servicem8($form_id, $data, $form);

    $this->assertTrue($result['success']);
    $this->assertTrue($result['queued']);
    $this->assertSame([], zippio_test_get_spawn_cron_calls());
    $this->assert_enqueue_did_not_schedule_cron();

    $job = $this->find_job_by_form_id($form_id);
    $this->assertIsArray($job);

    $job_id = (string) $job['job_id'];
    $payload = json_decode((string) $job['payload'], true);
    $this->assertIsArray($payload);
    $this->assert_last_dispatch_for_job($job_id, (int) $payload['created_at']);
  }

  public function test_enqueue_email_admin_dispatches_and_stores_payload(): void {
    $form_id = 21;
    $data = ['name' => 'Jane Doe'];
    $form = [
      'email' => ['enabled' => true, 'subject' => 'Hi', 'message' => 'Hello'],
    ];

    $result = Zippio_Submission_Queue::enqueue_email_admin($form_id, $data, $form);

    $this->assertTrue($result['success']);
    $this->assertTrue($result['queued']);
    $this->assertSame([], zippio_test_get_scheduled_events());

    $jobs = zippio_test_get_submission_jobs();
    $this->assertCount(1, $jobs);

    $job_id = (string) $jobs[0]['job_id'];
    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame(Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN, $job['type']);

    $payload = json_decode((string) $job['payload'], true);
    $this->assertIsArray($payload);
    $this->assert_last_dispatch_for_job($job_id, (int) $payload['created_at']);
    $this->assert_enqueue_did_not_schedule_cron();
  }

  public function test_enqueue_email_customer_dispatches_without_scheduling_cron(): void {
    $form_id = 22;
    $data = ['email' => 'customer@example.com', 'name' => 'Jane Doe'];
    $form = [
      'customer_email' => ['enabled' => true, 'subject' => 'Thanks', 'message' => 'Received'],
    ];

    $result = Zippio_Submission_Queue::enqueue_email_customer($form_id, $data, $form);

    $this->assertTrue($result['success']);
    $this->assertTrue($result['queued']);
    $this->assert_enqueue_did_not_schedule_cron();

    $job = $this->find_job_by_form_id($form_id);
    $this->assertIsArray($job);
    $this->assertSame(Zippio_Submission_Job_Repository::TYPE_EMAIL_CUSTOMER, $job['type']);

    $job_id = (string) $job['job_id'];
    $payload = json_decode((string) $job['payload'], true);
    $this->assertIsArray($payload);
    $this->assert_last_dispatch_for_job($job_id, (int) $payload['created_at']);
  }

  public function test_enqueue_all_job_types_avoid_wp_schedule_single_event(): void {
    zippio_test_configure_active_license();

    $form = [
      'email' => ['enabled' => true, 'subject' => 'Hi', 'message' => 'Hello'],
      'customer_email' => ['enabled' => true, 'subject' => 'Thanks', 'message' => 'Received'],
      'servicem8' => ['enabled' => true],
    ];
    $data = ['name' => 'Jane Doe', 'email' => 'jane@example.com'];

    Zippio_Submission_Queue::enqueue_email_admin(40, $data, $form);
    Zippio_Submission_Queue::enqueue_email_customer(40, $data, $form);
    Zippio_Submission_Queue::enqueue_servicem8(40, $data, $form);

    $this->assertCount(3, zippio_test_get_submission_jobs());
    $this->assert_enqueue_did_not_schedule_cron();
    $this->assertSame([], zippio_test_get_spawn_cron_calls());
  }

  public function test_process_email_admin_job_marks_completed_job_sent(): void {
    zippio_test_set_option('zippio_email_settings', [
      'to' => 'admin@example.com',
    ]);
    $this->force_successful_send_email();

    $job_id = 'email_admin_job';
    $form = [
      'email' => ['enabled' => true, 'subject' => 'Hi', 'message' => 'Hello'],
    ];
    $data = ['name' => 'Jane Doe'];

    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN,
      5,
      [
        'data' => $data,
        'form' => $form,
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s'),
    );

    Zippio_Submission_Queue::process_submission($job_id);

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
  }

  public function test_failed_email_records_failure_with_backoff(): void {
    zippio_test_set_option('zippio_email_settings', [
      'to' => 'admin@example.com',
    ]);
    $GLOBALS['zippio_test_wp_mail_result'] = false;

    $job_id = 'email_retry_job';
    $form = [
      'email' => ['enabled' => true, 'subject' => 'Hi', 'message' => 'Hello'],
    ];
    $now = time();

    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN,
      9,
      [
        'data' => ['name' => 'Jane Doe'],
        'form' => $form,
        'created_at' => $now,
      ],
      3,
      gmdate('Y-m-d H:i:s', $now),
    );

    Zippio_Submission_Queue::process_submission($job_id);

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame('1', (string) $job['attempts']);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_FAILED, $job['status']);
    $this->assertSame('Queued admin email failed', $job['last_error']);
    $this->assertSame(gmdate('Y-m-d H:i:s', $now + 60), $job['next_run_at']);
    $this->assert_enqueue_did_not_schedule_cron();
  }

  public function test_upload_dir_released_only_after_all_queued_jobs_complete(): void {
    zippio_test_configure_active_license();
    $this->force_successful_send_data();
    $this->force_successful_send_email();

    zippio_test_set_option('zippio_email_settings', [
      'to' => 'admin@example.com',
    ]);

    $submission_dir = zippio_create_submission_upload_dir();
    $stored_file = trailingslashit($submission_dir).'shared.pdf';
    file_put_contents($stored_file, '%PDF-1.4');

    $data = [
      'name' => 'Jane Doe',
      'submission_upload_dir' => $submission_dir,
      'files' => [
        ['path' => $stored_file, 'name' => 'shared.pdf'],
      ],
    ];
    $form = [
      'email' => ['enabled' => true, 'subject' => 'Hi', 'message' => 'Hello'],
      'servicem8' => ['enabled' => true],
    ];

    Zippio_Submission_Queue::enqueue_email_admin(1, $data, $form);
    Zippio_Submission_Queue::enqueue_servicem8(1, $data, $form);

    $jobs = zippio_test_get_submission_jobs();
    $this->assertCount(2, $jobs);
    $this->assertDirectoryExists(rtrim($submission_dir, '/'));

    Zippio_Submission_Queue::process_submission((string) $jobs[0]['job_id']);
    $this->assertDirectoryExists(rtrim($submission_dir, '/'));

    Zippio_Submission_Queue::process_submission((string) $jobs[1]['job_id']);
    $this->assertDirectoryDoesNotExist(rtrim($submission_dir, '/'));
  }

  public function test_enqueue_dispatches_and_stores_payload(): void {
    zippio_test_configure_active_license();

    $form_id = 12;
    $data = ['name' => 'Jane Doe'];
    $form = $this->sample_form();

    $result = Zippio_Submission_Queue::enqueue_servicem8($form_id, $data, $form);

    $this->assertTrue($result['success']);
    $this->assertTrue($result['queued']);
    $this->assertSame([], zippio_test_get_scheduled_events());

    $jobs = zippio_test_get_submission_jobs();
    $this->assertCount(1, $jobs);

    $job_id = (string) $jobs[0]['job_id'];
    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame((string) $form_id, (string) $job['form_id']);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_PENDING, $job['status']);

    $payload = json_decode((string) $job['payload'], true);
    $this->assertIsArray($payload);
    $this->assertSame($data, $payload['data']);
    $this->assertSame($form, $payload['form']);
    $this->assert_last_dispatch_for_job($job_id, (int) $payload['created_at']);
    $this->assert_enqueue_did_not_schedule_cron();
  }

  public function test_enqueue_skips_queue_when_license_inactive(): void {
    $form = $this->sample_form();
    $result = Zippio_Submission_Queue::enqueue_servicem8(12, ['name' => 'Jane Doe'], $form);

    $this->assertTrue($result['success']);
    $this->assertFalse($result['queued']);
    $this->assertSame([], zippio_test_get_scheduled_events());
    $this->assertSame([], zippio_test_get_submission_jobs());
  }

  public function test_process_submission_invokes_handler_only_once_when_called_twice(): void {
    zippio_test_configure_active_license();
    $spy = $this->register_servicem8_handler_spy(true);

    $job_id = 'sm8_single_invoke';
    $form = $this->sample_form();
    $data = ['email' => 'queued@example.com'];

    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      5,
      [
        'data' => $data,
        'form' => $form,
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s'),
    );

    Zippio_Submission_Queue::process_submission($job_id);
    Zippio_Submission_Queue::process_submission($job_id);

    $this->assertSame(1, $spy->send_data_calls);
  }

  public function test_process_submission_skips_when_another_worker_claimed_job(): void {
    zippio_test_configure_active_license();
    $spy = $this->register_servicem8_handler_spy(true);
    $job_id = 'sm8_in_flight';
    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      5,
      [
        'data' => ['email' => 'queued@example.com'],
        'form' => $this->sample_form(),
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s'),
    );

    $this->assertTrue(zippio_submission_job_repository()->try_claim_for_processing($job_id, gmdate('Y-m-d H:i:s')));

    Zippio_Submission_Queue::process_submission($job_id);

    $this->assertSame(0, $spy->send_data_calls);
  }

  public function test_process_submission_invokes_handler_and_marks_completed_job_sent(): void {
    zippio_test_configure_active_license();
    $spy = $this->register_servicem8_handler_spy(true);

    $job_id = 'sm8_test_job';
    $form = $this->sample_form();
    $data = ['email' => 'queued@example.com'];

    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      5,
      [
        'data' => $data,
        'form' => $form,
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s'),
    );

    Zippio_Submission_Queue::process_submission($job_id);

    $this->assertSame(1, $spy->send_data_calls);
    $this->assertSame($data, $spy->last_data);
    $this->assertSame($form, $spy->last_form);

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
  }

  public function test_process_submission_skips_handler_when_license_inactive(): void {
    $spy = $this->register_servicem8_handler_spy(true);
    $job_id = 'sm8_inactive_job';
    $form = $this->sample_form();

    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      5,
      [
        'data' => ['email' => 'queued@example.com'],
        'form' => $form,
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s'),
    );

    Zippio_Submission_Queue::process_submission($job_id);

    $this->assertSame(0, $spy->send_data_calls);

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
  }

  public function test_finalize_job_marks_sent_when_crm_handler_unavailable(): void {
    zippio_test_configure_active_license();

    $job_id = 'sm8_no_handler_job';
    $form = ['servicem8' => ['enabled' => false]];

    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      6,
      [
        'data' => ['email' => 'queued@example.com'],
        'form' => $form,
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s'),
    );

    Zippio_Submission_Queue::process_submission($job_id);

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
  }

  public function test_finalize_job_marks_sent_for_invalid_payload(): void {
    global $wpdb;

    $job_id = 'sm8_invalid_payload_job';

    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      7,
      [
        'data' => ['email' => 'queued@example.com'],
        'form' => $this->sample_form(),
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s'),
    );

    $wpdb->update(
      $wpdb->prefix.'zippio_submission_jobs',
      ['payload' => 'not-json'],
      ['job_id' => $job_id],
      ['%s'],
      ['%s'],
    );

    Zippio_Submission_Queue::process_submission($job_id);

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
  }

  public function test_finalize_job_marks_sent_for_unknown_job_type(): void {
    $job_id = 'unknown_type_job';

    zippio_submission_job_repository()->create(
      $job_id,
      'unknown_type',
      8,
      [
        'data' => ['email' => 'queued@example.com'],
        'form' => $this->sample_form(),
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s'),
    );

    Zippio_Submission_Queue::process_submission($job_id);

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
  }

  public function test_process_submission_cleans_up_missing_payload(): void {
    Zippio_Submission_Queue::process_submission('missing_job');

    $this->assertSame([], zippio_test_get_submission_jobs());
  }

  public function test_process_submission_deletes_submission_upload_dir_and_marks_sent(): void {
    zippio_test_configure_active_license();
    $this->force_successful_send_data();

    $submission_dir = zippio_create_submission_upload_dir();
    $stored_file = trailingslashit($submission_dir).'queued.pdf';
    file_put_contents($stored_file, '%PDF-1.4');

    $job_id = 'sm8_upload_cleanup_job';
    $form = $this->sample_form();
    $data = [
      'email' => 'queued@example.com',
      'submission_upload_dir' => $submission_dir,
      'files' => [
        ['path' => $stored_file, 'name' => 'queued.pdf'],
      ],
    ];

    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      5,
      [
        'data' => $data,
        'form' => $form,
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s'),
    );

    Zippio_Submission_Queue::process_submission($job_id);

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
    $this->assertDirectoryDoesNotExist(rtrim($submission_dir, '/'));
  }

  public function test_failed_sync_records_failure_with_backoff(): void {
    zippio_test_configure_active_license();
    $spy = $this->register_servicem8_handler_spy(false);

    $job_id = 'sm8_retry_job';
    $form = $this->sample_form();
    $data = ['email' => 'retry@example.com'];
    $now = time();

    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      9,
      [
        'data' => $data,
        'form' => $form,
        'created_at' => $now,
      ],
      3,
      gmdate('Y-m-d H:i:s', $now),
    );

    Zippio_Submission_Queue::process_submission($job_id);

    $this->assertSame(1, $spy->send_data_calls);
    $this->assertSame($data, $spy->last_data);

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame('1', (string) $job['attempts']);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_FAILED, $job['status']);
    $this->assertSame('Queued ServiceM8 sync failed', $job['last_error']);
    $this->assertSame(gmdate('Y-m-d H:i:s', $now + 60), $job['next_run_at']);
    $this->assert_enqueue_did_not_schedule_cron();
  }

  public function test_handle_failure_applies_second_backoff_interval(): void {
    zippio_test_configure_active_license();
    $this->register_servicem8_handler_spy(false);

    $job_id = 'sm8_second_backoff_job';
    $form = $this->sample_form();
    $now = time();

    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      10,
      [
        'data' => ['email' => 'retry@example.com'],
        'form' => $form,
        'created_at' => $now,
      ],
      3,
      gmdate('Y-m-d H:i:s', $now),
    );

    zippio_submission_job_repository()->update_by_job_id($job_id, [
      'attempts' => 1,
    ]);

    Zippio_Submission_Queue::process_submission($job_id);

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame('2', (string) $job['attempts']);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_FAILED, $job['status']);
    $this->assertSame('Queued ServiceM8 sync failed', $job['last_error']);
    $this->assertSame(gmdate('Y-m-d H:i:s', $now + 300), $job['next_run_at']);
    $this->assert_enqueue_did_not_schedule_cron();
  }

  public function test_failed_sync_moves_to_dead_letter_after_max_attempts(): void {
    zippio_test_configure_active_license();

    $job_id = 'sm8_dead_letter_job';
    $form = $this->sample_form();
    $submission_dir = zippio_create_submission_upload_dir();
    $stored_file = trailingslashit($submission_dir).'dead-letter.pdf';
    file_put_contents($stored_file, '%PDF-1.4');

    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      11,
      [
        'data' => [
          'email' => 'dead@example.com',
          'submission_upload_dir' => $submission_dir,
          'files' => [
            ['path' => $stored_file, 'name' => 'dead-letter.pdf'],
          ],
        ],
        'form' => $form,
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s'),
    );

    zippio_submission_job_repository()->update_by_job_id($job_id, [
      'attempts' => 2,
    ]);

    Zippio_Submission_Queue::process_submission($job_id);

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame('3', (string) $job['attempts']);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER, $job['status']);
    $this->assertDirectoryDoesNotExist(rtrim($submission_dir, '/'));
    $this->assertSame(1, Zippio_Submission_Queue::get_dead_letter_count());
  }

  public function test_process_due_jobs_processes_past_due_pending_jobs(): void {
    zippio_test_configure_active_license();
    $this->force_successful_send_data();

    $job_id = 'sm8_due_job';
    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      15,
      [
        'data' => ['email' => 'due@example.com'],
        'form' => $this->sample_form(),
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s', time() - 60),
    );

    Zippio_Submission_Queue::process_due_jobs();

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
  }

  public function test_process_due_jobs_processes_past_due_failed_jobs(): void {
    zippio_test_configure_active_license();
    $this->force_successful_send_data();

    $job_id = 'sm8_failed_due_job';
    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      18,
      [
        'data' => ['email' => 'failed-due@example.com'],
        'form' => $this->sample_form(),
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s', time() - 120),
    );

    zippio_submission_job_repository()->update_by_job_id($job_id, [
      'status' => Zippio_Submission_Job_Repository::STATUS_FAILED,
      'attempts' => 1,
      'last_error' => 'Queued ServiceM8 sync failed',
    ]);

    Zippio_Submission_Queue::process_due_jobs();

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
  }

  public function test_process_due_jobs_skips_future_failed_jobs(): void {
    zippio_test_configure_active_license();
    $this->force_successful_send_data();

    $job_id = 'sm8_failed_future_job';
    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      19,
      [
        'data' => ['email' => 'failed-future@example.com'],
        'form' => $this->sample_form(),
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s', time() + 3600),
    );

    zippio_submission_job_repository()->update_by_job_id($job_id, [
      'status' => Zippio_Submission_Job_Repository::STATUS_FAILED,
      'attempts' => 1,
      'last_error' => 'Queued ServiceM8 sync failed',
    ]);

    Zippio_Submission_Queue::process_due_jobs();

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_FAILED, $job['status']);
  }

  public function test_register_schedules_hourly_retry_cron(): void {
    zippio_test_reset_scheduled_events();

    Zippio_Submission_Queue::register();

    $events = zippio_test_get_scheduled_events();
    $retry_events = array_values(array_filter(
      $events,
      static fn (array $event): bool => $event['hook'] === Zippio_Submission_Queue::RETRY_CRON_HOOK,
    ));

    $this->assertCount(1, $retry_events);
    $this->assertSame('hourly', $retry_events[0]['recurrence']);
  }

  public function test_register_does_not_duplicate_hourly_retry_cron(): void {
    zippio_test_reset_scheduled_events();

    Zippio_Submission_Queue::register();
    Zippio_Submission_Queue::register();

    $retry_events = array_values(array_filter(
      zippio_test_get_scheduled_events(),
      static fn (array $event): bool => $event['hook'] === Zippio_Submission_Queue::RETRY_CRON_HOOK,
    ));

    $this->assertCount(1, $retry_events);
  }

  public function test_retry_cron_hook_processes_due_jobs_batch(): void {
    zippio_test_configure_active_license();
    $this->force_successful_send_data();
    Zippio_Submission_Queue::register();

    $pending_job_id = 'sm8_retry_batch_pending';
    $failed_job_id = 'sm8_retry_batch_failed';

    zippio_submission_job_repository()->create(
      $pending_job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      20,
      [
        'data' => ['email' => 'batch-pending@example.com'],
        'form' => $this->sample_form(),
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s', time() - 30),
    );

    zippio_submission_job_repository()->create(
      $failed_job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      21,
      [
        'data' => ['email' => 'batch-failed@example.com'],
        'form' => $this->sample_form(),
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s', time() - 60),
    );

    zippio_submission_job_repository()->update_by_job_id($failed_job_id, [
      'status' => Zippio_Submission_Job_Repository::STATUS_FAILED,
      'attempts' => 1,
      'last_error' => 'Queued ServiceM8 sync failed',
    ]);

    do_action(Zippio_Submission_Queue::RETRY_CRON_HOOK);

    $pending_job = zippio_submission_job_repository()->find_by_job_id($pending_job_id);
    $failed_job = zippio_submission_job_repository()->find_by_job_id($failed_job_id);
    $this->assertIsArray($pending_job);
    $this->assertIsArray($failed_job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $pending_job['status']);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $failed_job['status']);
  }

  public function test_process_due_jobs_respects_default_batch_limit_of_five(): void {
    zippio_test_configure_active_license();
    $this->force_successful_send_data();

    for ($index = 1; $index <= 6; $index++) {
      zippio_submission_job_repository()->create(
        'sm8_batch_limit_'.$index,
        Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
        30 + $index,
        [
          'data' => ['email' => 'batch-limit-'.$index.'@example.com'],
          'form' => $this->sample_form(),
          'created_at' => time(),
        ],
        3,
        gmdate('Y-m-d H:i:s', time() - $index),
      );
    }

    Zippio_Submission_Queue::process_due_jobs();

    $sent_count = 0;
    $pending_count = 0;

    foreach (zippio_test_get_submission_jobs() as $job) {
      if ($job['status'] === Zippio_Submission_Job_Repository::STATUS_SENT) {
        $sent_count++;
        continue;
      }

      if ($job['status'] === Zippio_Submission_Job_Repository::STATUS_PENDING) {
        $pending_count++;
      }
    }

    $this->assertSame(5, $sent_count);
    $this->assertSame(1, $pending_count);
  }

  public function test_retry_cron_hook_skips_future_failed_jobs_in_batch(): void {
    zippio_test_configure_active_license();
    $this->force_successful_send_data();
    Zippio_Submission_Queue::register();

    $due_job_id = 'sm8_retry_batch_due';
    $future_job_id = 'sm8_retry_batch_future';

    zippio_submission_job_repository()->create(
      $due_job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      22,
      [
        'data' => ['email' => 'batch-due@example.com'],
        'form' => $this->sample_form(),
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s', time() - 30),
    );

    zippio_submission_job_repository()->create(
      $future_job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      23,
      [
        'data' => ['email' => 'batch-future@example.com'],
        'form' => $this->sample_form(),
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s', time() + 3600),
    );

    zippio_submission_job_repository()->update_by_job_id($future_job_id, [
      'status' => Zippio_Submission_Job_Repository::STATUS_FAILED,
      'attempts' => 1,
      'last_error' => 'Queued ServiceM8 sync failed',
    ]);

    do_action(Zippio_Submission_Queue::RETRY_CRON_HOOK);

    $due_job = zippio_submission_job_repository()->find_by_job_id($due_job_id);
    $future_job = zippio_submission_job_repository()->find_by_job_id($future_job_id);
    $this->assertIsArray($due_job);
    $this->assertIsArray($future_job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $due_job['status']);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_FAILED, $future_job['status']);
  }

  public function test_maybe_process_due_jobs_skips_when_wp_cron_enabled(): void {
    if (defined('DISABLE_WP_CRON')) {
      $this->markTestSkipped('DISABLE_WP_CRON is already defined in this PHP process.');
    }

    zippio_test_configure_active_license();
    $this->force_successful_send_data();

    $job_id = 'sm8_skip_job';
    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      16,
      [
        'data' => ['email' => 'skip@example.com'],
        'form' => $this->sample_form(),
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s', time() - 60),
    );

    Zippio_Submission_Queue::maybe_process_due_jobs_disabled_cron();

    $this->assertNotNull(zippio_submission_job_repository()->find_by_job_id($job_id));
  }

  public function test_maybe_process_due_jobs_runs_in_admin_when_wp_cron_disabled(): void {
    if (!defined('DISABLE_WP_CRON')) {
      define('DISABLE_WP_CRON', true);
    }

    zippio_test_configure_active_license();
    $this->force_successful_send_data();
    zippio_test_set_is_admin(true);

    $job_id = 'sm8_admin_job';
    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      17,
      [
        'data' => ['email' => 'admin@example.com'],
        'form' => $this->sample_form(),
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s', time() - 120),
    );

    Zippio_Submission_Queue::maybe_process_due_jobs_disabled_cron();

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $job['status']);
  }

  public function test_enqueue_servicem8_skips_when_oauth_disconnected(): void {
    zippio_test_configure_active_license();

    $tokens = new \Zippio_ServiceM8_OAuth_Tokens();
    $tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
      'scope' => 'read_staff',
    ]);
    $tokens->mark_disconnected('refresh_failed');

    $result = Zippio_Submission_Queue::enqueue_servicem8(
      11,
      ['email' => 'user@example.com'],
      $this->sample_form(),
    );

    $this->assertFalse($result['success']);
    $this->assertFalse($result['queued']);
    $this->assertSame([], zippio_test_get_submission_jobs());
  }

  public function test_auth_revoked_sync_dead_letters_without_retry(): void {
    zippio_test_configure_active_license();

    $tokens = new \Zippio_ServiceM8_OAuth_Tokens();
    $tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
      'scope' => 'read_staff',
    ]);

    $client = $this->getMockBuilder(\Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter'])
      ->getMock();
    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('request')->willReturn([
      'response' => ['headers' => []],
      'code' => 401,
      'body' => 'unauthorized',
      'auth_failed' => true,
    ]);

    $handler = new \Zippio_ServiceM8_Handler($client);
    \Zippio_CRM_Factory::register('servicem8', static fn (): \Zippio_CRM_Handler => $handler);

    $job_id = 'sm8_auth_revoked_job';
    $form = [
      'servicem8' => [
        'enabled' => true,
        'job_contact_last' => '[last]',
        'job_contact_first' => '[first]',
      ],
    ];
    $data = ['email' => 'auth@example.com', 'first' => 'Jane', 'last' => 'Doe'];

    zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      12,
      [
        'data' => $data,
        'form' => $form,
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s'),
    );

    Zippio_Submission_Queue::process_submission($job_id);

    $job = zippio_submission_job_repository()->find_by_job_id($job_id);
    $this->assertIsArray($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER, $job['status']);
    $this->assertSame('1', (string) $job['attempts']);
    $this->assertSame(
      'ServiceM8 connection lost. Reconnect in Settings to resume CRM sync.',
      $job['last_error'],
    );
  }

  private function remove_temp_upload_tree(): void {
    $upload = wp_upload_dir();
    $base_dir = trailingslashit($upload['basedir']).'zippio-temp';
    $this->remove_directory_tree($base_dir);
  }

  private function remove_directory_tree(string $dir): void {
    if (!is_dir($dir)) {
      return;
    }

    $items = scandir($dir);
    if (!is_array($items)) {
      return;
    }

    foreach ($items as $item) {
      if ($item === '.' || $item === '..') {
        continue;
      }

      $path = $dir.'/'.$item;
      if (is_dir($path)) {
        $this->remove_directory_tree($path);
        continue;
      }

      unlink($path);
    }

    rmdir($dir);
  }
}
