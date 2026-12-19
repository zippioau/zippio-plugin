<?php

defined('ABSPATH') || exit;

class Zippio_Slot_Hold_Repository {
  public const INSERT_OK = 'ok';

  public const INSERT_DUPLICATE = 'duplicate';

  public const INSERT_FAILED = 'failed';

  public function insert(string $staff_uuid, string $slot_start, string $submission_job_id): string {
    global $wpdb;

    $result = $wpdb->insert(
      $this->get_table(),
      [
        'staff_uuid' => $staff_uuid,
        'slot_start' => $slot_start,
        'submission_job_id' => $submission_job_id,
      ],
      ['%s', '%s', '%s'],
    );

    if ($result !== false) {
      return self::INSERT_OK;
    }

    $last_error = strtolower((string) ($wpdb->last_error ?? ''));
    if ($last_error !== '' && str_contains($last_error, 'duplicate')) {
      return self::INSERT_DUPLICATE;
    }

    return self::INSERT_FAILED;
  }

  /**
   * Holds occupy one hour from slot_start. Returns rows whose interval overlaps [window_start, window_end).
   *
   * @return list<array<string, mixed>>
   */
  public function find_overlapping_for_staff(
    string $staff_uuid,
    string $window_start,
    string $window_end,
  ): array {
    global $wpdb;

    $table = $this->get_table();
    $rows = $wpdb->get_results(
      $wpdb->prepare(
        "SELECT staff_uuid, slot_start, submission_job_id FROM {$table}
         WHERE staff_uuid = %s
         AND slot_start < %s
         AND DATE_ADD(slot_start, INTERVAL 1 HOUR) > %s
         ORDER BY slot_start ASC",
        $staff_uuid,
        $window_end,
        $window_start,
      ),
      ARRAY_A,
    );

    return is_array($rows) ? $rows : [];
  }

  public function delete_by_submission_job_id(string $submission_job_id): bool {
    global $wpdb;

    $result = $wpdb->delete(
      $this->get_table(),
      ['submission_job_id' => $submission_job_id],
      ['%s'],
    );

    return $result !== false && $result > 0;
  }

  private function get_table(): string {
    global $wpdb;

    return $wpdb->prefix.'zippio_slot_holds';
  }
}