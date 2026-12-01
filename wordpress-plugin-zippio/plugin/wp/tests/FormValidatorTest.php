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

    // 17/08/2026 is a Monday (day 1).
    $valid = $this->validator->validate_submission(
      ['appointment_date' => '17/08/2026', 'appointment_time' => '09:00'],
      $fields
    );
    $this->assertTrue($valid['valid']);

    // 16/08/2026 is a Sunday (day 0).
    $invalid = $this->validator->validate_submission(
      ['appointment_date' => '16/08/2026', 'appointment_time' => '09:00'],
      $fields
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
}
