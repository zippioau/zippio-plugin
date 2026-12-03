<?php

defined('ABSPATH') || exit;

class Zippio_Slot_Diary {
  public const TRANSIENT_PREFIX = 'zippio_sm8_blocking_';

  private const CACHE_SECONDS = 60;

  public function __construct(
    private Zippio_ServiceM8_Api_Client $client,
  ) {}

  /**
   * @return list<array{start: string, end: string}>|null null when the read fails
   */
  public function read_blocking_intervals(string $staff_uuid, bool $use_cache = true): ?array {
    if ($staff_uuid === '') {
      return null;
    }

    $cache_key = self::TRANSIENT_PREFIX.$staff_uuid;
    if ($use_cache) {
      $cached = get_transient($cache_key);
      if (is_array($cached)) {
        return $cached;
      }
    }

    $intervals = $this->fetch_intervals_from_servicem8($staff_uuid);
    if ($intervals === null) {
      return null;
    }

    if ($use_cache) {
      set_transient($cache_key, $intervals, self::CACHE_SECONDS);
    }

    return $intervals;
  }

  public function clear_cache(string $staff_uuid): void {
    delete_transient(self::TRANSIENT_PREFIX.$staff_uuid);
  }

  /**
   * @return list<array{start: string, end: string}>|null
   */
  private function fetch_intervals_from_servicem8(string $staff_uuid): ?array {
    $zone = wp_timezone();
    $window_start = new DateTimeImmutable('today', $zone);
    $window_end = $window_start->modify('+366 days')->setTime(23, 59, 59);

    $activities = $this->fetch_activities($staff_uuid, $window_start, $window_end);
    if ($activities === null) {
      return null;
    }

    /** @var array<string, array<string, mixed>> $parent_jobs */
    $parent_jobs = [];
    $normalized = [];

    foreach ($activities as $activity) {
      $job_uuid = (string) ($activity['job_uuid'] ?? '');
      if ($job_uuid === '') {
        continue;
      }

      if (!isset($parent_jobs[$job_uuid])) {
        $parent = $this->fetch_parent_job($job_uuid);
        if ($parent === null) {
          zippio_log_error('servicem8_availability', 'Parent job could not be loaded');

          return null;
        }
        $parent_jobs[$job_uuid] = $parent;
      }

      $parent = $parent_jobs[$job_uuid];
      $start = $this->parse_civil_datetime((string) ($activity['start_date'] ?? ''));
      $end = $this->parse_civil_datetime((string) ($activity['end_date'] ?? ''));
      if ($start === null || $end === null) {
        zippio_log_error('servicem8_availability', 'Unparseable activity interval');

        continue;
      }

      $normalized[] = [
        'staff_uuid' => (string) ($activity['staff_uuid'] ?? ''),
        'active' => (int) ($activity['active'] ?? 0) === 1,
        'activity_was_scheduled' => (int) ($activity['activity_was_scheduled'] ?? 0) === 1,
        'parent_job_status' => (string) ($parent['status'] ?? ''),
        'parent_job_active' => (int) ($parent['active'] ?? 0) === 1,
        'start' => $start,
        'end' => $end,
      ];
    }

    $intervals = [];
    foreach ($normalized as $activity) {
      if (
        empty($activity['active'])
        || empty($activity['activity_was_scheduled'])
        || empty($activity['parent_job_active'])
      ) {
        continue;
      }

      $status = $activity['parent_job_status'];
      if (
        $status !== Zippio_Slot_Overlap::PARENT_STATUS_QUOTE
        && $status !== Zippio_Slot_Overlap::PARENT_STATUS_WORK_ORDER
      ) {
        continue;
      }

      $intervals[] = [
        'start' => $activity['start']->format('Y-m-d H:i:s'),
        'end' => $activity['end']->format('Y-m-d H:i:s'),
      ];
    }

    return $intervals;
  }

  /**
   * @return list<array<string, mixed>>|null
   */
  private function fetch_activities(
    string $staff_uuid,
    DateTimeImmutable $window_start,
    DateTimeImmutable $window_end,
  ): ?array {
    $staff = zippio_escape_odata_string($staff_uuid);
    $filter = sprintf(
      "staff_uuid eq '%s' and active eq 1 and activity_was_scheduled eq 1 and end_date gt '%s' and start_date lt '%s'",
      $staff,
      $window_start->format('Y-m-d H:i:s'),
      $window_end->format('Y-m-d H:i:s'),
    );

    $cursor = '-1';
    $all = [];

    do {
      $endpoint = 'jobactivity.json?'.http_build_query([
        '$filter' => $filter,
        'cursor' => $cursor,
      ], '', '&', PHP_QUERY_RFC3986);

      $result = $this->client->request('GET', $endpoint, null, [
        'timeout' => 15,
        'error_context' => 'servicem8_availability',
      ]);

      if (Zippio_ServiceM8_Api_Client::is_failed_response($result)) {
        zippio_log_error('servicem8_availability', 'Activity request failed');

        return null;
      }

      if (($result['code'] ?? 0) < 200 || ($result['code'] ?? 0) >= 300) {
        zippio_log_error('servicem8_availability', 'Activity request failed');

        return null;
      }

      $payload = json_decode((string) ($result['body'] ?? ''), true);
      if (!is_array($payload)) {
        zippio_log_error('servicem8_availability', 'Activity payload was not JSON');

        return null;
      }

      $all = array_merge($all, $payload);

      $next_cursor = wp_remote_retrieve_header($result['response'], 'x-next-cursor');
      if (is_array($next_cursor)) {
        $next_cursor = $next_cursor[0] ?? '';
      }

      if (!is_string($next_cursor) || $next_cursor === '') {
        $cursor = '';
        continue;
      }

      $cursor = $next_cursor;
    } while ($cursor !== '');

    return $all;
  }

  /**
   * @return array<string, mixed>|null
   */
  private function fetch_parent_job(string $job_uuid): ?array {
    $escaped = zippio_escape_odata_string($job_uuid);
    $filter = "uuid eq '{$escaped}'";
    $endpoint = 'job.json?'.http_build_query(['$filter' => $filter], '', '&', PHP_QUERY_RFC3986);

    $result = $this->client->request('GET', $endpoint, null, [
      'timeout' => 15,
      'error_context' => 'servicem8_availability',
    ]);

    if ($result === false || ($result['code'] ?? 0) < 200 || ($result['code'] ?? 0) >= 300) {
      return null;
    }

    $jobs = json_decode((string) ($result['body'] ?? ''), true);
    if (!is_array($jobs) || $jobs === []) {
      return null;
    }

    $first = $jobs[0] ?? null;

    return is_array($first) ? $first : null;
  }

  private function parse_civil_datetime(string $value): ?DateTimeImmutable {
    if ($value === '') {
      return null;
    }

    $zone = wp_timezone();
    $parsed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value, $zone);
    if ($parsed instanceof DateTimeImmutable) {
      return $parsed;
    }

    $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $value, $zone);
    if ($parsed instanceof DateTimeImmutable) {
      return $parsed->setTime(0, 0, 0);
    }

    return null;
  }
}