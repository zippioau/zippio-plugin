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

    date_default_timezone_set('Australia/Melbourne');
    zippio_test_set_option('timezone_string', 'Australia/Melbourne');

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

  public function test_loads_twenty_distinct_parent_jobs_in_one_batch(): void {
    $activities = [];
    $parent_rows = [];
    for ($index = 1; $index <= 20; $index++) {
      $uuid = 'job-batch-'.$index;
      $activities[] = $this->activityRow(
        'staff-a',
        $this->todayAt(sprintf('%02d:00:00', $index)),
        $this->todayAt(sprintf('%02d:30:00', $index)),
        $uuid,
      );
      $parent_rows[] = ['uuid' => $uuid, 'status' => 'Quote', 'active' => 1];
    }

    $job_endpoints = [];
    $this->client->set_request_handler(function (string $method, string $endpoint) use ($activities, $parent_rows, &$job_endpoints) {
      if (str_contains($endpoint, 'jobactivity.json')) {
        return $this->jsonResponse($activities);
      }
      if (str_contains($endpoint, 'job.json')) {
        $job_endpoints[] = $endpoint;

        return $this->jsonResponse($parent_rows);
      }

      return false;
    });

    $intervals = $this->diary->read_blocking_intervals('staff-a', false);

    $this->assertIsArray($intervals);
    $this->assertCount(20, $intervals);
    $this->assertCount(20, $job_endpoints);
    foreach ($job_endpoints as $job_endpoint) {
      $filter = $this->extractJobFilter($job_endpoint);
      $this->assertSame(1, substr_count($filter, 'uuid eq '));
      $this->assertStringNotContainsString('cursor', $job_endpoint);
    }
  }

  public function test_twenty_one_distinct_parents_use_two_batches_in_order(): void {
    $activities = [];
    for ($index = 1; $index <= 21; $index++) {
      $uuid = 'job-chunk-'.$index;
      $activities[] = $this->activityRow(
        'staff-a',
        $this->todayAt('09:00:00'),
        $this->todayAt('10:00:00'),
        $uuid,
      );
    }

    $job_endpoints = [];
    $this->client->set_request_handler(function (string $method, string $endpoint) use ($activities, &$job_endpoints) {
      if (str_contains($endpoint, 'jobactivity.json')) {
        return $this->jsonResponse($activities);
      }
      if (str_contains($endpoint, 'job.json')) {
        $job_endpoints[] = $endpoint;
        $filter = $this->extractJobFilter($endpoint);
        $jobs = [];
        foreach ($activities as $activity) {
          $uuid = (string) ($activity['job_uuid'] ?? '');
          if ($uuid !== '' && str_contains($filter, "uuid eq '{$uuid}'")) {
            $jobs[] = ['uuid' => $uuid, 'status' => 'Quote', 'active' => 1];
          }
        }

        return $this->jsonResponse($jobs);
      }

      return false;
    });

    $intervals = $this->diary->read_blocking_intervals('staff-a', false);

    $this->assertIsArray($intervals);
    $this->assertCount(21, $job_endpoints);
    $filters = array_map(fn (string $endpoint): string => $this->extractJobFilter($endpoint), $job_endpoints);
    $this->assertContains("uuid eq 'job-chunk-1'", $filters);
    $this->assertContains("uuid eq 'job-chunk-21'", $filters);
    foreach ($filters as $filter) {
      $this->assertSame(1, substr_count($filter, 'uuid eq '));
    }
  }

  public function test_duplicate_job_uuid_in_activities_fetches_parent_once(): void {
    $this->client->set_request_handler(function (string $method, string $endpoint) {
      if (str_contains($endpoint, 'jobactivity.json')) {
        return $this->jsonResponse([
          $this->activityRow('staff-a', $this->todayAt('09:00:00'), $this->todayAt('10:00:00'), 'job-dup'),
          $this->activityRow('staff-a', $this->todayAt('11:00:00'), $this->todayAt('12:00:00'), 'job-dup'),
        ]);
      }
      if (str_contains($endpoint, 'job.json')) {
        $this->assertSame(1, substr_count($this->extractJobFilter($endpoint), 'uuid eq '));

        return $this->jsonResponse([['uuid' => 'job-dup', 'status' => 'Quote', 'active' => 1]]);
      }

      return false;
    });

    $intervals = $this->diary->read_blocking_intervals('staff-a', false);

    $this->assertIsArray($intervals);
    $this->assertCount(2, $intervals);
    $job_requests = array_filter(
      $this->client->requests,
      static fn(array $row): bool => str_contains($row['endpoint'], 'job.json'),
    );
    $this->assertCount(1, $job_requests);
  }

  public function test_second_parent_batch_failure_returns_null_without_cache(): void {
    $activities = [];
    for ($index = 1; $index <= 21; $index++) {
      $uuid = 'job-fail-'.$index;
      $activities[] = $this->activityRow(
        'staff-a',
        $this->todayAt('09:00:00'),
        $this->todayAt('10:00:00'),
        $uuid,
      );
    }

    $job_calls = 0;
    $this->client->set_request_handler(function (string $method, string $endpoint) use ($activities, &$job_calls) {
      if (str_contains($endpoint, 'jobactivity.json')) {
        return $this->jsonResponse($activities);
      }
      if (str_contains($endpoint, 'job.json')) {
        ++$job_calls;
        $filter = $this->extractJobFilter($endpoint);
        if (!preg_match("/uuid eq '([^']+)'/", $filter, $matches)) {
          return $this->jsonResponse([]);
        }

        $uuid = $matches[1];
        if ($uuid === 'job-fail-21') {
          return false;
        }

        return $this->jsonResponse([['uuid' => $uuid, 'status' => 'Quote', 'active' => 1]]);
      }

      return false;
    });

    $result = $this->diary->read_blocking_intervals('staff-a', true);

    $this->assertNull($result);
    $this->assertFalse(get_transient(\Zippio_Slot_Diary::TRANSIENT_PREFIX.'staff-a'));
    $this->assertSame(21, $job_calls);
  }

  public function test_parent_batch_filter_escapes_odata_quotes(): void {
    $quoted_uuid = "O'Brien";
    $this->client->set_request_handler(function (string $method, string $endpoint) use ($quoted_uuid) {
      if (str_contains($endpoint, 'jobactivity.json')) {
        return $this->jsonResponse([
          $this->activityRow('staff-a', $this->todayAt('09:00:00'), $this->todayAt('10:00:00'), $quoted_uuid),
        ]);
      }
      if (str_contains($endpoint, 'job.json')) {
        $filter = $this->extractJobFilter($endpoint);
        $this->assertStringContainsString("uuid eq 'O''Brien'", $filter);

        return $this->jsonResponse([['uuid' => $quoted_uuid, 'status' => 'Quote', 'active' => 1]]);
      }

      return false;
    });

    $intervals = $this->diary->read_blocking_intervals('staff-a', false);

    $this->assertIsArray($intervals);
    $this->assertCount(1, $intervals);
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

  private function extractJobFilter(string $endpoint): string {
    $query = parse_url($endpoint, PHP_URL_QUERY);
    if (!is_string($query)) {
      return '';
    }

    parse_str($query, $params);

    return (string) ($params['$filter'] ?? '');
  }

  private function todayAt(string $time): string {
    $today = new DateTimeImmutable('today', new DateTimeZone('Australia/Melbourne'));

    return $today->format('Y-m-d').' '.$time;
  }

  private function daysFromToday(int $days, string $time): string {
    $day = (new DateTimeImmutable('today', new DateTimeZone('Australia/Melbourne')))->modify($days.' days');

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