<?php

defined('ABSPATH') || exit;

class Zippio_Slot_Claim {
  public const OUTCOME_SKIP = 'skip';

  public const OUTCOME_READ_FAILED = 'read_failed';

  public const OUTCOME_UNAVAILABLE = 'unavailable';

  public const OUTCOME_FREE = 'free';

  public function __construct(
    private ?Zippio_Slot_Diary $diary = null,
    private ?Zippio_Slot_Hold_Repository $holds = null,
  ) {
    $this->diary = $diary ?? zippio_slot_diary();
    $this->holds = $holds ?? zippio_slot_hold_repository();
  }

  public function diary_applies_to_form(array $form): bool {
    return zippio_servicem8_diary_check_applies($form);
  }

  /**
   * @param array<string, mixed> $form
   * @param array<string, mixed> $data
   * @param array<int, array<string, mixed>> $fields
   *
   * @return array{
   *   outcome: string,
   *   staff_uuid?: string,
   *   slot_start?: string,
   *   time_field?: string,
   *   time_label?: string,
   *   single_time_token?: bool
   * }
   */
  public function evaluate(array $form, array $data, array $fields): array {
    if (!$this->diary_applies_to_form($form)) {
      return ['outcome' => self::OUTCOME_SKIP];
    }

    $servicem8 = is_array($form['servicem8'] ?? null) ? $form['servicem8'] : [];
    $staff_uuid = trim((string) ($servicem8['staff_uuid'] ?? ''));
    if ($staff_uuid === '') {
      return ['outcome' => self::OUTCOME_SKIP];
    }

    $date_template = (string) ($servicem8['job_date'] ?? '');
    $time_template = (string) ($servicem8['job_time'] ?? '');
    $date = Zippio_Template_Sanitizer::substitute($data, $date_template);
    $raw_time = $time_template !== ''
      ? trim(Zippio_Template_Sanitizer::substitute($data, $time_template))
      : '';

    if ($raw_time === '') {
      return ['outcome' => self::OUTCOME_SKIP];
    }

    $parsed = zippio_parse_submission_datetime($date, $raw_time);
    if ($parsed === null) {
      return ['outcome' => self::OUTCOME_SKIP];
    }

    $slot_start = zippio_slot_start_from_parsed_datetime($parsed);
    if ($slot_start === null) {
      $slot_start = zippio_slot_start_from_submission_parts($date, $raw_time);
    }

    if ($slot_start === null) {
      return ['outcome' => self::OUTCOME_SKIP];
    }

    $time_field = zippio_servicem8_single_field_variable($time_template, $fields, 'time');
    $time_label = $time_field !== null
      ? zippio_field_label_for_variable($fields, $time_field)
      : '';

    $intervals = $this->diary->read_blocking_intervals($staff_uuid, false);
    if ($intervals === null) {
      return ['outcome' => self::OUTCOME_READ_FAILED];
    }

    $slot_end = zippio_slot_end_from_start($slot_start);
    if ($slot_end === null) {
      return ['outcome' => self::OUTCOME_READ_FAILED];
    }

    foreach ($intervals as $interval) {
      if (zippio_slot_interval_strings_overlap_half_open(
        $slot_start,
        $slot_end,
        (string) ($interval['start'] ?? ''),
        (string) ($interval['end'] ?? ''),
      )) {
        return [
          'outcome' => self::OUTCOME_UNAVAILABLE,
          'staff_uuid' => $staff_uuid,
          'slot_start' => $slot_start,
          'time_field' => $time_field ?? '',
          'time_label' => $time_label,
          'single_time_token' => $time_field !== null,
        ];
      }
    }

    $existing_holds = $this->holds->find_overlapping_for_staff($staff_uuid, $slot_start, $slot_end);
    if ($existing_holds !== []) {
      return [
        'outcome' => self::OUTCOME_UNAVAILABLE,
        'staff_uuid' => $staff_uuid,
        'slot_start' => $slot_start,
        'time_field' => $time_field ?? '',
        'time_label' => $time_label,
        'single_time_token' => $time_field !== null,
      ];
    }

    return [
      'outcome' => self::OUTCOME_FREE,
      'staff_uuid' => $staff_uuid,
      'slot_start' => $slot_start,
      'time_field' => $time_field ?? '',
      'time_label' => $time_label,
      'single_time_token' => $time_field !== null,
    ];
  }
}