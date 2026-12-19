<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Phone_Countries_Schema;

/**
 * @covers \Zippio_Phone_Countries_Schema
 */
class PhoneCountriesSchemaTest extends TestCase {
  /**
   * @return array<string, mixed>
   */
  private function load_schema_json(): array {
    $schema_path = dirname(__DIR__, 2).'/schema/phone-countries.json';
    $contents = file_get_contents($schema_path);

    $this->assertIsString($contents);

    $schema = json_decode($contents, true);
    $this->assertIsArray($schema);

    return $schema;
  }

  /**
   * @return array<string, string>
   */
  private function address_autocomplete_countries(): array {
    require_once dirname(__DIR__).'/data/countries.php';
    $countries = zippio_get_countries();
    unset($countries['']);

    $normalized = [];
    foreach ($countries as $code => $name) {
      $normalized[strtolower((string) $code)] = (string) $name;
    }

    return $normalized;
  }

  public function test_generated_constants_match_schema(): void {
    $schema = $this->load_schema_json();

    $this->assertSame($schema['defaultCountry'], Zippio_Phone_Countries_Schema::DEFAULT_COUNTRY);
    $this->assertSame(array_keys($schema['countries']), Zippio_Phone_Countries_Schema::VALID_COUNTRIES);
  }

  public function test_country_set_matches_address_autocomplete(): void {
    $schema = $this->load_schema_json();
    $autocomplete = $this->address_autocomplete_countries();

    $schema_codes = array_keys($schema['countries']);
    $autocomplete_codes = array_keys($autocomplete);
    sort($schema_codes);
    sort($autocomplete_codes);

    $this->assertSame($autocomplete_codes, $schema_codes);
  }

  public function test_generated_labels_match_schema(): void {
    $schema = $this->load_schema_json();
    $expected_labels = [];

    foreach ($schema['countries'] as $code => $definition) {
      $expected_labels[$code] = $definition['label'];
    }

    $this->assertSame($expected_labels, Zippio_Phone_Countries_Schema::get_country_labels());
  }

  public function test_generated_labels_match_address_autocomplete(): void {
    $autocomplete = $this->address_autocomplete_countries();
    $labels = Zippio_Phone_Countries_Schema::get_country_labels();

    $this->assertCount(count($autocomplete), $labels);
    foreach ($autocomplete as $code => $name) {
      $this->assertSame($name, $labels[$code] ?? null);
    }
  }

  public function test_normalize_country_uses_default_for_invalid_value(): void {
    $this->assertSame(Zippio_Phone_Countries_Schema::DEFAULT_COUNTRY, Zippio_Phone_Countries_Schema::normalize_country('xx'));
    $this->assertSame('ru', Zippio_Phone_Countries_Schema::normalize_country('ru'));
  }
}