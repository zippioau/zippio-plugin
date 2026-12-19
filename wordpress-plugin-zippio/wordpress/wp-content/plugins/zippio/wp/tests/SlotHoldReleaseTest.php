<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio\Tests\Support\ServiceM8_Api_Client_Fake;
use Zippio_Submission_Job_Repository;

/**
 * @covers \Zippio_Submission_Queue
 */
final class SlotHoldReleaseTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_wpdb();
    zippio_test_reset_slot_holds();
    zippio_test_configure_active_license();

    $tokens = new \Zippio_ServiceM8_OAuth_Tokens();
    $tokens->store_tokens([
      'access_token' => 'access-token',
      'refresh_token' => 'refresh-token',
      'expires_at' => time() + 3600,
      'scope' => 'read_jobs',
    ]);

    $client = new ServiceM8_Api_Client_Fake();
    $client->set_request_handler(static fn (): array => [
      'response' => ['headers' => ['x-record-uuid' => 'job-uuid-1']],
      'code' => 200,
      'body' => '',
    ]);
    add_filter(
      'zippio_slot_diary_api_client',
      static fn (): ServiceM8_Api_Client_Fake => $client,
    );
  }

  public function test_hold_remains_when_job_failed_and_removed_when_sent(): void {
    $repository = zippio_slot_hold_repository();
    $repository->insert('staff-a', '2026-06-15 09:00:00', 'job-1');

    zippio_submission_job_repository()->create(
      'job-1',
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      1,
      [
        'data' => $this->sample_data(),
        'form' => $this->sample_form(),
        'created_at' => time(),
      ],
      3,
      gmdate('Y-m-d H:i:s'),
    );

    add_filter('zippio_submission_queue_send_data_result', static fn (): bool => false);

    \Zippio_Submission_Queue::process_submission('job-1');

    $this->assertCount(1, zippio_test_get_slot_holds());

    zippio_test_reset_filters();
    add_filter('zippio_submission_queue_send_data_result', static fn (): bool => true);

    \Zippio_Submission_Queue::process_submission('job-1');

    $this->assertSame([], zippio_test_get_slot_holds());
  }

  public function test_email_job_sent_does_not_remove_hold_for_servicem8_job(): void {
    zippio_slot_hold_repository()->insert('staff-a', '2026-06-15 09:00:00', 'sm8-1');
    zippio_submission_job_repository()->create(
      'email-1',
      Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN,
      1,
      ['data' => [], 'form' => [], 'created_at' => time()],
      3,
      gmdate('Y-m-d H:i:s'),
    );

    add_filter('zippio_submission_queue_send_email_result', static fn (): bool => true);
    \Zippio_Submission_Queue::process_submission('email-1');

    $this->assertCount(1, zippio_test_get_slot_holds());
  }

  /**
   * @return array<string, mixed>
   */
  private function sample_form(): array {
    return [
      'servicem8' => [
        'enabled' => true,
        'staff_uuid' => 'staff-a',
        'job_contact_last' => '[last]',
        'job_contact_first' => '[first]',
        'job_contact_email' => '[email]',
        'job_contact_phone' => '[phone]',
        'job_contact_mobile' => '[mobile]',
        'job_description' => 'Job for [first]',
        'work_completed' => '',
        'job_address' => '[address]',
      ],
    ];
  }

  /**
   * @return array<string, mixed>
   */
  private function sample_data(): array {
    return [
      'first' => 'Jane',
      'last' => 'Doe',
      'email' => 'jane@example.com',
      'phone' => '123',
      'mobile' => '456',
      'address' => '1 Main St',
    ];
  }
}