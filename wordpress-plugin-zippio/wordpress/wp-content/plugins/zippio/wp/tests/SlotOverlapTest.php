<?php

declare(strict_types=1);

namespace Zippio\Tests;

use DateTimeImmutable;
use DateTimeZone;

/**
 * @covers \Zippio_Slot_Overlap
 */
final class SlotOverlapTest extends TestCase {
  private DateTimeZone $zone;

  protected function setUp(): void {
    parent::setUp();
    $this->zone = new DateTimeZone('Australia/Melbourne');
    $GLOBALS['zippio_test_capture_log_errors'] = true;
    $GLOBALS['zippio_test_captured_logs'] = [];
  }

  protected function tearDown(): void {
    unset($GLOBALS['zippio_test_capture_log_errors'], $GLOBALS['zippio_test_captured_logs']);
    parent::tearDown();
  }

  public function test_nine_to_ten_blocks_nine_not_ten(): void {
    $activities = [
      $this->activity('staff-a', '09:00', '10:00'),
    ];

    $this->assertTrue($this->blockedAt('09:00', $activities));
    $this->assertFalse($this->blockedAt('10:00', $activities));
  }

  public function test_nine_to_noon_blocks_nine_and_ten_not_thirteen(): void {
    $activities = [
      $this->activity('staff-a', '09:00', '12:00'),
    ];

    $this->assertTrue($this->blockedAt('09:00', $activities));
    $this->assertTrue($this->blockedAt('10:00', $activities));
    $this->assertFalse($this->blockedAt('13:00', $activities));
  }

  public function test_non_blocking_parent_and_activity_states(): void {
    $base = $this->activity('staff-a', '09:00', '10:00');
    $cases = [
      array_merge($base, ['parent_job_status' => 'Completed']),
      array_merge($base, ['parent_job_status' => 'Unsuccessful']),
      array_merge($base, ['active' => false]),
      array_merge($base, ['activity_was_scheduled' => false]),
      array_merge($base, ['staff_uuid' => 'staff-b']),
    ];

    foreach ($cases as $activity) {
      $this->assertFalse(
        \Zippio_Slot_Overlap::is_offered_hour_blocked(
          'staff-a',
          $this->slotAt('09:00'),
          [$activity],
        ),
        'Expected no block for '.json_encode($activity, JSON_THROW_ON_ERROR),
      );
    }
  }

  public function test_unparseable_row_logged_once_and_valid_row_still_blocks(): void {
    $bad = $this->activity('staff-a', '09:00', '10:00');
    $bad['start'] = null;
    $good = $this->activity('staff-a', '09:00', '10:00');

    $this->assertTrue(
      \Zippio_Slot_Overlap::is_offered_hour_blocked('staff-a', $this->slotAt('09:00'), [$bad, $good]),
    );

    $logs = $GLOBALS['zippio_test_captured_logs'] ?? [];
    $availability = array_filter(
      $logs,
      static fn(array $row): bool => ($row['context'] ?? '') === 'servicem8_availability',
    );
    $this->assertCount(1, $availability);
  }

  /**
   * @param list<array<string, mixed>> $activities
   */
  private function blockedAt(string $time, array $activities): bool {
    return \Zippio_Slot_Overlap::is_offered_hour_blocked(
      'staff-a',
      $this->slotAt($time),
      $activities,
    );
  }

  private function slotAt(string $time): DateTimeImmutable {
    return new DateTimeImmutable('2026-06-15 '.$time.':00', $this->zone);
  }

  /**
   * @return array{
   *   staff_uuid: string,
   *   active: bool,
   *   activity_was_scheduled: bool,
   *   parent_job_status: string,
   *   parent_job_active: bool,
   *   start: DateTimeImmutable,
   *   end: DateTimeImmutable
   * }
   */
  private function activity(string $staff_uuid, string $start, string $end): array {
    return [
      'staff_uuid' => $staff_uuid,
      'active' => true,
      'activity_was_scheduled' => true,
      'parent_job_status' => \Zippio_Slot_Overlap::PARENT_STATUS_QUOTE,
      'parent_job_active' => true,
      'start' => new DateTimeImmutable('2026-06-15 '.$start.':00', $this->zone),
      'end' => new DateTimeImmutable('2026-06-15 '.$end.':00', $this->zone),
    ];
  }
}