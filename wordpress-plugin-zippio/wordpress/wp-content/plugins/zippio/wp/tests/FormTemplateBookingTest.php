<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @coversNothing
 */
final class FormTemplateBookingTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    require_once dirname(__DIR__).'/includes/class-form-appearance-renderer.php';
    zippio_test_set_option('timezone_string', 'Australia/Melbourne');
  }

  public function test_diary_marker_renders_when_servicem8_mapping_qualifies(): void {
    zippio_test_configure_active_license();
    $form = (object) [
      'id' => 11,
      'servicem8' => wp_json_encode([
        'enabled' => true,
        'staff_uuid' => 'staff-a',
        'job_date' => '[preferred_date]',
        'job_time' => '[preferred_time]',
      ]),
    ];
    $appearance = ['preset' => 'default'];
    $fields = [
      [
        'type' => 'date',
        'label' => 'Preferred Date',
        'variable' => 'preferred_date',
      ],
      [
        'type' => 'time',
        'label' => 'Preferred Time',
        'variable' => 'preferred_time',
        'options' => [['value' => '09:00']],
      ],
    ];

    ob_start();
    include ZIPPIO_PLUGIN_DIR.'templates/form.php';
    $html = ob_get_clean() ?: '';

    $this->assertStringContainsString('data-diary-list="1"', $html);
    $this->assertStringContainsString('data-diary-date-field="preferred_date"', $html);
    $this->assertStringContainsString('data-diary-time-field="preferred_time"', $html);
  }

  public function test_form_template_renders_booking_attributes(): void {
    $form = (object) ['id' => 7];
    $appearance = ['preset' => 'default'];
    $fields = [
      [
        'type' => 'date',
        'label' => 'Preferred Date',
        'variable' => 'preferred_date',
        'enabled_days' => [1, 2, 3, 4, 5],
        'no_same_day' => true,
      ],
      [
        'type' => 'time',
        'label' => 'Preferred Time',
        'variable' => 'preferred_time',
        'minimum_notice_hours' => 4,
        'options' => [
          ['value' => '09:00', 'note' => '', 'enabled_days' => [1, 2, 3, 4, 5]],
        ],
      ],
    ];

    ob_start();
    include ZIPPIO_PLUGIN_DIR.'templates/form.php';
    $html = ob_get_clean() ?: '';

    $this->assertMatchesRegularExpression(
      '/data-booking-now="\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}:\\d{2}"/',
      $html,
    );
    $this->assertStringContainsString('data-no-same-day="1"', $html);
    $this->assertStringContainsString('data-minimum-notice-hours="4"', $html);
    $this->assertStringContainsString('data-date-field="preferred_date"', $html);
  }

  public function test_form_template_reads_string_minimum_notice_hours(): void {
    $form = (object) ['id' => 9];
    $appearance = ['preset' => 'default'];
    $fields = [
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
        'minimum_notice_hours' => '24',
        'options' => [
          ['value' => '09:00', 'note' => '', 'enabled_days' => [1, 2, 3, 4, 5]],
        ],
      ],
    ];

    ob_start();
    include ZIPPIO_PLUGIN_DIR.'templates/form.php';
    $html = ob_get_clean() ?: '';

    $this->assertStringContainsString('data-minimum-notice-hours="24"', $html);
  }

  public function test_stale_date_variable_renders_first_remaining_date_field(): void {
    $form = (object) ['id' => 8];
    $appearance = ['preset' => 'default'];
    $fields = [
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
        'date_variable' => 'removed_date',
        'options' => [
          ['value' => '09:00', 'note' => '', 'enabled_days' => [1, 2, 3, 4, 5]],
        ],
      ],
    ];

    ob_start();
    include ZIPPIO_PLUGIN_DIR.'templates/form.php';
    $html = ob_get_clean() ?: '';

    $this->assertStringContainsString('data-date-field="preferred_date"', $html);
  }
}