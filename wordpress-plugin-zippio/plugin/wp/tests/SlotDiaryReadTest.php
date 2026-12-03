<?php

declare(strict_types=1);

namespace Zippio\Tests;

use DateTimeImmutable;
use DateTimeZone;
use Zippio\Tests\Support\ServiceM8_Api_Client_Fake;

/**
 * @covers \Zippio_Slot_Diary
 */
final class SlotDiaryReadTest extends TestCase {
  private ServiceM8_Api_Client_Fake $client;

  private \Zippio_Slot_Diary $diary;

  protected function setUp(): void {
    parent::setUp();

    date_default_timezone_set('Australia/Sydney');
    zippio_test_set_option('timezone_string', 'Australia/Sydney');

    zippio_test_reset_transients();
    $GLOBALS['zippio_test_capture_log_errors'] = true;
    $GLOBALS['zippio_test_captured_logs'] = [];

    $this->client = new ServiceM8_Api_Client_Fake();
    $this->diary = new \Zippio_Slot_Diary($this->client);
  }

  protected function tearDown(): void {
    unset($GLOBALS['zippio_test_capture_log_errors'], $GLOBALS['zippio_test_captured_logs']);
    zippio_test_reset_transients();
    parent::tearDown();
  }

  public function test_quote_activity_blocks_overlapping_interval(): void {
    $this->client->set_request_handler($this->scenarioHandler([
      $this->activityRow('staff-a', $this->todayAt('09:00:00'), $this->todayAt('10:00:00'), 'job-1'),
    ], ['job-1' => ['status' => 'Quote', 'active' => 1]]));

    $intervals = $this->diary->read_blocking_intervals('staff-a', false);

    $this->assertIsArray($intervals);
    $this->assertCount(1, $intervals);
    $this->assertSame($this->todayAt('09:00:00'), $intervals[0]['start']);
    $this->assertSame($this->todayAt('10:00:00'), $intervals[0]['end']);
  }

  public function test_rescheduled_activity_uses_current_interval_only(): void {
    $this->client->set_request_handler($this->scenarioHandler([
      $this->activityRow('staff-a', $this->todayAt('13:00:00'), $this->todayAt('14:00:00'), 'job-2'),
    ], ['job-2' => ['status' => 'Work Order', 'active' => 1]]));

    $intervals = $this->diary->read_blocking_intervals('staff-a', false);

    $this->assertIsArray($intervals);
    $this->assertCount(1, $intervals);
    $this->assertSame($this->todayAt('13:00:00'), $intervals[0]['start']);
  }

  public function test_activity_that_started_before_today_is_blocking(): void {
    $this->client->set_request_handler($this->scenarioHandler([
      $this->activityRow('staff-a', $this->daysFromToday(-1, '09:00:00'), $this->todayAt('10:00:00'), 'job-3'),
    ], ['job-3' => ['status' => 'Quote', 'active' => 1]]));

    $intervals = $this->diary->read_blocking_intervals('staff-a', false);

    $this->assertIsArray($intervals);
    $this->assertCount(1, $intervals);
  }

  public function test_second_read_within_sixty_seconds_uses_cache(): void {
    $calls = 0;
    $this->client->set_request_handler(function (string $method, string $endpoint) use (&$calls) {
      if (str_contains($endpoint, 'jobactivity.json')) {
        ++$calls;

        return $this->jsonResponse([$this->activityRow('staff-a', $this->todayAt('09:00:00'), $this->todayAt('10:00:00'), 'job-4')]);
      }
      if (str_contains($endpoint, 'job.json')) {
        return $this->jsonResponse([['uuid' => 'job-4', 'status' => 'Quote', 'active' => 1]]);
      }

      return false;
    });

    $first = $this->diary->read_blocking_intervals('staff-a', true);
    $second = $this->diary->read_blocking_intervals('staff-a', true);

    $this->assertIsArray($first);
    $this->assertSame($first, $second);
    $this->assertSame(1, $calls);
  }

  public function test_skip_cache_triggers_another_service_m8_read(): void {
    $calls = 0;
    $this->client->set_request_handler(function (string $method, string $endpoint) use (&$calls) {
      if (str_contains($endpoint, 'jobactivity.json')) {
        ++$calls;

        return $this->jsonResponse([$this->activityRow('staff-a', $this->todayAt('09:00:00'), $this->todayAt('10:00:00'), 'job-5')]);
      }
      if (str_contains($endpoint, 'job.json')) {
        return $this->jsonResponse([['uuid' => 'job-5', 'status' => 'Quote', 'active' => 1]]);
      }

      return false;
    });

    $this->diary->read_blocking_intervals('staff-a', true);
    $this->diary->read_blocking_intervals('staff-a', false);

    $this->assertSame(2, $calls);
    $this->assertIsArray(get_transient(\Zippio_Slot_Diary::TRANSIENT_PREFIX.'staff-a'));
  }

  public function test_parent_load_failure_fails_read_and_does_not_cache(): void {
    $this->client->set_request_handler(function (string $method, string $endpoint) {
      if (str_contains($endpoint, 'jobactivity.json')) {
        return $this->jsonResponse([$this->activityRow('staff-a', $this->todayAt('09:00:00'), $this->todayAt('10:00:00'), 'missing')]);
      }
      if (str_contains($endpoint, 'job.json')) {
        return $this->jsonResponse([]);
      }

      return false;
    });

    $result = $this->diary->read_blocking_intervals('staff-a', true);

    $this->assertNull($result);
    $this->assertFalse(get_transient(\Zippio_Slot_Diary::TRANSIENT_PREFIX.'staff-a'));
  }

  public function test_activity_request_failure_logs_and_leaves_cache_empty(): void {
    $this->client->set_request_handler(static fn (): bool => false);

    $result = $this->diary->read_blocking_intervals('staff-a', true);

    $this->assertNull($result);
    $this->assertFalse(get_transient(\Zippio_Slot_Diary::TRANSIENT_PREFIX.'staff-a'));

    $logs = array_filter(
      $GLOBALS['zippio_test_captured_logs'] ?? [],
      static fn(array $row): bool => ($row['context'] ?? '') === 'servicem8_availability',
    );
    $this->assertNotEmpty($logs);
  }

  /**
   * @param list<array<string, mixed>> $activities
   * @param array<string, array{status: string, active: int}> $parents
   */
  private function scenarioHandler(array $activities, array $parents): callable {
    return function (string $method, string $endpoint) use ($activities, $parents) {
      if (str_contains($endpoint, 'jobactivity.json')) {
        return $this->jsonResponse($activities);
      }

      if (str_contains($endpoint, 'job.json')) {
        foreach ($parents as $uuid => $job) {
          if (str_contains($endpoint, $uuid)) {
            return $this->jsonResponse([array_merge(['uuid' => $uuid], $job)]);
          }
        }

        return $this->jsonResponse([]);
      }

      return false;
    };
  }

  /**
   * @return array<string, mixed>
   */
  private function activityRow(
    string $staff_uuid,
    string $start,
    string $end,
    string $job_uuid,
  ): array {
    return [
      'staff_uuid' => $staff_uuid,
      'job_uuid' => $job_uuid,
      'active' => 1,
      'activity_was_scheduled' => 1,
      'start_date' => $start,
      'end_date' => $end,
    ];
  }

  private function todayAt(string $time): string {
    $today = new DateTimeImmutable('today', new DateTimeZone('Australia/Sydney'));

    return $today->format('Y-m-d').' '.$time;
  }

  private function daysFromToday(int $days, string $time): string {
    $day = (new DateTimeImmutable('today', new DateTimeZone('Australia/Sydney')))->modify($days.' days');

    return $day->format('Y-m-d').' '.$time;
  }

  /**
   * @param array<int, array<string, mixed>> $payload
   * @return array{response: array, code: int, body: string}
   */
  private function jsonResponse(array $payload, ?string $next_cursor = null): array {
    $headers = [];
    if ($next_cursor !== null) {
      $headers['x-next-cursor'] = $next_cursor;
    }

    return [
      'response' => ['headers' => $headers, 'response' => ['code' => 200]],
      'code' => 200,
      'body' => wp_json_encode($payload) ?: '[]',
    ];
  }
}