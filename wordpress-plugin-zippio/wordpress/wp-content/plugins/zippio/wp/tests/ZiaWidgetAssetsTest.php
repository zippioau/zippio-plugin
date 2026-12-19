<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @covers \Zippio_Asset_Loader::should_enqueue_zia_admin_widget
 * @covers \Zippio_Asset_Loader::enqueue_admin
 * @covers \Zippio_Asset_Loader::enqueue_public
 */
final class ZiaWidgetAssetsTest extends TestCase {
  private \Zippio_Asset_Loader $loader;

  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_VERSION')) {
      define('ZIPPIO_VERSION', '1.0.0');
    }

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    if (!defined('ZIPPIO_PLUGIN_URL')) {
      define('ZIPPIO_PLUGIN_URL', plugin_dir_url(dirname(__DIR__).'/zippio.php'));
    }

    zippio_test_reset_fs_stub();
    zippio_test_reset_options();
    zippio_test_reset_enqueued_assets();
    zippio_test_reset_is_admin();
    zippio_test_seed_asset_manifest('admin');
    zippio_test_seed_asset_manifest('zia-widget', true);
    zippio_test_seed_asset_manifest('public', true);

    zippio_test_set_option('zippio_setup_wizard', [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
      'current_step' => 1,
    ]);

    $this->loader = new \Zippio_Asset_Loader();
  }

  protected function tearDown(): void {
    zippio_test_reset_fs_stub();
    zippio_test_reset_options();
    zippio_test_reset_enqueued_assets();
    \Zippio_Asset_Loader::reset_enqueue_state();
    parent::tearDown();
  }

  public function test_should_enqueue_zia_admin_widget_when_setup_is_not_completed(): void {
    $this->assertTrue(\Zippio_Asset_Loader::should_enqueue_zia_admin_widget());
  }

  public function test_should_enqueue_zia_admin_widget_when_setup_is_completed(): void {
    zippio_test_set_option('zippio_setup_wizard', [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      'current_step' => 11,
    ]);

    $this->assertTrue(\Zippio_Asset_Loader::should_enqueue_zia_admin_widget());
  }

  public function test_enqueue_admin_enqueues_zia_widget_on_zippio_pages_during_setup(): void {
    $this->loader->enqueue_admin('zippio_page_zippio-settings');

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayHasKey('zippio-zia-widget', $scripts);

    $localized = zippio_test_get_localized_scripts();
    $this->assertArrayHasKey('zippio-zia-widget', $localized);
    $this->assertArrayHasKey('zippioZia', $localized['zippio-zia-widget']);
    $this->assertSame('zippio_zia_chat', $localized['zippio-zia-widget']['zippioZia']['ajaxAction']);
  }

  public function test_enqueue_public_does_not_enqueue_zia_widget_assets(): void {
    zippio_test_set_global_post_content('[zippio-form id="1"]');
    $this->loader->enqueue_public();

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayNotHasKey('zippio-zia-widget', $scripts);
    $styles = zippio_test_get_enqueued_styles();
    foreach (array_keys($styles) as $handle) {
      $this->assertStringNotContainsString('zia-widget', $handle);
    }
  }

  public function test_resolve_vite_manifest_entry_prefers_src_main_ts(): void {
    $manifest = [
      'src/main.ts' => ['file' => 'js/main.js', 'isEntry' => true],
      'other.ts' => ['file' => 'js/other.js', 'isEntry' => true],
    ];

    $resolved = zippio_resolve_vite_manifest_entry($manifest);
    $this->assertNotNull($resolved);
    $this->assertSame('src/main.ts', $resolved['key']);
    $this->assertSame('js/main.js', $resolved['entry']['file']);
  }

  public function test_resolve_vite_manifest_entry_falls_back_to_single_is_entry(): void {
    $manifest = [
      '../common/zia-widget/src/main.ts' => [
        'file' => 'js/main.js',
        'isEntry' => true,
        'css' => ['css/main.css'],
      ],
    ];

    $resolved = zippio_resolve_vite_manifest_entry($manifest);
    $this->assertNotNull($resolved);
    $this->assertSame('../common/zia-widget/src/main.ts', $resolved['key']);
  }

  public function test_theme_zia_widget_manifest_supports_production_enqueue(): void {
    $manifest_path = dirname(__DIR__, 4).'/themes/zippio/assets/zia-widget/manifest.json';
    if (!is_readable($manifest_path)) {
      $this->markTestSkipped('Theme Zia widget bundle missing; run make plugin-assets-build.');
    }

    $manifest = json_decode((string) file_get_contents($manifest_path), true);
    $this->assertIsArray($manifest);

    $resolved = zippio_resolve_vite_manifest_entry($manifest);
    $this->assertNotNull($resolved);
    $this->assertIsString($resolved['entry']['file'] ?? null);

    $base_dir = dirname($manifest_path);
    $this->assertFileExists($base_dir.'/'.$resolved['entry']['file']);

    if (!empty($resolved['entry']['css']) && is_array($resolved['entry']['css'])) {
      foreach ($resolved['entry']['css'] as $css_file) {
        $this->assertIsString($css_file);
        $this->assertFileExists($base_dir.'/'.$css_file);
      }
    }
  }

  public function test_built_theme_zia_widget_bundle_uses_relative_photo_path(): void {
    $manifest_path = dirname(__DIR__, 4).'/themes/zippio/assets/zia-widget/manifest.json';
    if (!is_readable($manifest_path)) {
      $this->markTestSkipped('Theme Zia widget bundle missing; run make plugin-assets-build.');
    }

    $manifest = json_decode((string) file_get_contents($manifest_path), true);
    $this->assertIsArray($manifest);
    $resolved = zippio_resolve_vite_manifest_entry($manifest);
    $this->assertNotNull($resolved);

    $js_path = dirname($manifest_path).'/'.$resolved['entry']['file'];
    $this->assertFileExists($js_path);
    $js = (string) file_get_contents($js_path);
    $this->assertStringNotContainsString('"/assets/jazzy', $js);
    $this->assertStringContainsString('assets/jazzy', $js);
    $this->assertStringContainsString('zippio-zia-composer__attach', $js);
    $this->assertStringContainsString('zippio-zia-waitlist', $js);
    $this->assertStringContainsString('zippio-zia-quote', $js);
  }
}