<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * Zippio product rebrand: user-facing copy and technical slugs.
 *
 * @coversNothing
 */
final class RebrandMetadataTest extends TestCase {
  private function plugin_root(): string {
    return dirname(__DIR__);
  }

  private function repo_root(): string {
    return dirname($this->plugin_root(), 1);
  }

  public function test_plugin_header_uses_zippio_and_preserves_zippio_text_domain(): void {
    $header = (string) file_get_contents($this->plugin_root().'/zippio.php');

    $this->assertMatchesRegularExpression('/\* Plugin Name:\s+Zippio/', $header);
    $this->assertStringContainsString('Text Domain: zippio', $header);
    $this->assertStringContainsString('@package Zippio', $header);
    $this->assertStringContainsString("define('ZIPPIO_VERSION'", $header);
  }

  public function test_wordpress_readme_identifies_plugin_as_zippio(): void {
    $readme = (string) file_get_contents($this->plugin_root().'/readme.txt');

    $this->assertStringStartsWith('=== Zippio ===', ltrim($readme));
  }

  public function test_repository_readme_title_is_zippio(): void {
    $readme = (string) file_get_contents($this->repo_root().'/README.md');

    $this->assertStringStartsWith('# Zippio', $readme);
  }

  public function test_admin_menu_registers_zippio_top_level_labels(): void {
    $source = (string) file_get_contents($this->plugin_root().'/includes/class-admin-menu.php');

    $this->assertMatchesRegularExpression(
      "/add_menu_page\(\s+'Zippio',\s+'Zippio',/s",
      $source,
    );
    $this->assertStringContainsString('Zippio_Admin_Access::PAGE_FORMS', $source);
    $this->assertStringContainsString("'none'", $source);
    $this->assertStringContainsString('print_admin_menu_icon_styles', $source);
    $this->assertStringContainsString('zippio_admin_menu_icon_mask_data_uri()', $source);
    $this->assertStringNotContainsString('dashicons-share', $source);
  }

  public function test_setup_wizard_and_forms_list_use_zippio_user_facing_titles(): void {
    $setup = (string) file_get_contents($this->plugin_root().'/admin/setup-wizard.php');
    $setup_body = (string) file_get_contents(
      $this->plugin_root().'/admin/partials/setup-wizard/body.php',
    );
    $this->assertStringContainsString("esc_html_e('Zippio Setup', 'zippio')", $setup);
    $this->assertStringContainsString('Welcome to Zippio', $setup_body);

    $forms_list = (string) file_get_contents($this->plugin_root().'/admin/forms-list.php');
    $this->assertStringContainsString('Zippio Forms', $forms_list);
    $this->assertStringContainsString('page=zippio-new', $forms_list);
  }

  public function test_freemius_product_slug_remains_zippio(): void {
    require_once $this->plugin_root().'/includes/freemius-product-config.php';
    $defaults = zippio_freemius_product_defaults();

    $this->assertSame('zippio', $defaults['slug']);
  }
}
