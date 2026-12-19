<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @covers \Zippio_Slot_Hold_Repository
 */
final class SlotHoldRepositoryTest extends TestCase {
  private \Zippio_Slot_Hold_Repository $repository;

  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_slot_holds();
    $this->repository = new \Zippio_Slot_Hold_Repository();
  }

  protected function tearDown(): void {
    zippio_test_reset_slot_holds();
    parent::tearDown();
  }

  public function test_insert_duplicate_keeps_one_row(): void {
    $first = $this->repository->insert('staff-a', '2026-06-15 09:00:00', 'job-1');
    $second = $this->repository->insert('staff-a', '2026-06-15 09:00:00', 'job-2');

    $this->assertSame(\Zippio_Slot_Hold_Repository::INSERT_OK, $first);
    $this->assertSame(\Zippio_Slot_Hold_Repository::INSERT_DUPLICATE, $second);
    $this->assertCount(1, zippio_test_get_slot_holds());
    $this->assertSame('job-1', zippio_test_get_slot_holds()[0]['submission_job_id']);
  }

  public function test_delete_by_submission_job_id_leaves_other_holds(): void {
    $this->repository->insert('staff-a', '2026-06-15 09:00:00', 'job-1');
    $this->repository->insert('staff-a', '2026-06-15 13:00:00', 'job-2');

    $this->assertTrue($this->repository->delete_by_submission_job_id('job-1'));

    $remaining = zippio_test_get_slot_holds();
    $this->assertCount(1, $remaining);
    $this->assertSame('job-2', $remaining[0]['submission_job_id']);
  }

  public function test_find_overlapping_for_staff_respects_window_and_staff(): void {
    $this->repository->insert('staff-a', '2026-06-15 09:00:00', 'job-1');
    $this->repository->insert('staff-a', '2026-06-15 13:00:00', 'job-2');
    $this->repository->insert('staff-b', '2026-06-15 09:00:00', 'job-3');

    $overlapping = $this->repository->find_overlapping_for_staff(
      'staff-a',
      '2026-06-15 08:30:00',
      '2026-06-15 10:00:00',
    );

    $this->assertCount(1, $overlapping);
    $this->assertSame('2026-06-15 09:00:00', $overlapping[0]['slot_start']);
    $this->assertSame('job-1', $overlapping[0]['submission_job_id']);
  }

  public function test_insert_failure_is_distinct_from_duplicate(): void {
    zippio_test_set_slot_hold_insert_fails(true);

    $result = $this->repository->insert('staff-a', '2026-06-15 09:00:00', 'job-1');

    $this->assertSame(\Zippio_Slot_Hold_Repository::INSERT_FAILED, $result);
    $this->assertSame([], zippio_test_get_slot_holds());
  }
}