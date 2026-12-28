<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Form_Validator;

/**
 * @covers \Zippio_Form_Validator
 */
class FormValidatorTest extends TestCase {
  private Zippio_Form_Validator $validator;

  protected function setUp(): void {
    parent::setUp();
    zippio_test_set_option('timezone_string', 'Australia/Melbourne');
    $this->validator = new Zippio_Form_Validator();
  }

  /**
   * @return array<string, array{0: mixed, 1: bool}>
   */
  public static function isFieldRequiredProvider(): array {
    return [
      'boolean true' => [true, true],
      'string one' => ['1', true],
      'integer one' => [1, true],
      'boolean false' => [false, false],
      'string zero' => ['0', false],
      'integer zero' => [0, false],
      'string true' => ['true', false],
      'null' => [null, false],
    ];
  }

  /**
   * @dataProvider isFieldRequiredProvider
   */
  public function test_validate_and_sanitize_normalizes_is_required(mixed $value, bool $expected): void {
    $fields = wp_json_encode([
      ['type' => 'text', 'label' => 'Test', 'variable' => 'test', 'is_required' => $value],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertTrue($result['valid']);
    $decoded = json_decode($result['fields'], true);
    $this->assertSame($expected, $decoded[0]['is_required']);
  }

  public function test_validate_and_sanitize_rejects_non_string_input(): void {
    $result = $this->validator->validate_and_sanitize([]);

    $this->assertFalse($result['valid']);
    $this->assertSame('Form fields must be a JSON string.', $result['error']);
  }

  public function test_validate_and_sanitize_rejects_invalid_json(): void {
    $result = $this->validator->validate_and_sanitize('{invalid');

    $this->assertFalse($result['valid']);
    $this->assertSame('Form fields contain invalid JSON.', $result['error']);
  }

  public function test_validate_and_sanitize_accepts_valid_text_field(): void {
    $fields = wp_json_encode([
      [
        'type' => 'text',
        'label' => 'Name',
        'variable' => 'name',
        'is_required' => true,
        'placeholder' => 'Your name',
      ],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertTrue($result['valid']);
    $this->assertIsString($result['fields']);

    $decoded = json_decode($result['fields'], true);
    $this->assertSame('text', $decoded[0]['type']);
    $this->assertSame('name', $decoded[0]['variable']);
    $this->assertTrue($decoded[0]['is_required']);
    $this->assertSame('Your name', $decoded[0]['placeholder']);
  }

  public function test_validate_and_sanitize_rejects_duplicate_variables(): void {
    $fields = wp_json_encode([
      ['type' => 'text', 'label' => 'First', 'variable' => 'dup'],
      ['type' => 'email', 'label' => 'Second', 'variable' => 'dup'],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertFalse($result['valid']);
    $this->assertSame('Duplicate variable name "dup" found in form fields.', $result['error']);
  }

  public function test_validate_and_sanitize_requires_select_options(): void {
    $fields = wp_json_encode([
      ['type' => 'select', 'label' => 'Choice', 'variable' => 'choice'],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertFalse($result['valid']);
    $this->assertSame('Field 1 requires an options array.', $result['error']);
  }

  public function test_validate_and_sanitize_accepts_phone_field_with_country(): void {
    $fields = wp_json_encode([
      [
        'type' => 'phone',
        'label' => 'Phone',
        'variable' => 'phone',
        'is_required' => true,
        'phone_country' => 'ru',
      ],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertTrue($result['valid']);
    $decoded = json_decode($result['fields'], true);
    $this->assertSame('phone', $decoded[0]['type']);
    $this->assertSame('ru', $decoded[0]['phone_country']);
  }

  public function test_validate_and_sanitize_defaults_invalid_phone_country(): void {
    $fields = wp_json_encode([
      [
        'type' => 'phone',
        'label' => 'Phone',
        'variable' => 'phone',
        'phone_country' => 'invalid',
      ],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertTrue($result['valid']);
    $decoded = json_decode($result['fields'], true);
    $this->assertSame('au', $decoded[0]['phone_country']);
  }

  public function test_validate_and_sanitize_accepts_file_field_with_variable(): void {
    $fields = wp_json_encode([
      [
        'type' => 'file',
        'label' => 'Resume',
        'variable' => 'resume',
        'is_required' => true,
      ],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertTrue($result['valid']);
    $this->assertIsString($result['fields']);

    $decoded = json_decode($result['fields'], true);
    $this->assertSame('file', $decoded[0]['type']);
    $this->assertSame('resume', $decoded[0]['variable']);
    $this->assertTrue($decoded[0]['is_required']);
  }

  public function test_validate_and_sanitize_rejects_file_field_missing_variable(): void {
    $fields = wp_json_encode([
      ['type' => 'file', 'label' => 'Resume', 'is_required' => true],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertFalse($result['valid']);
    $this->assertSame('Field 1 is missing a variable name.', $result['error']);
  }

  public function test_validate_and_sanitize_rejects_file_field_with_invalid_variable(): void {
    $fields = wp_json_encode([
      ['type' => 'file', 'label' => 'Resume', 'variable' => 'Bad-Name'],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertFalse($result['valid']);
    $this->assertSame('Field 1 has an invalid variable name.', $result['error']);
  }

  public function test_validate_and_sanitize_accepts_file_field_with_max_files(): void {
    $fields = wp_json_encode([
      [
        'type' => 'file',
        'label' => 'Resume',
        'variable' => 'resume',
        'is_required' => true,
        'max_files' => 3,
      ],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertTrue($result['valid']);
    $decoded = json_decode($result['fields'], true);
    $this->assertSame(3, $decoded[0]['max_files']);
  }

  public function test_validate_and_sanitize_rejects_file_field_with_invalid_max_files(): void {
    $fields = wp_json_encode([
      [
        'type' => 'file',
        'label' => 'Resume',
        'variable' => 'resume',
        'max_files' => 0,
      ],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertFalse($result['valid']);
    $this->assertSame('Field 1 has an invalid max_files value.', $result['error']);
  }

  public function test_validate_and_sanitize_normalizes_legacy_required_values(): void {
    $fields = wp_json_encode([
      ['type' => 'text', 'label' => 'Legacy', 'variable' => 'legacy', 'is_required' => '1'],
      ['type' => 'text', 'label' => 'Optional', 'variable' => 'optional', 'is_required' => 0],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertTrue($result['valid']);
    $decoded = json_decode($result['fields'], true);
    $this->assertTrue($decoded[0]['is_required']);
    $this->assertFalse($decoded[1]['is_required']);
  }

  /**
   * @return array<string, array{0: mixed, 1: bool}>
   */
  public static function noSameDayProvider(): array {
    return [
      'missing defaults false' => [null, false],
      'false' => [false, false],
      'true' => [true, true],
      'string one' => ['1', true],
      'integer one' => [1, true],
      'string zero' => ['0', false],
      'string true' => ['true', false],
    ];
  }

  /**
   * @dataProvider noSameDayProvider
   */
  public function test_validate_and_sanitize_stores_no_same_day_on_date_fields(mixed $value, bool $expected): void {
    $field = [
      'type' => 'date',
      'label' => 'Date',
      'variable' => 'appointment_date',
      'enabled_days' => [1, 2, 3, 4, 5],
    ];
    if ($value !== null) {
      $field['no_same_day'] = $value;
    }

    $result = $this->validator->validate_and_sanitize(wp_json_encode([$field]));

    $this->assertTrue($result['valid']);
    $decoded = json_decode($result['fields'], true);
    $this->assertSame($expected, $decoded[0]['no_same_day']);
  }

  public function test_validate_and_sanitize_sorts_time_picker_options_ascending(): void {
    $fields = wp_json_encode([
      [
        'type' => 'time',
        'label' => 'Time',
        'variable' => 'appointment_time',
        'options' => [
          ['value' => '17:00', 'note' => 'late', 'enabled_days' => [1]],
          ['value' => '09:00', 'note' => 'early', 'enabled_days' => [2]],
          ['value' => '12:30', 'note' => 'mid', 'enabled_days' => [3]],
        ],
      ],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertTrue($result['valid']);
    $decoded = json_decode($result['fields'], true);
    $this->assertSame(
      ['09:00', '12:30', '17:00'],
      array_column($decoded[0]['options'], 'value')
    );
    $this->assertSame(['early', 'mid', 'late'], array_column($decoded[0]['options'], 'note'));
  }

  public function test_validate_and_sanitize_stores_minimum_notice_hours_on_time_fields(): void {
    $fields = wp_json_encode([
      [
        'type' => 'time',
        'label' => 'Time',
        'variable' => 'appointment_time',
        'options' => [['value' => '09:00', 'note' => '']],
      ],
      [
        'type' => 'time',
        'label' => 'Other',
        'variable' => 'other_time',
        'options' => [['value' => '09:00', 'note' => '']],
        'minimum_notice_hours' => 4,
      ],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertTrue($result['valid']);
    $decoded = json_decode($result['fields'], true);
    $this->assertSame(0, $decoded[0]['minimum_notice_hours']);
    $this->assertSame(4, $decoded[1]['minimum_notice_hours']);
  }

  /**
   * @return array<string, mixed>
   */
  public static function invalidMinimumNoticeProvider(): array {
    return [
      'negative integer' => [-1],
      'negative string' => ['-1'],
      'fraction' => [1.5],
      'fraction string' => ['1.5'],
      'non numeric' => ['soon'],
    ];
  }

  /**
   * @dataProvider invalidMinimumNoticeProvider
   */
  public function test_validate_and_sanitize_rejects_invalid_minimum_notice_hours(mixed $value): void {
    $fields = wp_json_encode([
      [
        'type' => 'time',
        'label' => 'Time',
        'variable' => 'appointment_time',
        'options' => [['value' => '09:00', 'note' => '']],
        'minimum_notice_hours' => $value,
      ],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertFalse($result['valid']);
    $this->assertSame('Field 1 has an invalid minimum_notice_hours value.', $result['error']);
  }

  public function test_validate_and_sanitize_omits_date_variable_when_only_one_date_field(): void {
    $fields = wp_json_encode([
      [
        'type' => 'date',
        'label' => 'Date',
        'variable' => 'preferred_date',
        'enabled_days' => [1, 2, 3, 4, 5],
      ],
      [
        'type' => 'time',
        'label' => 'Time',
        'variable' => 'preferred_time',
        'options' => [['value' => '09:00', 'note' => '']],
        'date_variable' => 'preferred_date',
      ],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertTrue($result['valid']);
    $decoded = json_decode($result['fields'], true);
    $this->assertArrayNotHasKey('date_variable', $decoded[1]);
  }

  public function test_validate_and_sanitize_resolves_date_variable_for_two_date_fields(): void {
    $fields = wp_json_encode([
      [
        'type' => 'date',
        'label' => 'First',
        'variable' => 'first_date',
        'enabled_days' => [1, 2, 3, 4, 5],
      ],
      [
        'type' => 'date',
        'label' => 'Second',
        'variable' => 'second_date',
        'enabled_days' => [1, 2, 3, 4, 5],
      ],
      [
        'type' => 'time',
        'label' => 'Time',
        'variable' => 'appointment_time',
        'options' => [['value' => '09:00', 'note' => '']],
      ],
      [
        'type' => 'time',
        'label' => 'Paired',
        'variable' => 'paired_time',
        'options' => [['value' => '09:00', 'note' => '']],
        'date_variable' => 'second_date',
      ],
      [
        'type' => 'time',
        'label' => 'Fallback',
        'variable' => 'fallback_time',
        'options' => [['value' => '09:00', 'note' => '']],
        'date_variable' => 'unknown_date',
      ],
    ]);

    $result = $this->validator->validate_and_sanitize($fields);

    $this->assertTrue($result['valid']);
    $decoded = json_decode($result['fields'], true);
    $this->assertSame('first_date', $decoded[2]['date_variable']);
    $this->assertSame('second_date', $decoded[3]['date_variable']);
    $this->assertSame('first_date', $decoded[4]['date_variable']);
  }

  public function test_validate_submission_rejects_non_array_data(): void {
    $result = $this->validator->validate_submission('bad', []);

    $this->assertFalse($result['valid']);
    $this->assertSame('Invalid submission data.', $result['message']);
  }

  public function test_validate_submission_required_text_field(): void {
    $fields = [
      ['type' => 'text', 'label' => 'Name', 'variable' => 'name', 'is_required' => true],
    ];

    $result = $this->validator->validate_submission([], $fields);

    $this->assertFalse($result['valid']);
    $this->assertSame('Name is required.', $result['field_errors']['name']);
  }

  public function test_validate_submission_accepts_valid_text_field(): void {
    $fields = [
      ['type' => 'text', 'label' => 'Name', 'variable' => 'name', 'is_required' => true],
    ];

    $result = $this->validator->validate_submission(['name' => 'Jane Doe'], $fields);

    $this->assertTrue($result['valid']);
    $this->assertSame('Jane Doe', $result['data']['name']);
  }

  public function test_validate_submission_rejects_invalid_email(): void {
    $fields = [
      ['type' => 'email', 'label' => 'Email', 'variable' => 'email', 'is_required' => true],
    ];

    $result = $this->validator->validate_submission(['email' => 'not-an-email'], $fields);

    $this->assertFalse($result['valid']);
    $this->assertSame('Email must be a valid email address.', $result['field_errors']['email']);
  }

  public function test_validate_submission_select_whitelist(): void {
    $fields = [
      [
        'type' => 'select',
        'label' => 'Service',
        'variable' => 'service',
        'is_required' => true,
        'options' => [
          ['value' => 'repair', 'note' => ''],
          ['value' => 'install', 'note' => ''],
        ],
      ],
    ];

    $invalid = $this->validator->validate_submission(['service' => 'unknown'], $fields);
    $this->assertFalse($invalid['valid']);
    $this->assertSame('Service has an invalid selection.', $invalid['field_errors']['service']);

    $valid = $this->validator->validate_submission(['service' => 'repair'], $fields);
    $this->assertTrue($valid['valid']);
    $this->assertSame('repair', $valid['data']['service']);
  }

  public function test_validate_submission_time_whitelist_and_format(): void {
    $fields = [
      [
        'type' => 'time',
        'label' => 'Appointment',
        'variable' => 'appointment_time',
        'is_required' => true,
        'options' => [
          ['value' => '09:00', 'note' => '', 'enabled_days' => [1, 2, 3, 4, 5]],
        ],
      ],
    ];

    $invalid_format = $this->validator->validate_submission(['appointment_time' => '9am'], $fields);
    $this->assertFalse($invalid_format['valid']);
    $this->assertSame('Appointment must be a valid time (HH:MM).', $invalid_format['field_errors']['appointment_time']);

    $invalid_option = $this->validator->validate_submission(['appointment_time' => '10:00'], $fields);
    $this->assertFalse($invalid_option['valid']);
    $this->assertSame('Appointment has an invalid time.', $invalid_option['field_errors']['appointment_time']);

    $valid = $this->validator->validate_submission(['appointment_time' => '09:00'], $fields);
    $this->assertTrue($valid['valid']);
    $this->assertSame('09:00', $valid['data']['appointment_time']);
  }

  public function test_validate_submission_time_respects_selected_date_day(): void {
    $fields = [
      [
        'type' => 'date',
        'label' => 'Date',
        'variable' => 'appointment_date',
        'is_required' => true,
        'enabled_days' => [0, 1, 2, 3, 4, 5, 6],
      ],
      [
        'type' => 'time',
        'label' => 'Time',
        'variable' => 'appointment_time',
        'is_required' => true,
        'options' => [
          ['value' => '09:00', 'note' => '', 'enabled_days' => [1]],
        ],
      ],
    ];

    $clock = new \DateTimeImmutable('2026-08-16 08:00:00', new \DateTimeZone('Australia/Melbourne'));

    // 17/08/2026 is a Monday (day 1).
    $valid = $this->validator->validate_submission(
      ['appointment_date' => '17/08/2026', 'appointment_time' => '09:00'],
      $fields,
      [],
      $clock
    );
    $this->assertTrue($valid['valid']);

    // 16/08/2026 is a Sunday (day 0).
    $invalid = $this->validator->validate_submission(
      ['appointment_date' => '16/08/2026', 'appointment_time' => '09:00'],
      $fields,
      [],
      $clock
    );
    $this->assertFalse($invalid['valid']);
    $this->assertSame('Time is not available for the selected date.', $invalid['field_errors']['appointment_time']);
  }

  public function test_validate_submission_address_parts_contract(): void {
    $fields = [
      ['type' => 'address', 'label' => 'Address', 'variable' => 'address', 'is_required' => true],
    ];

    $invalid_parts = $this->validator->validate_submission(
      ['address' => '123 Main St', 'address_parts' => 'bad'],
      $fields
    );
    $this->assertFalse($invalid_parts['valid']);
    $this->assertSame('Address address details are invalid.', $invalid_parts['field_errors']['address']);

    $valid = $this->validator->validate_submission(
      [
        'address' => '123 Main St',
        'address_parts' => ['street' => 'Main St', 'city' => 'Sydney'],
      ],
      $fields
    );
    $this->assertTrue($valid['valid']);
    $this->assertSame('123 Main St', $valid['data']['address']);
    $this->assertSame(
      ['street' => 'Main St', 'city' => 'Sydney'],
      $valid['data']['address_parts']
    );
  }

  public function test_validate_submission_required_file_missing(): void {
    $fields = [
      ['type' => 'file', 'label' => 'Resume', 'variable' => 'resume', 'is_required' => true],
    ];

    $result = $this->validator->validate_submission([], $fields, []);

    $this->assertFalse($result['valid']);
    $this->assertSame('Resume is required.', $result['field_errors']['resume']);
  }

  public function test_validate_submission_accepts_required_file_upload(): void {
    $fields = [
      ['type' => 'file', 'label' => 'Resume', 'variable' => 'resume', 'is_required' => true],
    ];
    $uploaded_files = [
      'resume' => [
        'name' => 'resume.pdf',
        'type' => 'application/pdf',
        'tmp_name' => '/tmp/php123',
        'error' => UPLOAD_ERR_OK,
        'size' => 1024,
      ],
    ];

    $result = $this->validator->validate_submission([], $fields, $uploaded_files);

    $this->assertTrue($result['valid']);
  }

  public function test_validate_submission_accepts_optional_file_without_upload(): void {
    $fields = [
      ['type' => 'file', 'label' => 'Resume', 'variable' => 'resume', 'is_required' => false],
    ];

    $result = $this->validator->validate_submission([], $fields, []);

    $this->assertTrue($result['valid']);
  }

  public function test_validate_submission_rejects_required_file_with_empty_upload(): void {
    $fields = [
      ['type' => 'file', 'label' => 'Resume', 'variable' => 'resume', 'is_required' => true],
    ];
    $uploaded_files = [
      'resume' => [
        'name' => '',
        'type' => '',
        'tmp_name' => '',
        'error' => UPLOAD_ERR_NO_FILE,
        'size' => 0,
      ],
    ];

    $result = $this->validator->validate_submission([], $fields, $uploaded_files);

    $this->assertFalse($result['valid']);
    $this->assertSame('Resume is required.', $result['field_errors']['resume']);
  }

  /**
   * @param array<int, array<string, mixed>>|null $fields
   * @param array<string, string> $expected_errors
   *
   * @dataProvider frozenMinimumNoticeSubmissionProvider
   */
  public function test_frozen_minimum_notice_submissions(
    string $clock_time,
    int $notice_hours,
    bool $no_same_day,
    array $data,
    bool $expect_valid,
    array $expected_errors,
    ?array $fields = null,
  ): void {
    $fields ??= $this->demoBookingFields(
      $no_same_day ? ['no_same_day' => true] : [],
      $notice_hours > 0 ? ['minimum_notice_hours' => $notice_hours] : [],
    );

    $clock = $this->frozenClock($clock_time);
    $result = $this->validator->validate_submission($data, $fields, [], $clock);

    $this->assertSame($expect_valid, $result['valid']);
  foreach ($expected_errors as $variable => $message) {
      $this->assertSame($message, $result['field_errors'][$variable] ?? null);
    }
    if ($expected_errors === []) {
      $this->assertSame([], $result['field_errors'] ?? []);
    }
  }

  /**
   * @return array<string, array<mixed>>
   */
  public static function frozenMinimumNoticeSubmissionProvider(): array {
    return [
      'row 1 past slot today' => [
        '15:00:00', 0, false,
        ['preferred_date' => '02/12/2026', 'preferred_time' => '09:00'],
        false,
        ['preferred_time' => 'Preferred Time is not available. Choose a later time.'],
      ],
      'row 2 tomorrow morning' => [
        '15:00:00', 0, false,
        ['preferred_date' => '03/12/2026', 'preferred_time' => '09:00'],
        true,
        [],
      ],
      'row 3 twenty four hour notice' => [
        '15:00:00', 24, false,
        ['preferred_date' => '03/12/2026', 'preferred_time' => '09:00'],
        false,
        ['preferred_time' => 'Preferred Time is not available. Choose a later time.'],
      ],
      'row 4 exact notice boundary' => [
        '09:00:00', 24, false,
        ['preferred_date' => '03/12/2026', 'preferred_time' => '09:00'],
        true,
        [],
      ],
      'row 5 truncate seconds' => [
        '09:00:30', 0, false,
        ['preferred_date' => '02/12/2026', 'preferred_time' => '09:00'],
        true,
        [],
      ],
      'row 6 no same day' => [
        '08:00:00', 0, true,
        ['preferred_date' => '02/12/2026'],
        false,
        ['preferred_date' => 'Preferred Date is not available. Choose a later date.'],
      ],
      'row 7 time only' => [
        '15:00:00', 24, false,
        ['preferred_time' => '09:00'],
        true,
        [],
      ],
      'row 8 yesterday' => [
        '15:00:00', 0, false,
        ['preferred_date' => '01/12/2026', 'preferred_time' => '09:00'],
        false,
        [
          'preferred_date' => 'Preferred Date is not available. Choose a later date.',
          'preferred_time' => 'Preferred Time is not available. Choose a later time.',
        ],
      ],
      'row 9 weekend date' => [
        '15:00:00', 0, false,
        ['preferred_date' => '05/12/2026', 'preferred_time' => '09:00'],
        false,
        ['preferred_date' => 'Preferred Date is not available on the selected day.'],
      ],
      'row 10 no date field on form' => [
        '15:00:00', 24, false,
        ['preferred_time' => '09:00'],
        true,
        [],
        [
          [
            'type' => 'time',
            'label' => 'Preferred Time',
            'variable' => 'preferred_time',
            'options' => [
              ['value' => '09:00', 'note' => '', 'enabled_days' => [1, 2, 3, 4, 5]],
            ],
          ],
        ],
      ],
      'row 11 unpaired date saved' => [
        '08:00:00', 0, false,
        ['first_date' => '02/12/2026'],
        true,
        [],
        [
          [
            'type' => 'date',
            'label' => 'First',
            'variable' => 'first_date',
            'enabled_days' => [1, 2, 3, 4, 5],
          ],
          [
            'type' => 'date',
            'label' => 'Second',
            'variable' => 'second_date',
            'enabled_days' => [1, 2, 3, 4, 5],
          ],
          [
            'type' => 'time',
            'label' => 'Preferred Time',
            'variable' => 'preferred_time',
            'options' => [
              ['value' => '09:00', 'note' => '', 'enabled_days' => [1, 2, 3, 4, 5]],
            ],
            'date_variable' => 'second_date',
          ],
        ],
      ],
      'row 12 stale date variable' => [
        '15:00:00', 0, false,
        ['preferred_date' => '02/12/2026', 'preferred_time' => '09:00'],
        false,
        ['preferred_time' => 'Preferred Time is not available. Choose a later time.'],
        [
          [
            'type' => 'date',
            'label' => 'Preferred Date',
            'variable' => 'preferred_date',
            'enabled_days' => [1, 2, 3, 4, 5],
          ],
          [
            'type' => 'time',
            'label' => 'Preferred Time',
            'variable' => 'preferred_time',
            'options' => [
              ['value' => '09:00', 'note' => '', 'enabled_days' => [1, 2, 3, 4, 5]],
            ],
            'date_variable' => 'removed_date',
          ],
        ],
      ],
    ];
  }

  public function test_validate_submission_skips_notice_when_paired_date_empty(): void {
    $fields = $this->demoBookingFields();
    $clock = $this->frozenClock('15:00:00');

    $result = $this->validator->validate_submission(
      ['preferred_time' => '09:00'],
      $fields,
      [],
      $clock
    );

    $this->assertTrue($result['valid']);
    $this->assertSame('09:00', $result['data']['preferred_time']);
  }

  /**
   * @param array<string, mixed> $date_overrides
   * @param array<string, mixed> $time_overrides
   * @return array<int, array<string, mixed>>
   */
  public function test_validate_submission_honours_string_minimum_notice_hours(): void {
    $fields = $this->demoBookingFields(
      [],
      ['minimum_notice_hours' => '24'],
    );
    $clock = $this->frozenClock('15:00:00');

    $result = $this->validator->validate_submission(
      ['preferred_date' => '03/12/2026', 'preferred_time' => '09:00'],
      $fields,
      [],
      $clock,
    );

    $this->assertFalse($result['valid']);
    $this->assertSame(
      'Preferred Time is not available. Choose a later time.',
      $result['field_errors']['preferred_time'] ?? null,
    );
  }

  private function demoBookingFields(array $date_overrides = [], array $time_overrides = []): array {
    $date = array_merge([
      'type' => 'date',
      'label' => 'Preferred Date',
      'variable' => 'preferred_date',
      'enabled_days' => [1, 2, 3, 4, 5],
      'is_required' => false,
    ], $date_overrides);

    $time = array_merge([
      'type' => 'time',
      'label' => 'Preferred Time',
      'variable' => 'preferred_time',
      'is_required' => false,
      'options' => [
        ['value' => '09:00', 'note' => '', 'enabled_days' => [1, 2, 3, 4, 5]],
        ['value' => '13:00', 'note' => '', 'enabled_days' => [1, 2, 3, 4, 5]],
      ],
    ], $time_overrides);

    return [$date, $time];
  }

  private function frozenClock(string $time): \DateTimeImmutable {
    return new \DateTimeImmutable('2026-12-02 '.$time, new \DateTimeZone('Australia/Melbourne'));
  }
}
