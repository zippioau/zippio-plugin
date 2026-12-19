/**
 * AUTO-GENERATED from plugin/schema/field-types.json — do not edit.
 *
 * Regenerate: make plugin-schema-codegen
 */
export const fieldTypesSchema = {
  "version": "1.0",
  "fieldTypes": {
    "text": {
      "label": "Text Field",
      "properties": [
        "label",
        "variable",
        "placeholder",
        "is_required"
      ]
    },
    "email": {
      "label": "Email Field",
      "properties": [
        "label",
        "variable",
        "placeholder",
        "is_required"
      ]
    },
    "phone": {
      "label": "Phone Field",
      "properties": [
        "label",
        "variable",
        "placeholder",
        "is_required",
        "phone_country"
      ]
    },
    "textarea": {
      "label": "Textarea",
      "properties": [
        "label",
        "variable",
        "placeholder",
        "is_required"
      ]
    },
    "select": {
      "label": "Select Dropdown",
      "properties": [
        "label",
        "variable",
        "placeholder",
        "is_required",
        "is_show_note",
        "options"
      ]
    },
    "address": {
      "label": "Address Field with Autocomplete",
      "properties": [
        "label",
        "variable",
        "placeholder",
        "is_required"
      ]
    },
    "date": {
      "label": "Date Picker",
      "properties": [
        "label",
        "variable",
        "placeholder",
        "is_required",
        "enabled_days",
        "no_same_day"
      ]
    },
    "time": {
      "label": "Time Picker",
      "properties": [
        "label",
        "variable",
        "placeholder",
        "is_required",
        "is_show_note",
        "options",
        "minimum_notice_hours",
        "date_variable",
        "time_format"
      ]
    },
    "file": {
      "label": "File Upload",
      "properties": [
        "label",
        "variable",
        "is_required",
        "max_files"
      ]
    },
    "editor": {
      "label": "WordPress Editor",
      "properties": [
        "content"
      ]
    }
  },
  "groups": {
    "validFieldTypes": [
      "text",
      "email",
      "phone",
      "textarea",
      "select",
      "address",
      "date",
      "time",
      "file",
      "editor"
    ],
    "variableRequiredTypes": [
      "text",
      "email",
      "phone",
      "textarea",
      "select",
      "address",
      "date",
      "time",
      "file"
    ],
    "placeholderTypes": [
      "text",
      "email",
      "phone",
      "textarea",
      "select",
      "address",
      "date",
      "time"
    ]
  },
  "defaults": {
    "max_files": 10,
    "phone_country": "au",
    "time_format": "12"
  }
} as const;
