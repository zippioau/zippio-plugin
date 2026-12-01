#!/usr/bin/env node

import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = dirname(fileURLToPath(import.meta.url));
const schemaPath = join(__dirname, 'field-types.json');
const phpOutputPath = join(__dirname, '../wp/includes/generated/class-field-types-schema.php');
const tsOutputPath = join(__dirname, '../admin/src/generated/field-types-schema.ts');

const schema = JSON.parse(readFileSync(schemaPath, 'utf8'));

function phpString(value) {
  return `'${String(value).replace(/\\/g, '\\\\').replace(/'/g, "\\'")}'`;
}

function phpExportArray(values, indent = '    ') {
  if (values.length === 0) {
    return '[]';
  }

  return `[\n${values.map((value) => `${indent}  ${phpString(value)},`).join('\n')}\n${indent}]`;
}

function phpExportAssocArray(record, indent = '    ') {
  const entries = Object.entries(record);
  if (entries.length === 0) {
    return '[]';
  }

  return `[\n${entries
    .map(([key, value]) => `${indent}  ${phpString(key)} => ${phpString(value)},`)
    .join('\n')}\n${indent}]`;
}

function phpExportFieldProperties(fieldTypes, indent = '    ') {
  const entries = Object.entries(fieldTypes).map(([type, definition]) => [
    type,
    definition.properties ?? [],
  ]);

  const lines = entries.map(
    ([type, properties]) =>
      `${indent}  ${phpString(type)} => ${phpExportArray(properties, `${indent}  `)},`,
  );

  return `[\n${lines.join('\n')}\n${indent}]`;
}

const defaults = schema.defaults ?? {};
const defaultMaxFiles = defaults.max_files ?? 10;

const php = `<?php

defined('ABSPATH') || exit;

/**
 * AUTO-GENERATED from plugin/schema/field-types.json — do not edit.
 *
 * Regenerate: make plugin-schema-codegen
 */
class Zippio_Field_Types_Schema {
  public const SCHEMA_VERSION = ${phpString(schema.version)};

  public const VALID_FIELD_TYPES = ${phpExportArray(schema.groups.validFieldTypes)};

  public const VARIABLE_REQUIRED_TYPES = ${phpExportArray(schema.groups.variableRequiredTypes)};

  public const PLACEHOLDER_TYPES = ${phpExportArray(schema.groups.placeholderTypes)};

  public const DEFAULT_MAX_FILES = ${defaultMaxFiles};

  /**
   * @var array<string, list<string>>
   */
  public const FIELD_PROPERTIES = ${phpExportFieldProperties(schema.fieldTypes)};

  /**
   * @return array<string, string>
   */
  public static function get_field_type_labels(): array {
    return ${phpExportAssocArray(
      Object.fromEntries(
        Object.entries(schema.fieldTypes).map(([type, definition]) => [type, definition.label]),
      ),
    )};
  }

  public static function field_has_property(string $type, string $property): bool {
    return in_array($property, self::FIELD_PROPERTIES[$type] ?? [], true);
  }
}
`;

mkdirSync(dirname(phpOutputPath), { recursive: true });
writeFileSync(phpOutputPath, php, 'utf8');
console.log(`Generated ${phpOutputPath}`);

const ts = `/**
 * AUTO-GENERATED from plugin/schema/field-types.json — do not edit.
 *
 * Regenerate: make plugin-schema-codegen
 */
export const fieldTypesSchema = ${JSON.stringify(
  {
    version: schema.version,
    fieldTypes: schema.fieldTypes,
    groups: schema.groups,
    defaults: schema.defaults ?? {},
  },
  null,
  2,
)} as const;
`;

mkdirSync(dirname(tsOutputPath), { recursive: true });
writeFileSync(tsOutputPath, ts, 'utf8');
console.log(`Generated ${tsOutputPath}`);
