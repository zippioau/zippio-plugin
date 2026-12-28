<?php

declare(strict_types=1);

namespace Zippio\Tests;

use DateTimeImmutable;
use DateTimeZone;
use Zippio\Tests\Support\ServiceM8_Api_Client_Fake;
use Zippio_Submission_Job_Repository;

/**
 * @covers \Zippio_Slot_Claim
 * @covers \Zippio_Form_Handler::handle_form_submission
 */
final class SlotClaimTest extends TestCase {
  private ServiceM8_Api_Client_Fake $client;

  private \Zippio_Form_Handler $handler;

  protected function setUp(): void {
    parent::setUp();

    date_default_timezone_set('Australia/Melbourne');
    zippio_test_set_option('timezone_string', 'Australia/Melbourne');

    zippio_test_reset_fs_stub();
    zippio_test_reset_filters();
    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_scheduled_events();
    zippio_test_reset_remote_post();
    zippio_test_reset_submission_jobs();
    zippio_test_reset_json_responses();
    zippio_test_reset_wpdb();
    zippio_test_reset_slot_holds();
    zippio_test_reset_actions();

    $GLOBALS['zippio_test_current_user_can'] = true;
    $GLOBALS['zippio_test_verify_nonce'] = true;
    $GLOBALS['zippio_test_skip_ajax_emit'] = true;
    $GLOBALS['zippio_test_finish_ajax_request'] = true;
    $_POST = [];
    $_FILES = [];
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

    add_filter('zippio_rate_limit', static fn (): bool => false);
    add_filter('zippio_process_submission_jobs_after_response', static fn (): bool => false);

    $this->client = new ServiceM8_Api_Client_Fake();
    zippio_test_set_slot_diary(new \Zippio_Slot_Diary($this->client));

    $this->handler = new \Zippio_Form_Handler();
  }

  protected function tearDown(): void {
    zippio_test_set_slot_diary(null);
    zippio_test_reset_slot_holds();
    parent::tearDown();
  }

  public function test_two_submits_at_same_hour_leave_one_hold_and_queue_row(): void {
    zippio_test_configure_active_license();
    $this->client->set_request_handler($this->freeDiaryHandler());
    $this->seed_booking_form();

    $date = $this->tomorrowDmy();
    $this->submit_booking($date, '13:00');
    $this->assert_submit_success();

    $this->submit_booking($date, '13:00');
    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertFalse($response['success']);

    $this->assertCount(1, zippio_test_get_slot_holds());
    $jobs = array_values(array_filter(
      zippio_test_get_submission_jobs(),
      static fn (array $job): bool => $job['type'] === Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
    ));
    $this->assertCount(1, $jobs);
  }

  public function test_warm_empty_cache_still_rejects_live_quote(): void {
    zippio_test_configure_active_license();
    set_transient(\Zippio_Slot_Diary::TRANSIENT_PREFIX.'staff-a', [], 60);

    $calls = 0;
    $this->client->set_request_handler(function (string $method, string $endpoint) use (&$calls) {
      if (str_contains($endpoint, 'jobactivity.json')) {
        ++$calls;

        $date = $this->tomorrowDmy();

        return $this->jsonResponse([
          $this->activityRow($this->dateAt($date, '09:00:00'), $this->dateAt($date, '10:00:00'), 'job-1'),
        ]);
      }
      if (str_contains($endpoint, 'job.json')) {
        return $this->jsonResponse([['uuid' => 'job-1', 'status' => 'Quote', 'active' => 1]]);
      }

      return false;
    });

    $this->seed_booking_form();
    $date = $this->tomorrowDmy();
    $this->submit_booking($date, '09:00');

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertFalse($response['success']);
    $this->assertSame([], zippio_test_get_submission_jobs());
    $this->assertGreaterThanOrEqual(1, $calls);
  }

  public function test_read_failure_queues_nothing(): void {
    zippio_test_configure_active_license();
    $this->client->set_request_handler(static fn (): bool => false);
    $this->seed_booking_form();

    $this->submit_booking($this->tomorrowDmy(), '09:00');
    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertFalse($response['success']);
    $this->assertSame("We couldn't check availability. Please try again.", $response['data']['message']);
    $this->assertSame([], zippio_test_get_submission_jobs());
    $this->assertSame([], zippio_test_get_wp_mail_calls());
  }

  private function seed_booking_form(): void {
    zippio_test_seed_form(1, [
      'fields' => wp_json_encode($this->bookingFields()) ?? '[]',
      'email' => wp_json_encode(['enabled' => true, 'subject' => 'Hi', 'message' => 'Hi']) ?? '{}',
      'customer_email' => wp_json_encode(['enabled' => false]) ?? '{}',
      'servicem8' => wp_json_encode([
        'enabled' => true,
        'staff_uuid' => 'staff-a',
        'job_date' => '[preferred_date]',
        'job_time' => '[preferred_time]',
      ]) ?? '{}',
    ]);
    zippio_test_set_option('zippio_email_settings', ['to' => 'admin@example.com']);
  }

  private function submit_booking(string $date, string $time): void {
    $_POST['form_id'] = '1';
    $_POST['nonce'] = 'test-nonce';
    $_POST['data'] = wp_json_encode([
      'preferred_date' => $date,
      'preferred_time' => $time,
      'name' => 'Jane',
    ]) ?? '{}';

    try {
      $this->handler->handle_form_submission();
    } catch (\RuntimeException) {
    }
  }

  private function assert_submit_success(): void {
    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertTrue($response['success']);
  }

  private function bookingFields(): array {
    return [
      [
        'type' => 'date',
        'variable' => 'preferred_date',
        'label' => 'Preferred Date',
        'enabled_days' => [1, 2, 3, 4, 5, 6, 0],
      ],
      [
        'type' => 'time',
        'variable' => 'preferred_time',
        'label' => 'Preferred Time',
        'date_variable' => 'preferred_date',
        'options' => [
          ['value' => '09:00', 'enabled_days' => [1, 2, 3, 4, 5, 6, 0]],
          ['value' => '13:00', 'enabled_days' => [1, 2, 3, 4, 5, 6, 0]],
        ],
      ],
      [
        'type' => 'text',
        'variable' => 'name',
        'label' => 'Name',
      ],
    ];
  }

  private function tomorrowDmy(): string {
    return (new DateTimeImmutable('tomorrow', new DateTimeZone('Australia/Melbourne')))->format('d/m/Y');
  }

  private function dateAt(string $dateDmy, string $time): string {
    $parsed = DateTimeImmutable::createFromFormat('!d/m/Y', $dateDmy, new DateTimeZone('Australia/Melbourne'));
    if (!$parsed instanceof DateTimeImmutable) {
      return '';
    }

    return $parsed->format('Y-m-d').' '.$time;
  }

  private function freeDiaryHandler(): callable {
    return function (string $method, string $endpoint) {
      if (str_contains($endpoint, 'jobactivity.json')) {
        return $this->jsonResponse([]);
      }
      if (str_contains($endpoint, 'job.json')) {
        return $this->jsonResponse([]);
      }

      return false;
    };
  }

  private function activityRow(string $start, string $end, string $job_uuid): array {
    return [
      'staff_uuid' => 'staff-a',
      'job_uuid' => $job_uuid,
      'active' => 1,
      'activity_was_scheduled' => 1,
      'start_date' => $start,
      'end_date' => $end,
    ];
  }

  /**
   * @param array<int, array<string, mixed>> $payload
   *
   * @return array{response: array, code: int, body: string}
   */
  private function jsonResponse(array $payload): array {
    return [
      'response' => ['headers' => [], 'response' => ['code' => 200]],
      'code' => 200,
      'body' => wp_json_encode($payload) ?: '[]',
    ];
  }
}