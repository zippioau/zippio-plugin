<?php

defined('ABSPATH') || exit;

class Zippio_Slot_Overlap {
  public const PARENT_STATUS_QUOTE = 'Quote';

  public const PARENT_STATUS_WORK_ORDER = 'Work Order';

  /**
   * Half-open overlap: [start_a, end_a) vs [start_b, end_b).
   */
  public static function intervals_overlap_half_open(
    DateTimeImmutable $start_a,
    DateTimeImmutable $end_a,
    DateTimeImmutable $start_b,
    DateTimeImmutable $end_b,
  ): bool {
    return $start_a < $end_b && $end_a > $start_b;
  }

  /**
   * @param list<array{
   *   staff_uuid: string,
   *   active: bool,
   *   activity_was_scheduled: bool,
   *   parent_job_status: string,
   *   parent_job_active: bool,
   *   start: ?DateTimeImmutable,
   *   end: ?DateTimeImmutable
   * }> $activities
   */
  public static function is_offered_hour_blocked(
    string $staff_uuid,
    DateTimeImmutable $slot_start,
    array $activities,
  ): bool {
    $slot_end = $slot_start->modify('+1 hour');

    foreach ($activities as $activity) {
      if (($activity['staff_uuid'] ?? '') !== $staff_uuid) {
        continue;
      }

      if (empty($activity['active']) || empty($activity['activity_was_scheduled'])) {
        continue;
      }

      if (empty($activity['parent_job_active'])) {
        continue;
      }

      $parent_status = (string) ($activity['parent_job_status'] ?? '');
      if (
        $parent_status !== self::PARENT_STATUS_QUOTE
        && $parent_status !== self::PARENT_STATUS_WORK_ORDER
      ) {
        continue;
      }

      $start = $activity['start'] ?? null;
      $end = $activity['end'] ?? null;
      if (!$start instanceof DateTimeImmutable || !$end instanceof DateTimeImmutable) {
        zippio_log_error('servicem8_availability', 'Unparseable activity interval');

        continue;
      }

      if (self::intervals_overlap_half_open($start, $end, $slot_start, $slot_end)) {
        return true;
      }
    }

    return false;
  }
}