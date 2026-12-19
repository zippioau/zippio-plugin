<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_ServiceM8_Cache_Repository;

/**
 * @covers \Zippio_ServiceM8_Cache_Repository
 */
final class ServiceM8CacheRepositoryTest extends TestCase {
  private Zippio_ServiceM8_Cache_Repository $repository;

  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_wpdb();
    $this->repository = new Zippio_ServiceM8_Cache_Repository();
  }

  protected function tearDown(): void {
    zippio_test_reset_wpdb();
    parent::tearDown();
  }

  public function test_sync_staffs_ignores_inactive_and_missing_uuid_rows(): void {
    $this->repository->sync_staffs([
      ['uuid' => '11111111-1111-1111-1111-111111111111', 'first' => 'Jane', 'last' => 'Doe', 'active' => true],
      ['uuid' => '22222222-2222-2222-2222-222222222222', 'first' => 'Inactive', 'last' => 'User', 'active' => false],
      ['first' => 'No', 'last' => 'Uuid', 'active' => true],
    ]);

    $staffs = $this->repository->get_staffs_for_select();

    $this->assertCount(1, $staffs);
    $this->assertSame('11111111-1111-1111-1111-111111111111', $staffs[0]['uuid']);
    $this->assertSame('Jane', $staffs[0]['first']);
    $this->assertSame('Doe', $staffs[0]['last']);
  }

  public function test_sync_staffs_removes_stale_rows(): void {
    global $wpdb;

    if ($wpdb instanceof Zippio_Test_WPDB) {
      $wpdb->servicem8_staffs['99999999-9999-9999-9999-999999999999'] = [
        'uuid' => '99999999-9999-9999-9999-999999999999',
        'first' => 'Stale',
        'last' => 'Staff',
      ];
    }

    $this->repository->sync_staffs([
      ['uuid' => '11111111-1111-1111-1111-111111111111', 'first' => 'Active', 'last' => 'Staff', 'active' => true],
    ]);

    $staffs = $this->repository->get_staffs_for_select();

    $this->assertCount(1, $staffs);
    $this->assertSame('11111111-1111-1111-1111-111111111111', $staffs[0]['uuid']);
  }

  public function test_sync_categories_ignores_rows_without_uuid_or_name(): void {
    $this->repository->sync_categories([
      ['uuid' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa', 'name' => 'Install'],
      ['uuid' => 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb', 'name' => ''],
      ['name' => 'Missing UUID'],
    ]);

    $categories = $this->repository->get_categories_for_select();

    $this->assertCount(1, $categories);
    $this->assertSame('aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa', $categories[0]['uuid']);
    $this->assertSame('Install', $categories[0]['name']);
  }

  public function test_get_staffs_display_returns_sorted_names(): void {
    $this->repository->sync_staffs([
      ['uuid' => '11111111-1111-1111-1111-111111111111', 'first' => 'Zoe', 'last' => 'Alpha', 'active' => true],
      ['uuid' => '22222222-2222-2222-2222-222222222222', 'first' => 'Amy', 'last' => 'Beta', 'active' => true],
    ]);

    $this->assertSame([
      ['first' => 'Amy', 'last' => 'Beta'],
      ['first' => 'Zoe', 'last' => 'Alpha'],
    ], $this->repository->get_staffs_display());
  }

  public function test_get_categories_display_returns_sorted_names(): void {
    $this->repository->sync_categories([
      ['uuid' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa', 'name' => 'Zulu'],
      ['uuid' => 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb', 'name' => 'Alpha'],
    ]);

    $this->assertSame([
      ['name' => 'Alpha'],
      ['name' => 'Zulu'],
    ], $this->repository->get_categories_display());
  }
}
