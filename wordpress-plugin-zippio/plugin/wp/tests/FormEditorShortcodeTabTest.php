<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * Form editor Shortcode tab (edit mode only).
 *
 * @coversNothing
 */
final class FormEditorShortcodeTabTest extends TestCase {
  private function form_editor_source(): string {
    return (string) file_get_contents(dirname(__DIR__).'/admin/form-editor.php');
  }

  public function test_shortcode_nav_button_is_gated_on_existing_form(): void {
    $source = $this->form_editor_source();

    $this->assertMatchesRegularExpression(
      '/if \(isset\(\$form\)\):[\s\S]*?data-tab="shortcode"[\s\S]*?esc_html_e\(\'Shortcode\', \'zippio\'\)/',
      $source
    );
  }

  public function test_shortcode_nav_button_follows_appearance_tab(): void {
    $source = $this->form_editor_source();

    $appearance_nav = strpos($source, 'data-tab="appearance">Appearance</button>');
    $shortcode_nav = strpos($source, 'data-tab="shortcode"');

    $this->assertNotFalse($appearance_nav);
    $this->assertNotFalse($shortcode_nav);
    $this->assertLessThan($shortcode_nav, $appearance_nav);
  }

  public function test_shortcode_panel_is_hidden_tab_content_gated_on_existing_form(): void {
    $source = $this->form_editor_source();

    $this->assertMatchesRegularExpression(
      '/if \(isset\(\$form\)\):[\s\S]*?'
      .'<div class="js-tab-content zippio-hidden" data-tab="shortcode">[\s\S]*?'
      .'zippio_render_form_shortcode\(\$form->id\)/',
      $source
    );
  }

  public function test_shortcode_render_appears_only_inside_form_editor_tabs(): void {
    $source = $this->form_editor_source();

    $this->assertSame(1, substr_count($source, 'zippio_render_form_shortcode'));
    $this->assertStringNotContainsString(
      'zippio_render_form_shortcode',
      (string) preg_replace(
        '/<div class="zippio-tabs">[\s\S]*<\/div>\s*<input type="hidden" name="fields"/',
        '',
        $source,
        1
      )
    );
  }

  public function test_shortcode_tab_panel_includes_copyable_shortcode_markup_hook(): void {
    $source = $this->form_editor_source();

    $this->assertStringContainsString(
      'Use this shortcode to display the form:',
      $source
    );
    $this->assertStringContainsString('zippio-section__title', $source);
    $this->assertStringContainsString("esc_html_e('Shortcode', 'zippio')", $source);
  }
}
