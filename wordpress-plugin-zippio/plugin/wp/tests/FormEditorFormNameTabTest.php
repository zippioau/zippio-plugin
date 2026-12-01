<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * Form editor: Form Name field placement inside the Form tab.
 *
 * @coversNothing
 */
final class FormEditorFormNameTabTest extends TestCase {
  private const TAB_FORM_FIELDS_PARTIAL = '/admin/partials/form-editor/tab-form-fields.php';

  private function form_editor_source(): string {
    return (string) file_get_contents(dirname(__DIR__).'/admin/form-editor.php');
  }

  private function form_tab_partial_source(): string {
    return (string) file_get_contents(dirname(__DIR__).self::TAB_FORM_FIELDS_PARTIAL);
  }

  private function extract_form_tab_panel(): string {
    return $this->form_tab_partial_source();
  }

  private function extract_before_tabs(string $source): string {
    $tabs_pos = strpos($source, '<div class="zippio-tabs">');
    if ($tabs_pos === false) {
      $this->fail('Tabs container not found in form-editor.php');
    }

    return substr($source, 0, $tabs_pos);
  }

  public function test_form_name_markup_lives_inside_form_tab_panel(): void {
    $form_tab = $this->extract_form_tab_panel();

    $this->assertStringContainsString('zippio-form-name__label">Form name</th>', $form_tab);
    $this->assertStringContainsString(
      'name="name"',
      $form_tab
    );
    $this->assertStringContainsString('zippio-form-name__input', $form_tab);
    $this->assertStringContainsString('required', $form_tab);
  }

  public function test_form_name_is_first_field_before_form_fields_section(): void {
    $form_tab = $this->extract_form_tab_panel();

    $form_name_pos = strpos($form_tab, 'zippio-form-name__label');
    $form_fields_pos = strpos($form_tab, 'Form fields');

    $this->assertNotFalse($form_name_pos);
    $this->assertNotFalse($form_fields_pos);
    $this->assertLessThan($form_fields_pos, $form_name_pos);
  }

  public function test_form_name_not_rendered_above_tab_navigation(): void {
    $source = $this->form_editor_source();
    $before_tabs = $this->extract_before_tabs($source);

    $this->assertStringNotContainsString('zippio-form-name__label', $before_tabs);
    $this->assertStringNotContainsString('zippio-form-name__input', $before_tabs);
    $this->assertStringNotContainsString('name="name"', $before_tabs);
  }

  public function test_form_name_input_appears_only_inside_form_editor_tabs(): void {
    $partial = $this->form_tab_partial_source();
    $source = $this->form_editor_source();

    $this->assertSame(1, substr_count($partial, 'zippio-form-name__input'));
    $this->assertStringNotContainsString('zippio-form-name__input', $source);
  }

  public function test_form_tab_opens_before_form_name_field(): void {
    $partial = $this->form_tab_partial_source();

    $form_tab_open = strpos($partial, '<div class="js-tab-content" data-tab="form">');
    $form_name_label = strpos($partial, 'zippio-form-name__label');

    $this->assertNotFalse($form_tab_open);
    $this->assertNotFalse($form_name_label);
    $this->assertLessThan($form_name_label, $form_tab_open);

    $form_tab_comment = strpos($partial, '<!-- Form Tab Content -->');
    $this->assertNotFalse($form_tab_comment);
    $this->assertLessThan($form_name_label, $form_tab_comment);
  }

  public function test_form_editor_includes_form_fields_partial(): void {
    $source = $this->form_editor_source();

    $this->assertStringContainsString(
      "include ZIPPIO_PLUGIN_DIR.'admin/partials/form-editor/tab-form-fields.php'",
      $source
    );
  }
}
