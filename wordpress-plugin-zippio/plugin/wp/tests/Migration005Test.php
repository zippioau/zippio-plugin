<?php

declare(strict_types=1);

namespace Zippio\Tests;

require_once dirname(__DIR__).'/includes/class-db-schema.php';
require_once dirname(__DIR__).'/includes/class-form-appearance.php';
require_once dirname(__DIR__).'/migrations/005-form-appearance-column.php';

/**
 * Form appearance column and defaults option migration.
 *
 * @coversNothing
 */
final class Migration005Test extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_wpdb();
    zippio_test_reset_options();
  }

  public function test_migration_adds_appearance_column_when_missing(): void {
    global $wpdb;

    zippio_migration_005_form_appearance_column();

    $this->assertTrue(
      \Zippio_DB_Schema::table_has_column(
        $wpdb->prefix.'zippio_forms',
        'appearance',
      ),
    );
  }

  public function test_migration_skips_appearance_column_when_already_present(): void {
    global $wpdb;

    $wpdb->table_columns[$wpdb->prefix.'zippio_forms']['appearance'] = true;

    zippio_migration_005_form_appearance_column();

    $alter_queries = array_values(array_filter(
      $wpdb->queries,
      static fn(string $query): bool => str_contains($query, 'ADD COLUMN appearance'),
    ));

    $this->assertSame([], $alter_queries);
  }

  public function test_migration_is_idempotent(): void {
    zippio_migration_005_form_appearance_column();
    zippio_migration_005_form_appearance_column();

    $this->assertTrue(function_exists('zippio_migration_005_form_appearance_column'));
  }

  public function test_fresh_install_schema_includes_appearance_column(): void {
    global $wpdb;

    $definitions = \Zippio_DB_Schema::get_baseline_table_definitions(
      $wpdb->get_charset_collate(),
    );

    $this->assertStringContainsString('appearance longtext NULL', $definitions[0]);
  }

  public function test_get_option_returns_defaults_when_unset(): void {
    $this->assertSame(
      \Zippio_Form_Appearance::get_defaults(),
      get_option(
        \Zippio_Form_Appearance::OPTION_DEFAULTS,
        \Zippio_Form_Appearance::get_defaults(),
      ),
    );
  }

  public function test_migration_seeds_defaults_option_when_unset(): void {
    zippio_migration_005_form_appearance_column();

    $this->assertSame(
      \Zippio_Form_Appearance::get_defaults(),
      get_option(\Zippio_Form_Appearance::OPTION_DEFAULTS),
    );
  }

  public function test_migration_preserves_existing_defaults_option(): void {
    $custom_defaults = array_merge(
      \Zippio_Form_Appearance::get_defaults(),
      ['theme' => 'minimal'],
    );

    zippio_test_set_option(
      \Zippio_Form_Appearance::OPTION_DEFAULTS,
      $custom_defaults,
    );

    zippio_migration_005_form_appearance_column();

    $this->assertSame($custom_defaults, get_option(\Zippio_Form_Appearance::OPTION_DEFAULTS));
  }

  public function test_migration_seeds_defaults_when_column_already_present(): void {
    global $wpdb;

    $wpdb->table_columns[$wpdb->prefix.'zippio_forms']['appearance'] = true;

    zippio_migration_005_form_appearance_column();

    $this->assertSame(
      \Zippio_Form_Appearance::get_defaults(),
      get_option(\Zippio_Form_Appearance::OPTION_DEFAULTS),
    );
  }

  public function test_migration_adds_appearance_column_after_servicem8(): void {
    global $wpdb;

    zippio_migration_005_form_appearance_column();

    $alter_queries = array_values(array_filter(
      $wpdb->queries,
      static fn(string $query): bool => str_contains($query, 'ADD COLUMN appearance'),
    ));

    $this->assertCount(1, $alter_queries);
    $this->assertStringContainsString('AFTER servicem8', $alter_queries[0]);
  }

  public function test_current_schema_version_is_seven(): void {
    $this->assertSame(7, \Zippio_DB_Schema::CURRENT_VERSION);
  }

  public function test_baseline_table_definitions_include_appearance_after_servicem8(): void {
    global $wpdb;

    $definitions = \Zippio_DB_Schema::get_baseline_table_definitions(
      $wpdb->get_charset_collate(),
    );

    $this->assertMatchesRegularExpression(
      '/servicem8 longtext NOT NULL,\s+appearance longtext NULL,/s',
      $definitions[0],
    );
  }
}
