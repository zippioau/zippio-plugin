<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Field_Types_Schema;

/**
 * @covers \Zippio_Field_Types_Schema
 */
class FieldTypesSchemaTest extends TestCase {
  /**
   * @return array<string, mixed>
   */
  private function load_schema_json(): array {
    $schema_path = dirname(__DIR__, 2).'/schema/field-types.json';
    $contents = file_get_contents($schema_path);

    $this->assertIsString($contents);

    $schema = json_decode($contents, true);
    $this->assertIsArray($schema);

    return $schema;
  }

  public function test_generated_constants_match_schema_groups(): void {
    $schema = $this->load_schema_json();

    $this->assertSame($schema['groups']['validFieldTypes'], Zippio_Field_Types_Schema::VALID_FIELD_TYPES);
    $this->assertSame($schema['groups']['variableRequiredTypes'], Zippio_Field_Types_Schema::VARIABLE_REQUIRED_TYPES);
    $this->assertSame($schema['groups']['placeholderTypes'], Zippio_Field_Types_Schema::PLACEHOLDER_TYPES);
    $this->assertSame($schema['defaults']['max_files'], Zippio_Field_Types_Schema::DEFAULT_MAX_FILES);
  }

  public function test_generated_labels_match_schema_field_types(): void {
    $schema = $this->load_schema_json();
    $expected_labels = [];

    foreach ($schema['fieldTypes'] as $type => $definition) {
      $expected_labels[$type] = $definition['label'];
    }

    $this->assertSame($expected_labels, Zippio_Field_Types_Schema::get_field_type_labels());
  }

  public function test_generated_field_properties_match_schema(): void {
    $schema = $this->load_schema_json();
    $expected_properties = [];

    foreach ($schema['fieldTypes'] as $type => $definition) {
      $expected_properties[$type] = $definition['properties'];
    }

    $this->assertSame($expected_properties, Zippio_Field_Types_Schema::FIELD_PROPERTIES);
  }

  public function test_field_has_property_reflects_schema(): void {
    $this->assertTrue(Zippio_Field_Types_Schema::field_has_property('file', 'max_files'));
    $this->assertFalse(Zippio_Field_Types_Schema::field_has_property('text', 'max_files'));
    $this->assertTrue(Zippio_Field_Types_Schema::field_has_property('select', 'options'));
  }
}
