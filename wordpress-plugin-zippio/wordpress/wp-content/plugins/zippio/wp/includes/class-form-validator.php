<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

class Zippio_Form_Validator {
  private const MAX_TEXT_LENGTH = 10000;
  private const TIME_PATTERN = '^\d{2}:\d{2}$';

  public static function get_max_text_length(): int {
    return self::MAX_TEXT_LENGTH;
  }

  /**
   * Validation constraints emitted as data-* attributes on public form markup.
   *
   * @param array<string, mixed> $field
   * @return array<string, string|int>
   */
  public static function get_field_markup_constraints(array $field): array {
    $type = isset($field['type']) && is_string($field['type']) ? $field['type'] : '';
    $constraints = [];

    switch ($type) {
      case 'text':
      case 'textarea':
      case 'address':
      case 'email':
      case 'phone':
        $constraints['max_length'] = self::MAX_TEXT_LENGTH;
        break;
      case 'time':
        $constraints['pattern'] = self::TIME_PATTERN;
        break;
      case 'file':
        $constraints['max_files'] = (int) ($field['max_files'] ?? Zippio_Field_Types_Schema::DEFAULT_MAX_FILES);
        break;
    }

    if ($type === 'email') {
      $constraints['validation_type'] = 'email';
    }

    return $constraints;
  }

  /**
   * Decode, validate, sanitize, and re-encode form field JSON.
   *
   * @return array{valid: bool, fields?: string, error?: string}
   */
  public function validate_and_sanitize(mixed $fields_json): array {
    if (!is_string($fields_json)) {
      return $this->error('Form fields must be a JSON string.');
    }

    $fields = json_decode($fields_json, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
      return $this->error('Form fields contain invalid JSON.');
    }

    if (!is_array($fields)) {
      return $this->error('Form fields must be a JSON array.');
    }

    $date_field_variables = $this->collect_date_field_variables($fields);

    $sanitized_fields = [];
    $variables = [];

    foreach ($fields as $index => $field) {
      $field_number = $index + 1;

      if (!is_array($field)) {
        return $this->error(sprintf('Field %d must be an object.', $field_number));
      }

      if (empty($field['type']) || !is_string($field['type'])) {
        return $this->error(sprintf('Field %d is missing a valid type.', $field_number));
      }

      $type = sanitize_key($field['type']);
      if (!in_array($type, Zippio_Field_Types_Schema::VALID_FIELD_TYPES, true)) {
        return $this->error(sprintf('Field %d has an unsupported type: %s.', $field_number, $type));
      }

      $sanitized_field = ['type' => $type];

      if ($type === 'editor') {
        $content = isset($field['content']) && is_string($field['content']) ? $field['content'] : '';
        $sanitized_field['content'] = wp_kses_post($content);
        $sanitized_fields[] = $sanitized_field;
        continue;
      }

      if (!isset($field['label']) || !is_string($field['label']) || trim($field['label']) === '') {
        return $this->error(sprintf('Field %d is missing a label.', $field_number));
      }

      $sanitized_field['label'] = sanitize_text_field($field['label']);
      $sanitized_field['is_required'] = $this->is_field_required($field['is_required'] ?? false);

      if (in_array($type, Zippio_Field_Types_Schema::VARIABLE_REQUIRED_TYPES, true)) {
        if (!isset($field['variable']) || !is_string($field['variable'])) {
          return $this->error(sprintf('Field %d is missing a variable name.', $field_number));
        }

        $variable = sanitize_key($field['variable']);
        if ($variable === '' || !preg_match('/^[a-z0-9_]+$/', $variable)) {
          return $this->error(sprintf('Field %d has an invalid variable name.', $field_number));
        }

        if (isset($variables[$variable])) {
          return $this->error(sprintf('Duplicate variable name "%s" found in form fields.', $variable));
        }

        $variables[$variable] = true;
        $sanitized_field['variable'] = $variable;
      }

      if (in_array($type, Zippio_Field_Types_Schema::PLACEHOLDER_TYPES, true)) {
        $placeholder = isset($field['placeholder']) && is_string($field['placeholder'])
          ? sanitize_text_field($field['placeholder'])
          : '';
        $sanitized_field['placeholder'] = $placeholder;
      }

      if (Zippio_Field_Types_Schema::field_has_property($type, 'options')) {
        $sanitized_field['is_show_note'] = !empty($field['is_show_note']);

        if (!isset($field['options']) || !is_array($field['options'])) {
          return $this->error(sprintf('Field %d requires an options array.', $field_number));
        }

        $options_result = $this->sanitize_options($field['options'], $field_number, $type === 'time');
        if (!$options_result['valid']) {
          return $options_result;
        }

        $sanitized_field['options'] = $options_result['options'];
      }

      if (Zippio_Field_Types_Schema::field_has_property($type, 'enabled_days')) {
        $enabled_days_result = $this->sanitize_enabled_days(
          $field['enabled_days'] ?? [1, 2, 3, 4, 5, 6, 0],
          $field_number
        );
        if (!$enabled_days_result['valid']) {
          return $enabled_days_result;
        }

        $sanitized_field['enabled_days'] = $enabled_days_result['enabled_days'];
      }

      if (Zippio_Field_Types_Schema::field_has_property($type, 'no_same_day')) {
        $sanitized_field['no_same_day'] = $this->is_field_required($field['no_same_day'] ?? false);
      }

      if (Zippio_Field_Types_Schema::field_has_property($type, 'minimum_notice_hours')) {
        $notice_result = $this->sanitize_minimum_notice_hours(
          $field['minimum_notice_hours'] ?? null,
          $field_number
        );
        if (!$notice_result['valid']) {
          return $notice_result;
        }

        $sanitized_field['minimum_notice_hours'] = $notice_result['minimum_notice_hours'];
      }

      if (
        Zippio_Field_Types_Schema::field_has_property($type, 'date_variable')
        && count($date_field_variables) >= 2
      ) {
        $sanitized_field['date_variable'] = $this->resolve_date_variable(
          $field['date_variable'] ?? null,
          $date_field_variables
        );
      }

      if (Zippio_Field_Types_Schema::field_has_property($type, 'max_files') && isset($field['max_files'])) {
        $max_files = filter_var($field['max_files'], FILTER_VALIDATE_INT);
        if ($max_files === false || $max_files < 1) {
          return $this->error(sprintf('Field %d has an invalid max_files value.', $field_number));
        }

        $sanitized_field['max_files'] = $max_files;
      }

      if (Zippio_Field_Types_Schema::field_has_property($type, 'phone_country')) {
        $country = isset($field['phone_country']) && is_string($field['phone_country'])
          ? sanitize_key($field['phone_country'])
          : '';
        if ($country === '' || !Zippio_Phone_Countries_Schema::is_valid_country($country)) {
          $country = Zippio_Phone_Countries_Schema::DEFAULT_COUNTRY;
        }

        $sanitized_field['phone_country'] = $country;
      }

      if (Zippio_Field_Types_Schema::field_has_property($type, 'time_format')) {
        $sanitized_field['time_format'] = zippio_resolve_time_display_format($field['time_format'] ?? null);
      }

      $sanitized_fields[] = $sanitized_field;
    }

    return [
      'valid' => true,
      'fields' => wp_json_encode($sanitized_fields),
    ];
  }

  /**
   * Validate and sanitize submitted form data against the stored field schema.
   *
   * @param array<string, mixed> $data
   * @param array<int, array<string, mixed>> $fields
   * @param array<string, mixed> $uploaded_files
   * @return array{valid: bool, data?: array<string, mixed>, message?: string, field_errors?: array<string, string>}
   */
  public function validate_submission(
    mixed $data,
    mixed $fields,
    array $uploaded_files = [],
    ?\DateTimeImmutable $now = null
  ): array {
    if (!is_array($data)) {
      return [
        'valid' => false,
        'message' => 'Invalid submission data.',
        'field_errors' => [],
      ];
    }

    if (!is_array($fields)) {
      return [
        'valid' => false,
        'message' => 'Form configuration is invalid.',
        'field_errors' => [],
      ];
    }

    $site_timezone = wp_timezone();
    $now = $now ?? new \DateTimeImmutable('now', $site_timezone);
    $now = $now->setTimezone($site_timezone)->setTime(
      (int) $now->format('H'),
      (int) $now->format('i'),
      0
    );
    $site_today = $now->format('d/m/Y');

    $sanitized = ['files' => []];
    $field_errors = [];

    foreach ($fields as $field) {
      if (!is_array($field) || empty($field['type'])) {
        continue;
      }

      $type = $field['type'];
      if ($type === 'editor') {
        continue;
      }

      $variable = isset($field['variable']) && is_string($field['variable']) ? $field['variable'] : '';
      if ($variable === '') {
        continue;
      }

      $label = isset($field['label']) && is_string($field['label']) ? $field['label'] : $variable;
      $is_required = $this->is_field_required($field['is_required'] ?? false);
      $raw_value = array_key_exists($variable, $data) ? $data[$variable] : null;

      switch ($type) {
        case 'text':
          $result = $this->validate_submission_text($raw_value, $is_required, $label);
          break;

        case 'email':
          $result = $this->validate_submission_email($raw_value, $is_required, $label);
          break;

        case 'phone':
          $result = $this->validate_submission_text($raw_value, $is_required, $label);
          break;

        case 'textarea':
          $result = $this->validate_submission_textarea($raw_value, $is_required, $label);
          break;

        case 'select':
          $result = $this->validate_submission_select($raw_value, $field['options'] ?? [], $is_required, $label);
          break;

        case 'time':
          $result = $this->validate_submission_time(
            $raw_value,
            $field['options'] ?? [],
            $is_required,
            $label,
            $fields,
            $field,
            $data,
            $now
          );
          break;

        case 'date':
          $result = $this->validate_submission_date(
            $raw_value,
            $field['enabled_days'] ?? [1, 2, 3, 4, 5, 6, 0],
            $is_required,
            $label,
            $field['no_same_day'] ?? false,
            $site_today
          );
          break;

        case 'address':
          $parts_key = $variable.'_parts';
          $raw_parts = array_key_exists($parts_key, $data) ? $data[$parts_key] : null;
          $result = $this->validate_submission_address($raw_value, $raw_parts, $is_required, $label, $variable);
          break;

        case 'file':
          $result = $this->validate_submission_file($variable, $is_required, $label, $uploaded_files);
          break;

        default:
          continue 2;
      }

      if (!empty($result['error'])) {
        $field_errors[$variable] = $result['error'];
        continue;
      }

      if (array_key_exists('value', $result)) {
        $sanitized[$variable] = $result['value'];
      }

      if (array_key_exists('parts', $result)) {
        $sanitized[$variable.'_parts'] = $result['parts'];
      }
    }

    if (!empty($field_errors)) {
      return [
        'valid' => false,
        'message' => 'Please correct the highlighted fields.',
        'field_errors' => $field_errors,
      ];
    }

    return [
      'valid' => true,
      'data' => $sanitized,
    ];
  }

  /**
   * @param mixed $value
   * @return array{value?: string, error?: string}
   */
  private function validate_submission_text(mixed $value, bool $is_required, string $label): array {
    if ($this->is_empty_submission_value($value)) {
      if ($is_required) {
        return ['error' => sprintf('%s is required.', $label)];
      }

      return ['value' => ''];
    }

    if (!is_string($value) && !is_numeric($value)) {
      return ['error' => sprintf('%s must be a text value.', $label)];
    }

    $sanitized = sanitize_text_field((string) $value);
    if (strlen($sanitized) > self::MAX_TEXT_LENGTH) {
      return ['error' => sprintf('%s exceeds the maximum length.', $label)];
    }

    return ['value' => $sanitized];
  }

  /**
   * @param mixed $value
   * @return array{value?: string, error?: string}
   */
  private function validate_submission_textarea(mixed $value, bool $is_required, string $label): array {
    if ($this->is_empty_submission_value($value)) {
      if ($is_required) {
        return ['error' => sprintf('%s is required.', $label)];
      }

      return ['value' => ''];
    }

    if (!is_string($value) && !is_numeric($value)) {
      return ['error' => sprintf('%s must be a text value.', $label)];
    }

    $sanitized = sanitize_textarea_field((string) $value);
    if (strlen($sanitized) > self::MAX_TEXT_LENGTH) {
      return ['error' => sprintf('%s exceeds the maximum length.', $label)];
    }

    return ['value' => $sanitized];
  }

  /**
   * @param mixed $value
   * @return array{value?: string, error?: string}
   */
  private function validate_submission_email(mixed $value, bool $is_required, string $label): array {
    if ($this->is_empty_submission_value($value)) {
      if ($is_required) {
        return ['error' => sprintf('%s is required.', $label)];
      }

      return ['value' => ''];
    }

    if (!is_string($value) && !is_numeric($value)) {
      return ['error' => sprintf('%s must be a valid email address.', $label)];
    }

    $sanitized = sanitize_email((string) $value);
    if ($sanitized === '' || !is_email($sanitized)) {
      return ['error' => sprintf('%s must be a valid email address.', $label)];
    }

    if (strlen($sanitized) > self::MAX_TEXT_LENGTH) {
      return ['error' => sprintf('%s exceeds the maximum length.', $label)];
    }

    return ['value' => $sanitized];
  }

  /**
   * @param mixed $value
   * @param array<int, array<string, mixed>> $options
   * @return array{value?: string, error?: string}
   */
  private function validate_submission_select(mixed $value, array $options, bool $is_required, string $label): array {
    if ($this->is_empty_submission_value($value)) {
      if ($is_required) {
        return ['error' => sprintf('%s is required.', $label)];
      }

      return ['value' => ''];
    }

    if (!is_string($value) && !is_numeric($value)) {
      return ['error' => sprintf('%s has an invalid selection.', $label)];
    }

    $sanitized = sanitize_text_field((string) $value);
    if (!$this->option_value_exists($options, $sanitized)) {
      return ['error' => sprintf('%s has an invalid selection.', $label)];
    }

    return ['value' => $sanitized];
  }

  /**
   * @param mixed $value
   * @param array<int, array<string, mixed>> $options
   * @return array{value?: string, error?: string}
   */
  private function validate_submission_time(
    mixed $value,
    array $options,
    bool $is_required,
    string $label,
    array $fields,
    array $time_field,
    array $data,
    \DateTimeImmutable $now
  ): array {
    if ($this->is_empty_submission_value($value)) {
      if ($is_required) {
        return ['error' => sprintf('%s is required.', $label)];
      }

      return ['value' => ''];
    }

    if (!is_string($value) && !is_numeric($value)) {
      return ['error' => sprintf('%s has an invalid time.', $label)];
    }

    $sanitized = sanitize_text_field((string) $value);
    if (!preg_match('/^\d{2}:\d{2}$/', $sanitized)) {
      return ['error' => sprintf('%s must be a valid time (HH:MM).', $label)];
    }

    $matched_option = $this->find_option_by_value($options, $sanitized);
    if ($matched_option === null) {
      return ['error' => sprintf('%s has an invalid time.', $label)];
    }

    $paired_date_variable = zippio_time_field_paired_date_variable($fields, $time_field);
    if ($paired_date_variable === null) {
      return ['value' => $sanitized];
    }

    if (!array_key_exists($paired_date_variable, $data) || $this->is_empty_submission_value($data[$paired_date_variable])) {
      return ['value' => $sanitized];
    }

    $site_timezone = wp_timezone();
    $paired_date = DateTimeImmutable::createFromFormat(
      '!d/m/Y',
      trim((string) $data[$paired_date_variable]),
      $site_timezone
    );
    if ($paired_date === false) {
      return ['value' => $sanitized];
    }

    $selected_date_day = (int) $paired_date->format('w');
    $enabled_days = $matched_option['enabled_days'] ?? [];
    if (is_array($enabled_days) && !empty($enabled_days) && !in_array($selected_date_day, $enabled_days, true)) {
      return ['error' => sprintf('%s is not available for the selected date.', $label)];
    }

    $minimum_notice_hours = zippio_read_minimum_notice_hours($time_field['minimum_notice_hours'] ?? null);

    $paired_date_dmy = $paired_date->format('d/m/Y');
    if (!$this->is_submission_slot_bookable($paired_date_dmy, $sanitized, $minimum_notice_hours, $now)) {
      return ['error' => sprintf('%s is not available. Choose a later time.', $label)];
    }

    return ['value' => $sanitized];
  }

  /**
   * @param mixed $value
   * @param int[] $enabled_days
   * @return array{value?: string, error?: string}
   */
  private function validate_submission_date(
    mixed $value,
    array $enabled_days,
    bool $is_required,
    string $label,
    mixed $no_same_day,
    string $site_today
  ): array {
    if ($this->is_empty_submission_value($value)) {
      if ($is_required) {
        return ['error' => sprintf('%s is required.', $label)];
      }

      return ['value' => ''];
    }

    if (!is_string($value) && !is_numeric($value)) {
      return ['error' => sprintf('%s must be a valid date.', $label)];
    }

    $parsed = $this->parse_submission_date((string) $value);
    if ($parsed === null) {
      return ['error' => sprintf('%s must be a valid date.', $label)];
    }

    $site_timezone = wp_timezone();
    $submitted = DateTimeImmutable::createFromFormat(
      '!d/m/Y',
      $parsed->format('d/m/Y'),
      $site_timezone
    );
    $today = DateTimeImmutable::createFromFormat('!d/m/Y', $site_today, $site_timezone);
    if ($submitted === false || $today === false) {
      return ['error' => sprintf('%s must be a valid date.', $label)];
    }

    if ($submitted < $today) {
      return ['error' => sprintf('%s is not available. Choose a later date.', $label)];
    }

    if ($this->is_field_required($no_same_day) && $submitted->format('d/m/Y') === $site_today) {
      return ['error' => sprintf('%s is not available. Choose a later date.', $label)];
    }

    $day_of_week = (int) $submitted->format('w');
    $allowed_days = is_array($enabled_days) ? $enabled_days : [1, 2, 3, 4, 5, 6, 0];
    if (!in_array($day_of_week, $allowed_days, true)) {
      return ['error' => sprintf('%s is not available on the selected day.', $label)];
    }

    return ['value' => $submitted->format('d/m/Y')];
  }

  /**
   * @param mixed $value
   * @param mixed $parts
   * @return array{value?: string, parts?: array<string, string>, error?: string}
   */
  private function validate_submission_address(mixed $value, mixed $parts, bool $is_required, string $label, string $variable): array {
    if ($this->is_empty_submission_value($value)) {
      if ($is_required) {
        return ['error' => sprintf('%s is required.', $label)];
      }

      return ['value' => ''];
    }

    if (!is_string($value) && !is_numeric($value)) {
      return ['error' => sprintf('%s must be a valid address.', $label)];
    }

    $sanitized = sanitize_text_field((string) $value);
    if (strlen($sanitized) > self::MAX_TEXT_LENGTH) {
      return ['error' => sprintf('%s exceeds the maximum length.', $label)];
    }

    $result = ['value' => $sanitized];

    if ($parts === null || $parts === '' || $parts === []) {
      return $result;
    }

    if (!is_array($parts)) {
      return ['error' => sprintf('%s address details are invalid.', $label)];
    }

    $sanitized_parts = $this->sanitize_address_parts($parts);
    if ($sanitized_parts === null) {
      return ['error' => sprintf('%s address details are invalid.', $label)];
    }

    if (!empty($sanitized_parts)) {
      $result['parts'] = $sanitized_parts;
    }

    return $result;
  }

  /**
   * @return array{error?: string}
   */
  private function validate_submission_file(string $variable, bool $is_required, string $label, array $uploaded_files): array {
    if (!$is_required) {
      return [];
    }

    if (!$this->has_uploaded_file($variable, $uploaded_files)) {
      return ['error' => sprintf('%s is required.', $label)];
    }

    return [];
  }

  private function is_submission_slot_bookable(
    string $date_dmy,
    string $time_hm,
    int $minimum_notice_hours,
    \DateTimeImmutable $now
  ): bool {
    $site_timezone = wp_timezone();
    $earliest = $now->modify('+'.$minimum_notice_hours.' hours');
    $slot = DateTimeImmutable::createFromFormat('!d/m/Y H:i', $date_dmy.' '.$time_hm, $site_timezone);
    if ($slot === false) {
      return false;
    }

    return $slot >= $earliest;
  }

  /**
   * Accept boolean true or legacy serialized '1' / integer 1.
   *
   * @param mixed $value
   */
  private function is_field_required(mixed $value): bool {
    return $value === true || $value === '1' || $value === 1;
  }

  /**
   * @param array<int, mixed> $fields
   * @return list<string>
   */
  private function collect_date_field_variables(array $fields): array {
    $date_variables = [];

    foreach ($fields as $field) {
      if (!is_array($field) || ($field['type'] ?? '') !== 'date') {
        continue;
      }

      if (!isset($field['variable']) || !is_string($field['variable'])) {
        continue;
      }

      $variable = sanitize_key($field['variable']);
      if ($variable === '' || !preg_match('/^[a-z0-9_]+$/', $variable)) {
        continue;
      }

      $date_variables[] = $variable;
    }

    return $date_variables;
  }

  /**
   * @param list<string> $date_field_variables
   */
  private function resolve_date_variable(mixed $submitted, array $date_field_variables): string {
    if ($date_field_variables === []) {
      return '';
    }

    if (is_string($submitted)) {
      $candidate = sanitize_key($submitted);
      if ($candidate !== '' && in_array($candidate, $date_field_variables, true)) {
        return $candidate;
      }
    }

    return $date_field_variables[0];
  }

  /**
   * @return array{valid: bool, minimum_notice_hours?: int, error?: string}
   */
  private function sanitize_minimum_notice_hours(mixed $value, int $field_number): array {
    if ($value === null || $value === false) {
      return ['valid' => true, 'minimum_notice_hours' => 0];
    }

    if (is_string($value) && trim($value) === '') {
      return ['valid' => true, 'minimum_notice_hours' => 0];
    }

    if (is_int($value)) {
      if ($value < 0) {
        return $this->error(sprintf('Field %d has an invalid minimum_notice_hours value.', $field_number));
      }

      return ['valid' => true, 'minimum_notice_hours' => $value];
    }

    if (is_float($value)) {
      if ($value < 0 || (float) (int) $value !== $value) {
        return $this->error(sprintf('Field %d has an invalid minimum_notice_hours value.', $field_number));
      }

      return ['valid' => true, 'minimum_notice_hours' => (int) $value];
    }

    if (is_string($value)) {
      if (!preg_match('/^-?\d+$/', trim($value))) {
        return $this->error(sprintf('Field %d has an invalid minimum_notice_hours value.', $field_number));
      }

      $hours = (int) $value;
      if ($hours < 0) {
        return $this->error(sprintf('Field %d has an invalid minimum_notice_hours value.', $field_number));
      }

      return ['valid' => true, 'minimum_notice_hours' => $hours];
    }

    return $this->error(sprintf('Field %d has an invalid minimum_notice_hours value.', $field_number));
  }

  /**
   * @param mixed $value
   */
  private function is_empty_submission_value(mixed $value): bool {
    if ($value === null || $value === false) {
      return true;
    }

    if (is_string($value) && trim($value) === '') {
      return true;
    }

    if (is_array($value) && empty($value)) {
      return true;
    }

    return false;
  }

  /**
   * @return DateTime|null
   */
  private function parse_submission_date(string $value): ?DateTime {
    $value = trim($value);
    if ($value === '') {
      return null;
    }

    $date = DateTime::createFromFormat('!d/m/Y', $value);
    if ($date instanceof DateTime) {
      $errors = DateTime::getLastErrors();
      if (empty($errors['warning_count']) && empty($errors['error_count'])) {
        return $date;
      }
    }

    return null;
  }

  /**
   * @param array<int, array<string, mixed>> $options
   */
  private function option_value_exists(array $options, string $value): bool {
    return $this->find_option_by_value($options, $value) !== null;
  }

  /**
   * @param array<int, array<string, mixed>> $options
   * @return array<string, mixed>|null
   */
  private function find_option_by_value(array $options, string $value): ?array {
    if (!is_array($options)) {
      return null;
    }

    foreach ($options as $option) {
      if (!is_array($option) || !isset($option['value']) || !is_string($option['value'])) {
        continue;
      }

      if ($option['value'] === $value) {
        return $option;
      }
    }

    return null;
  }

  /**
   * @return array<string, string>|null
   */
  private function sanitize_address_parts(array $parts): ?array {
    $sanitized = [];

    foreach ($parts as $key => $value) {
      if (!is_string($key) || !preg_match('/^[a-z0-9_]+$/', $key)) {
        return null;
      }

      if (is_string($value) || is_numeric($value)) {
        $sanitized[$key] = sanitize_text_field((string) $value);
        continue;
      }

      return null;
    }

    return $sanitized;
  }

  /**
   * @param array<string, mixed> $uploaded_files
   */
  private function has_uploaded_file(string $variable, array $uploaded_files): bool {
    if (!isset($uploaded_files[$variable]) || !is_array($uploaded_files[$variable])) {
      return false;
    }

    $file = $uploaded_files[$variable];
    if (empty($file['tmp_name'])) {
      return false;
    }

    if (is_array($file['tmp_name'])) {
      foreach ($file['tmp_name'] as $tmp_name) {
        if (!empty($tmp_name)) {
          return true;
        }
      }

      return false;
    }

    return !empty($file['tmp_name']);
  }

  /**
   * @return array{valid: bool, options?: array<int, array<string, mixed>>, error?: string}
   */
  private function sanitize_options(array $options, int $field_number, bool $include_enabled_days): array {
    $sanitized_options = [];

    foreach ($options as $option_index => $option) {
      if (!is_array($option)) {
        return $this->error(sprintf('Field %d option %d must be an object.', $field_number, $option_index + 1));
      }

      if (!isset($option['value']) || !is_string($option['value']) || trim($option['value']) === '') {
        continue;
      }

      $raw_value = sanitize_text_field($option['value']);
      $normalized_value = $raw_value;
      if ($include_enabled_days) {
        $canonical = zippio_normalize_time_option_value($raw_value);
        if ($canonical === null) {
          return $this->error(
            sprintf('Field %d option %d must be a valid time.', $field_number, $option_index + 1)
          );
        }

        $normalized_value = $canonical;
      }

      $sanitized_option = [
        'value' => $normalized_value,
        'note' => isset($option['note']) && is_string($option['note'])
          ? sanitize_text_field($option['note'])
          : '',
      ];

      if ($include_enabled_days) {
        $enabled_days_result = $this->sanitize_enabled_days($option['enabled_days'] ?? [], $field_number, $option_index + 1);
        if (!$enabled_days_result['valid']) {
          return $enabled_days_result;
        }

        $sanitized_option['enabled_days'] = $enabled_days_result['enabled_days'];
      }

      $sanitized_options[] = $sanitized_option;
    }

    if ($include_enabled_days && count($sanitized_options) > 1) {
      usort(
        $sanitized_options,
        static function (array $left, array $right): int {
          return strcmp($left['value'], $right['value']);
        }
      );
    }

    return [
      'valid' => true,
      'options' => $sanitized_options,
    ];
  }

  /**
   * @return array{valid: bool, enabled_days?: int[], error?: string}
   */
  private function sanitize_enabled_days(mixed $enabled_days, int $field_number, ?int $option_number = null): array {
    if (!is_array($enabled_days)) {
      $target = $option_number === null
        ? sprintf('Field %d enabled_days', $field_number)
        : sprintf('Field %d option %d enabled_days', $field_number, $option_number);

      return $this->error(sprintf('%s must be an array.', $target));
    }

    $sanitized_days = [];

    foreach ($enabled_days as $day) {
      if (!is_int($day) && !(is_string($day) && ctype_digit($day))) {
        $target = $option_number === null
          ? sprintf('Field %d enabled_days', $field_number)
          : sprintf('Field %d option %d enabled_days', $field_number, $option_number);

        return $this->error(sprintf('%s must contain integers from 0 to 6.', $target));
      }

      $day_value = (int) $day;
      if ($day_value < 0 || $day_value > 6) {
        $target = $option_number === null
          ? sprintf('Field %d enabled_days', $field_number)
          : sprintf('Field %d option %d enabled_days', $field_number, $option_number);

        return $this->error(sprintf('%s must contain integers from 0 to 6.', $target));
      }

      if (!in_array($day_value, $sanitized_days, true)) {
        $sanitized_days[] = $day_value;
      }
    }

    return [
      'valid' => true,
      'enabled_days' => $sanitized_days,
    ];
  }

  /**
   * @return array{valid: false, error: string}
   */
  private function error(string $message): array {
    return [
      'valid' => false,
      'error' => $message,
    ];
  }
}
