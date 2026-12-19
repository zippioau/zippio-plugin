<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_ServiceM8_Cache_Repository;
use Zippio_ServiceM8_Cache_Sync;

/**
 * @covers \Zippio_ServiceM8_Cache_Sync
 */
final class ServiceM8CacheSyncTest extends TestCase {
  private Zippio_ServiceM8_Cache_Repository $repository;

  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_wpdb();
    zippio_test_reset_options();
    zippio_test_reset_fs_stub();
    zippio_test_reset_remote_request();
    zippio_test_configure_active_license();
    $this->repository = new Zippio_ServiceM8_Cache_Repository();
  }

  protected function tearDown(): void {
    zippio_test_reset_wpdb();
    zippio_test_reset_options();
    zippio_test_reset_fs_stub();
    zippio_test_reset_remote_request();
    parent::tearDown();
  }

  private function store_connected_oauth_tokens(): void {
    $tokens = new \Zippio_ServiceM8_OAuth_Tokens();
    $tokens->store_tokens([
      'access_token' => 'active-sm8-token',
      'refresh_token' => 'active-sm8-refresh',
      'expires_at' => time() + 3600,
      'scope' => 'read_staff',
    ]);
  }

  public function test_sync_missing_metadata_loads_staffs_when_cache_empty(): void {
    $this->store_connected_oauth_tokens();
    $this->repository->sync_categories([
      ['uuid' => '22222222-2222-2222-2222-222222222222', 'name' => 'Existing Category'],
    ]);

    zippio_test_set_remote_request_response([
      'body' => json_encode([
        ['uuid' => '11111111-1111-1111-1111-111111111111', 'first' => 'Jane', 'last' => 'Doe', 'active' => true],
      ]) ?: '[]',
      'response' => ['code' => 200],
      'headers' => [],
    ]);

    Zippio_ServiceM8_Cache_Sync::sync_missing_metadata();

    $staffs = $this->repository->get_staffs_display();
    $this->assertCount(1, $staffs);
    $this->assertSame('Jane', $staffs[0]['first']);
    $this->assertSame('Doe', $staffs[0]['last']);
  }

  public function test_sync_missing_metadata_loads_categories_when_cache_empty(): void {
    $this->store_connected_oauth_tokens();
    $this->repository->sync_staffs([
      ['uuid' => '11111111-1111-1111-1111-111111111111', 'first' => 'Jane', 'last' => 'Doe', 'active' => true],
    ]);

    zippio_test_set_remote_request_response([
      'body' => json_encode([
        ['uuid' => '22222222-2222-2222-2222-222222222222', 'name' => 'Install'],
      ]) ?: '[]',
      'response' => ['code' => 200],
      'headers' => [],
    ]);

    Zippio_ServiceM8_Cache_Sync::sync_missing_metadata();

    $categories = $this->repository->get_categories_display();
    $this->assertCount(1, $categories);
    $this->assertSame('Install', $categories[0]['name']);
  }

  public function test_sync_missing_metadata_skips_populated_cache(): void {
    $this->store_connected_oauth_tokens();

    $this->repository->sync_staffs([
      ['uuid' => '11111111-1111-1111-1111-111111111111', 'first' => 'Cached', 'last' => 'Staff', 'active' => true],
    ]);
    $this->repository->sync_categories([
      ['uuid' => '22222222-2222-2222-2222-222222222222', 'name' => 'Cached Category'],
    ]);

    zippio_test_set_remote_request_response([
      'body' => json_encode([
        ['uuid' => '99999999-9999-9999-9999-999999999999', 'first' => 'Remote', 'last' => 'Staff', 'active' => true],
      ]) ?: '[]',
      'response' => ['code' => 200],
      'headers' => [],
    ]);

    Zippio_ServiceM8_Cache_Sync::sync_missing_metadata();

    $staffs = $this->repository->get_staffs_display();
    $this->assertCount(1, $staffs);
    $this->assertSame('Cached', $staffs[0]['first']);
    $this->assertSame('Staff', $staffs[0]['last']);
    $this->assertNull(zippio_test_get_last_remote_request());
  }

  public function test_sync_missing_metadata_does_nothing_when_license_inactive(): void {
    zippio_test_reset_fs_stub();
    $this->store_connected_oauth_tokens();

    Zippio_ServiceM8_Cache_Sync::sync_missing_metadata();

    $this->assertSame([], $this->repository->get_staffs_display());
    $this->assertSame([], $this->repository->get_categories_display());
  }
}
