<?php

defined('ABSPATH') || exit;

/**
 * AUTO-GENERATED from plugin/schema/field-types.json — do not edit.
 *
 * Regenerate: make plugin-schema-codegen
 */
class Zippio_Field_Types_Schema {
  public const SCHEMA_VERSION = '1.0';

  public const VALID_FIELD_TYPES = [
      'text',
      'email',
      'phone',
      'textarea',
      'select',
      'address',
      'date',
      'time',
      'file',
      'editor',
    ];

  public const VARIABLE_REQUIRED_TYPES = [
      'text',
      'email',
      'phone',
      'textarea',
      'select',
      'address',
      'date',
      'time',
      'file',
    ];

  public const PLACEHOLDER_TYPES = [
      'text',
      'email',
      'phone',
      'textarea',
      'select',
      'address',
      'date',
      'time',
    ];

  public const DEFAULT_MAX_FILES = 10;

  /**
   * @var array<string, list<string>>
   */
  public const FIELD_PROPERTIES = [
      'text' => [
        'label',
        'variable',
        'placeholder',
        'is_required',
      ],
      'email' => [
        'label',
        'variable',
        'placeholder',
        'is_required',
      ],
      'phone' => [
        'label',
        'variable',
        'placeholder',
        'is_required',
        'phone_country',
      ],
      'textarea' => [
        'label',
        'variable',
        'placeholder',
        'is_required',
      ],
      'select' => [
        'label',
        'variable',
        'placeholder',
        'is_required',
        'is_show_note',
        'options',
      ],
      'address' => [
        'label',
        'variable',
        'placeholder',
        'is_required',
      ],
      'date' => [
        'label',
        'variable',
        'placeholder',
        'is_required',
        'enabled_days',
        'no_same_day',
      ],
      'time' => [
        'label',
        'variable',
        'placeholder',
        'is_required',
        'is_show_note',
        'options',
        'minimum_notice_hours',
        'date_variable',
        'time_format',
      ],
      'file' => [
        'label',
        'variable',
        'is_required',
        'max_files',
      ],
      'editor' => [
        'content',
      ],
    ];

  /**
   * @return array<string, string>
   */
  public static function get_field_type_labels(): array {
    return [
      'text' => 'Text Field',
      'email' => 'Email Field',
      'phone' => 'Phone Field',
      'textarea' => 'Textarea',
      'select' => 'Select Dropdown',
      'address' => 'Address Field with Autocomplete',
      'date' => 'Date Picker',
      'time' => 'Time Picker',
      'file' => 'File Upload',
      'editor' => 'WordPress Editor',
    ];
  }

  public static function field_has_property(string $type, string $property): bool {
    return in_array($property, self::FIELD_PROPERTIES[$type] ?? [], true);
  }
}
