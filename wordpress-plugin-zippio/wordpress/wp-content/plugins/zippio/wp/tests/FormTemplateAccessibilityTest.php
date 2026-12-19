<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @coversNothing
 */
final class FormTemplateAccessibilityTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    require_once dirname(__DIR__).'/includes/class-form-appearance-renderer.php';
  }

  public function test_date_field_uses_stable_control_id_and_label_for(): void {
    $form = (object) ['id' => 11];
    $appearance = ['preset' => 'default'];
    $fields = [
      [
        'type' => 'date',
        'label' => 'Preferred Date',
        'variable' => 'preferred_date',
      ],
    ];

    $html = $this->renderForm($form, $appearance, $fields);

    $this->assertStringContainsString('id="zippio-form-11-preferred_date"', $html);
    $this->assertStringContainsString(
      '<label for="zippio-form-11-preferred_date" class="zippio-field__label">Preferred Date</label>',
      $html,
    );
  }

  public function test_interactive_field_types_share_control_id_pattern(): void {
    $form = (object) ['id' => 11];
    $appearance = ['preset' => 'default'];
    $fields = [
      ['type' => 'text', 'label' => 'Text', 'variable' => 'text_field'],
      ['type' => 'email', 'label' => 'Email', 'variable' => 'email_field'],
      ['type' => 'phone', 'label' => 'Phone', 'variable' => 'phone_field'],
      ['type' => 'address', 'label' => 'Address', 'variable' => 'address_field'],
      ['type' => 'select', 'label' => 'Select', 'variable' => 'select_field', 'options' => [['value' => 'A']]],
      [
        'type' => 'time',
        'label' => 'Time',
        'variable' => 'time_field',
        'options' => [['value' => '09:00', 'enabled_days' => [1]]],
      ],
      ['type' => 'textarea', 'label' => 'Notes', 'variable' => 'textarea_field'],
      ['type' => 'file', 'label' => 'Upload', 'variable' => 'file_field'],
    ];

    $html = $this->renderForm($form, $appearance, $fields);

    foreach ($fields as $field) {
      $variable = (string) $field['variable'];
      $control_id = 'zippio-form-11-'.$variable;
      $this->assertStringContainsString('id="'.$control_id.'"', $html);
      $this->assertStringContainsString(
        '<label for="'.$control_id.'" class="zippio-field__label">'.esc_html((string) $field['label']).'</label>',
        $html,
      );
    }
  }

  public function test_required_field_marks_label_aria_and_data_label(): void {
    $form = (object) ['id' => 3];
    $appearance = ['preset' => 'default'];
    $fields = [
      [
        'type' => 'text',
        'label' => 'Name',
        'variable' => 'name',
        'is_required' => true,
      ],
    ];

    $html = $this->renderForm($form, $appearance, $fields);

    $this->assertStringContainsString('zippio-field--required', $html);
    $this->assertStringContainsString(
      '<label for="zippio-form-3-name" class="zippio-field__label">Name*</label>',
      $html,
    );
    $this->assertStringContainsString('data-label="Name"', $html);
    $this->assertMatchesRegularExpression(
      '/id="zippio-form-3-name"[^>]*aria-required="true"/',
      $html,
    );
  }

  public function test_optional_field_has_no_required_asterisk_or_aria_required(): void {
    $form = (object) ['id' => 5];
    $appearance = ['preset' => 'default'];
    $fields = [
      [
        'type' => 'select',
        'label' => 'Choice',
        'variable' => 'choice',
        'options' => [['value' => 'One']],
      ],
    ];

    $html = $this->renderForm($form, $appearance, $fields);

    $this->assertStringNotContainsString('zippio-field--required', $html);
    $this->assertStringContainsString(
      '<label for="zippio-form-5-choice" class="zippio-field__label">Choice</label>',
      $html,
    );
    $this->assertStringNotContainsString('aria-required', $html);
    $this->assertStringNotContainsString('Choice*', $html);
  }

  public function test_editor_field_has_no_label_or_control_id(): void {
    $form = (object) ['id' => 8];
    $appearance = ['preset' => 'default'];
    $fields = [
      [
        'type' => 'editor',
        'label' => 'Intro',
        'variable' => 'intro',
        'content' => '<p>Hello</p>',
      ],
    ];

    $html = $this->renderForm($form, $appearance, $fields);

    $this->assertStringNotContainsString('<label', $html);
    $this->assertStringNotContainsString('zippio-form-8-intro', $html);
    $this->assertStringContainsString('<div class="zippio-content">', $html);
  }

  public function test_public_container_is_not_hidden_inline(): void {
    $form = (object) ['id' => 1];
    $appearance = ['preset' => 'default'];
    $fields = [
      ['type' => 'text', 'label' => 'Name', 'variable' => 'name'],
    ];

    $html = $this->renderForm($form, $appearance, $fields);

    $this->assertDoesNotMatchRegularExpression(
      '/class="zippio-container[^"]*"[^>]*style="[^"]*display:\s*none/i',
      $html,
    );
  }

  public function test_date_field_includes_validation_data_attributes(): void {
    $form = (object) ['id' => 2];
    $appearance = ['preset' => 'default'];
    $fields = [
      [
        'type' => 'date',
        'label' => 'Day',
        'variable' => 'day',
        'enabled_days' => [1, 2],
      ],
    ];

    $html = $this->renderForm($form, $appearance, $fields);

    $this->assertStringContainsString('data-enabled-days=', $html);
    $this->assertStringContainsString('data-no-same-day=', $html);
  }

  /**
   * @param object $form
   * @param array<string, mixed> $appearance
   * @param array<int, array<string, mixed>> $fields
   */
  private function renderForm(object $form, array $appearance, array $fields): string {
    ob_start();
    include ZIPPIO_PLUGIN_DIR.'templates/form.php';

    return ob_get_clean() ?: '';
  }
}