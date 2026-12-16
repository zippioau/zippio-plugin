<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Submission_Job_Repository;

/**
 * Form submission license gating (FS-007).
 *
 * @covers \Zippio_Form_Handler::handle_form_submission
 */
final class FormHandlerGatingTest extends TestCase {
  private \Zippio_Form_Handler $handler;

  protected function setUp(): void {
    parent::setUp();

    zippio_test_reset_fs_stub();
    zippio_test_reset_filters();
    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_scheduled_events();
    zippio_test_reset_remote_post();
    zippio_test_reset_submission_jobs();
    zippio_test_reset_json_responses();
    zippio_test_reset_wpdb();
    zippio_test_reset_wp_mail();
    zippio_test_reset_actions();
    zippio_test_reset_password_counter();
    zippio_test_reset_uploaded_files();
    zippio_test_reset_submission_job_insert_fails();
    zippio_test_reset_spawn_cron_calls();

    $GLOBALS['zippio_test_current_user_can'] = true;
    $GLOBALS['zippio_test_verify_nonce'] = true;
    $GLOBALS['zippio_test_skip_ajax_emit'] = true;
    $GLOBALS['zippio_test_finish_ajax_request'] = true;
    $_POST = [];
    $_FILES = [];
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

    add_filter('zippio_rate_limit', static fn (): bool => false);
    add_filter(
      'zippio_process_submission_jobs_after_response',
      static fn (): bool => false,
    );

    $this->handler = new \Zippio_Form_Handler();
    $this->remove_temp_upload_tree();
  }

  protected function tearDown(): void {
    $this->remove_temp_upload_tree();

    zippio_test_reset_fs_stub();
    zippio_test_reset_filters();
    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_scheduled_events();
    zippio_test_reset_remote_post();
    zippio_test_reset_submission_jobs();
    zippio_test_reset_json_responses();
    zippio_test_reset_wpdb();
    zippio_test_reset_wp_mail();
    zippio_test_reset_actions();
    zippio_test_reset_submission_job_insert_fails();
    zippio_test_reset_spawn_cron_calls();

    unset(
      $GLOBALS['zippio_test_current_user_can'],
      $GLOBALS['zippio_test_verify_nonce'],
      $GLOBALS['zippio_test_skip_ajax_emit'],
      $GLOBALS['zippio_test_finish_ajax_request'],
      $_POST,
      $_FILES,
      $_SERVER['REMOTE_ADDR'],
    );

    parent::tearDown();
  }

  /**
   * @return array<string, string>
   */
  private function sample_form_fields(): array {
    return [
      'fields' => wp_json_encode([
        [
          'type' => 'text',
          'variable' => 'name',
          'label' => 'Name',
          'is_required' => false,
        ],
      ]) ?? '[]',
      'email' => wp_json_encode([
        'enabled' => true,
        'subject' => 'Submission from [name]',
        'message' => 'Hello [name]',
      ]) ?? '{}',
      'customer_email' => wp_json_encode(['enabled' => false]) ?? '{}',
      'servicem8' => wp_json_encode(['enabled' => true]) ?? '{}',
    ];
  }

  private function seed_form(int $form_id = 1): void {
    zippio_test_seed_form($form_id, $this->sample_form_fields());
    zippio_test_set_option('zippio_email_settings', [
      'to' => 'admin@example.com',
    ]);
  }

  private function submit_form(int $form_id = 1, array $data = ['name' => 'Jane Doe']): void {
    $_POST['form_id'] = (string) $form_id;
    $_POST['nonce'] = 'test-nonce';
    $_POST['data'] = wp_json_encode($data) ?? '{}';

    try {
      $this->handler->handle_form_submission();
      $this->fail('Expected wp_send_json_success or wp_send_json_error to be called.');
    } catch (\RuntimeException $exception) {
      $this->assertMatchesRegularExpression(
        '/wp_send_json|zippio_finish_ajax_request/',
        $exception->getMessage(),
      );
    }
  }

  private function assert_submit_did_not_schedule_cron(): void {
    $events = zippio_test_get_scheduled_events();
    foreach ($events as $event) {
      $this->assertNotSame(
        \Zippio_Submission_Queue::CRON_HOOK,
        $event['hook'],
        'Form submit must not schedule wp_schedule_single_event.',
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

  /**
   * @param list<array<string, mixed>> $jobs
   */
  private function assert_dispatches_for_all_jobs(array $jobs): void {
    $calls = zippio_test_get_remote_post_calls();
    $this->assertCount(count($jobs), $calls);

    foreach ($jobs as $index => $job) {
      $job_id = (string) $job['job_id'];
      $created_at = $this->job_created_at($job);
      $request = $calls[$index];

      $this->assertFalse($request['args']['blocking']);
      $this->assertSame('zippio_process_submission', $request['args']['body']['action']);
      $this->assertSame($job_id, $request['args']['body']['job_id']);
      $this->assertSame(
        zippio_submission_async_token($job_id, $created_at),
        $request['args']['body']['token'],
      );
    }
  }

  /**
   * @return array<string, mixed>
   */
  private function job_created_at(array $job): int {
    $payload = json_decode((string) ($job['payload'] ?? ''), true);

    return is_array($payload) ? (int) ($payload['created_at'] ?? 0) : 0;
  }

  public function test_handle_form_submission_with_missing_email_template_keys_does_not_fatal(): void {
    zippio_test_seed_form(1, [
      'fields' => wp_json_encode([
        [
          'type' => 'text',
          'variable' => 'name',
          'label' => 'Name',
          'is_required' => false,
        ],
      ]) ?? '[]',
      'email' => wp_json_encode(['enabled' => true]) ?? '{}',
      'customer_email' => wp_json_encode(['enabled' => false]) ?? '{}',
      'servicem8' => wp_json_encode(['enabled' => false]) ?? '{}',
    ]);
    zippio_test_set_option('zippio_email_settings', [
      'to' => 'admin@example.com',
    ]);

    $this->submit_form();

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertTrue($response['success']);
    $this->assertSame('Form submitted successfully!', $response['data']['message']);

    $this->assertSame([], zippio_test_get_wp_mail_calls());
    $this->assert_submit_did_not_schedule_cron();

    $jobs = zippio_test_get_submission_jobs();
    $this->assertCount(1, $jobs);
    $job_id = (string) $jobs[0]['job_id'];
    $this->assert_last_dispatch_for_job($job_id, $this->job_created_at($jobs[0]));

    \Zippio_Submission_Queue::process_submission($job_id);

    $mail_calls = zippio_test_get_wp_mail_calls();
    $this->assertCount(1, $mail_calls);
    $this->assertSame('', $mail_calls[0]['subject']);
    $this->assertSame('', $mail_calls[0]['message']);
  }

  public function test_handle_form_submission_queues_email_and_skips_servicem8_when_license_inactive(): void {
    $this->seed_form();

    $this->submit_form();

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertTrue($response['success']);
    $this->assertSame('Form submitted successfully!', $response['data']['message']);

    $this->assertSame([], zippio_test_get_wp_mail_calls());
    $this->assert_submit_did_not_schedule_cron();

    $jobs = zippio_test_get_submission_jobs();
    $this->assertCount(1, $jobs);
    $this->assertSame(Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN, $jobs[0]['type']);

    $job_id = (string) $jobs[0]['job_id'];
    $this->assert_last_dispatch_for_job($job_id, $this->job_created_at($jobs[0]));
    \Zippio_Submission_Queue::process_submission($job_id);

    $mail_calls = zippio_test_get_wp_mail_calls();
    $this->assertCount(1, $mail_calls);
    $this->assertSame('admin@example.com', $mail_calls[0]['to']);
    $this->assertSame('Submission from Jane Doe', $mail_calls[0]['subject']);
  }

  public function test_handle_form_submission_queues_servicem8_when_license_active(): void {
    zippio_test_configure_active_license();
    $this->seed_form();

    $this->submit_form();

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertTrue($response['success']);
    $this->assertSame('Form submitted successfully!', $response['data']['message']);

    $this->assertSame([], zippio_test_get_wp_mail_calls());
    $this->assert_submit_did_not_schedule_cron();

    $jobs = zippio_test_get_submission_jobs();
    $this->assertCount(2, $jobs);

    $job_types = array_map(static fn (array $job): string => (string) $job['type'], $jobs);
    $this->assertContains(Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN, $job_types);
    $this->assertContains(Zippio_Submission_Job_Repository::TYPE_SERVICEM8, $job_types);

    $this->assert_dispatches_for_all_jobs($jobs);
  }

  public function test_handle_form_submission_processes_jobs_after_response_by_default(): void {
    add_filter(
      'zippio_process_submission_jobs_after_response',
      static fn (): bool => true,
      20,
      0,
    );
    add_filter(
      'zippio_submission_queue_send_email_result',
      static fn (): bool => true,
      10,
      0,
    );
    $this->seed_form();
    zippio_test_set_ajax_client_connection_released(true);

    $this->submit_form();

    $jobs = zippio_test_get_submission_jobs();
    $this->assertCount(1, $jobs);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_SENT, $jobs[0]['status']);
    $this->assertCount(1, zippio_test_get_wp_mail_calls());
  }

  public function test_handle_form_submission_schedules_cron_when_client_stays_connected(): void {
    add_filter(
      'zippio_process_submission_jobs_after_response',
      static fn (): bool => true,
      20,
      0,
    );
    $this->seed_form();

    $this->submit_form();

    $jobs = zippio_test_get_submission_jobs();
    $this->assertCount(1, $jobs);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_PENDING, $jobs[0]['status']);
    $this->assertSame([], zippio_test_get_wp_mail_calls());

    $events = zippio_test_get_scheduled_events();
    $cron_events = array_values(array_filter(
      $events,
      static fn (array $event): bool => $event['hook'] === \Zippio_Submission_Queue::CRON_HOOK,
    ));
    $this->assertCount(1, $cron_events);
    $this->assertSame([(string) $jobs[0]['job_id']], $cron_events[0]['args']);

    $this->assertSame([], zippio_test_get_spawn_cron_calls());
    do_action('shutdown');
    $this->assertSame([true], zippio_test_get_spawn_cron_calls());
  }

  public function test_handle_form_submission_returns_success_when_dispatch_fails(): void {
    zippio_test_set_remote_post_error(new \WP_Error('http_request_failed', 'Connection refused'));
    $this->seed_form();

    $this->submit_form();

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertTrue($response['success']);
    $this->assertSame('Form submitted successfully!', $response['data']['message']);
    $this->assertSame([], zippio_test_get_wp_mail_calls());
    $this->assert_submit_did_not_schedule_cron();

    $jobs = zippio_test_get_submission_jobs();
    $this->assertCount(1, $jobs);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_PENDING, $jobs[0]['status']);
    $this->assert_dispatches_for_all_jobs($jobs);
  }

  public function test_handle_form_submission_returns_error_when_queue_persistence_fails(): void {
    zippio_test_set_submission_job_insert_fails(true);
    $this->seed_form();

    $this->submit_form();

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertFalse($response['success']);
    $this->assertSame('Submission failed. Please try again.', $response['data']['message']);
    $this->assertSame(500, $response['status_code']);
    $this->assertSame([], zippio_test_get_submission_jobs());
    $this->assertSame([], zippio_test_get_wp_mail_calls());
    $this->assertSame([], zippio_test_get_remote_post_calls());
    $this->assert_submit_did_not_schedule_cron();
  }

  public function test_handle_form_submission_does_not_sync_fallback_when_persist_fails(): void {
    zippio_test_set_submission_job_insert_fails(true);
    $this->seed_form();

    $this->submit_form();

    $this->assertSame([], zippio_test_get_wp_mail_calls());
    $this->assertSame([], zippio_test_get_remote_post_calls());
  }

  public function test_handle_form_submission_returns_success_before_delivery_runs(): void {
    $this->seed_form();

    $this->submit_form();

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertTrue($response['success']);
    $this->assertSame('Form submitted successfully!', $response['data']['message']);
    $this->assertSame([], zippio_test_get_wp_mail_calls());

    $jobs = zippio_test_get_submission_jobs();
    $this->assertCount(1, $jobs);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_PENDING, $jobs[0]['status']);
    $this->assert_dispatches_for_all_jobs($jobs);
  }

  public function test_handle_form_submission_retains_upload_dir_when_email_queued(): void {
    $this->seed_form_with_file_field();

    $this->submit_form(1, ['name' => 'Jane Doe']);

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertTrue($response['success']);

    $base_dir = zippio_get_upload_temp_dir();
    $submission_dirs = array_values(array_filter(
      scandir($base_dir) ?: [],
      static fn (string $item): bool => $item !== '.' && $item !== '..' && $item !== 'index.php' && $item !== '.htaccess',
    ));
    $this->assertCount(1, $submission_dirs);

    $submission_dir = trailingslashit($base_dir).$submission_dirs[0];
    $this->assertDirectoryExists($submission_dir);

    $this->assert_submit_did_not_schedule_cron();

    $jobs = zippio_test_get_submission_jobs();
    $this->assertCount(1, $jobs);
    $job_id = (string) $jobs[0]['job_id'];

    \Zippio_Submission_Queue::process_submission($job_id);

    $this->assertDirectoryDoesNotExist($submission_dir);
  }

  public function test_handle_form_submission_retains_upload_dir_when_crm_queued(): void {
    zippio_test_configure_active_license();
    $this->seed_form_with_file_field();

    $this->submit_form(1, ['name' => 'Jane Doe']);

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertTrue($response['success']);

    $base_dir = zippio_get_upload_temp_dir();
    $submission_dirs = array_values(array_filter(
      scandir($base_dir) ?: [],
      static fn (string $item): bool => $item !== '.' && $item !== '..' && $item !== 'index.php' && $item !== '.htaccess',
    ));
    $this->assertCount(1, $submission_dirs);

    $submission_dir = trailingslashit($base_dir).$submission_dirs[0];
    $this->assertDirectoryExists($submission_dir);

    $this->assert_submit_did_not_schedule_cron();

    $jobs = zippio_test_get_submission_jobs();
    $this->assertCount(2, $jobs);

    add_filter(
      'zippio_submission_queue_send_data_result',
      static fn(mixed $result): bool => true,
      10,
      1,
    );

    foreach ($jobs as $job) {
      $job_id = (string) $job['job_id'];
      \Zippio_Submission_Queue::process_submission($job_id);
    }

    $this->assertDirectoryDoesNotExist($submission_dir);
  }

  private function seed_form_with_file_field(): void {
    zippio_test_seed_form(1, [
      'fields' => wp_json_encode([
        [
          'type' => 'text',
          'variable' => 'name',
          'label' => 'Name',
          'is_required' => false,
        ],
        [
          'type' => 'file',
          'variable' => 'attachment',
          'label' => 'Attachment',
        ],
      ]) ?? '[]',
      'email' => wp_json_encode([
        'enabled' => true,
        'subject' => 'Submission from [name]',
        'message' => 'Hello [name]',
      ]) ?? '{}',
      'customer_email' => wp_json_encode(['enabled' => false]) ?? '{}',
      'servicem8' => wp_json_encode(['enabled' => true]) ?? '{}',
    ]);
    zippio_test_set_option('zippio_email_settings', [
      'to' => 'admin@example.com',
    ]);

    $tmp_file = $this->create_test_upload_file('invoice.pdf', '%PDF-1.4');
    $_FILES['attachment'] = [
      'name' => 'invoice.pdf',
      'type' => 'application/pdf',
      'tmp_name' => $tmp_file,
      'error' => UPLOAD_ERR_OK,
      'size' => filesize($tmp_file),
    ];
  }

  private function create_test_upload_file(string $filename, string $contents): string {
    $upload = wp_upload_dir();
    $tmp_dir = trailingslashit($upload['basedir']).'zippio-test-uploads/';
    if (!is_dir($tmp_dir)) {
      mkdir($tmp_dir, 0777, true);
    }

    $path = $tmp_dir.$filename;
    file_put_contents($path, $contents);
    zippio_test_register_uploaded_file($path);

    return $path;
  }

  private function remove_temp_upload_tree(): void {
    $upload = wp_upload_dir();
    $base_dir = trailingslashit($upload['basedir']).'zippio-temp';
    $this->remove_directory_tree($base_dir);

    $test_upload_dir = trailingslashit($upload['basedir']).'zippio-test-uploads';
    $this->remove_directory_tree($test_upload_dir);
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
