<?php

declare(strict_types=1);

namespace Zippio\Tests;

require_once dirname(__DIR__).'/includes/class-db-schema.php';
require_once dirname(__DIR__).'/migrations/003-servicem8-cache-uuid-index.php';

/**
 * ServiceM8 cache uuid index migration.
 *
 * @coversNothing
 */
final class Migration003Test extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_wpdb();
  }

  public function test_migration_adds_uuid_index_when_missing(): void {
    global $wpdb;

    zippio_migration_003_servicem8_cache_uuid_index();

    $this->assertTrue(
      \Zippio_DB_Schema::table_has_index(
        $wpdb->prefix.'zippio_servicem8_job_staffs',
        'uuid',
      ),
    );
    $this->assertTrue(
      \Zippio_DB_Schema::table_has_index(
        $wpdb->prefix.'zippio_servicem8_job_categories',
        'uuid',
      ),
    );
  }

  public function test_migration_skips_uuid_index_when_already_present(): void {
    global $wpdb;

    $wpdb->table_indexes[$wpdb->prefix.'zippio_servicem8_job_staffs']['uuid'] = true;
    $wpdb->table_indexes[$wpdb->prefix.'zippio_servicem8_job_categories']['uuid'] = true;

    zippio_migration_003_servicem8_cache_uuid_index();

    $alter_queries = array_values(array_filter(
      $wpdb->queries,
      static fn(string $query): bool => str_contains($query, 'ADD UNIQUE KEY uuid'),
    ));

    $this->assertSame([], $alter_queries);
  }
}
