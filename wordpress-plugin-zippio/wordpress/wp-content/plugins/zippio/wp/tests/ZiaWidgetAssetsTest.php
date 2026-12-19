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

  public function test_should_not_enqueue_zia_admin_widget_when_setup_is_completed(): void {
    zippio_test_set_option('zippio_setup_wizard', [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      'current_step' => 11,
    ]);

    $this->assertFalse(\Zippio_Asset_Loader::should_enqueue_zia_admin_widget());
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
}