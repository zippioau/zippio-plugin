<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * Public asset loader license gating for address autocomplete (FS-004, FS-008)
 * and shortcode presence gating (A3).
 *
 * @covers \Zippio_Asset_Loader::enqueue_public
 * @covers \Zippio_Asset_Loader::maybe_enqueue_public
 */
final class AssetLoaderGatingTest extends TestCase {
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
    zippio_test_reset_actions();
    zippio_test_reset_is_admin();
    zippio_test_reset_global_post();
    \Zippio_Asset_Loader::reset_enqueue_state();
    zippio_test_seed_asset_manifest('public');

    zippio_test_set_option('zippio_places_settings', [
      'enabled' => true,
      'country' => 'AU',
    ]);
    zippio_test_set_option('zippio_google_recaptcha_settings', [
      'enabled' => false,
    ]);

    $this->loader = new \Zippio_Asset_Loader();
  }

  protected function tearDown(): void {
    zippio_test_reset_fs_stub();
    zippio_test_reset_options();
    zippio_test_reset_enqueued_assets();
    zippio_test_reset_actions();
    zippio_test_reset_is_admin();
    zippio_test_reset_global_post();
    \Zippio_Asset_Loader::reset_enqueue_state();
    parent::tearDown();
  }

  private function run_enqueue_public(): void {
    $this->loader->enqueue_public();
  }

  public function test_maybe_enqueue_public_skips_assets_when_shortcode_absent(): void {
    $this->loader->maybe_enqueue_public();

    $this->assertSame([], zippio_test_get_enqueued_scripts());
  }

  public function test_maybe_enqueue_public_enqueues_assets_when_shortcode_in_post_content(): void {
    zippio_test_set_global_post_content('[zippio-form id="1"]');

    $this->loader->maybe_enqueue_public();

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayHasKey('zippio-public', $scripts);

    $localized = zippio_test_get_localized_scripts();
    $this->assertArrayHasKey('zippio-public', $localized);
    $this->assertArrayHasKey('zippio', $localized['zippio-public']);
    $this->assertArrayHasKey('nonce', $localized['zippio-public']['zippio']['ajax']);
  }

  public function test_enqueue_public_skips_places_when_license_inactive(): void {
    $this->run_enqueue_public();

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayNotHasKey('zippio-google-places', $scripts);

    $localized = zippio_test_get_localized_scripts();
    $this->assertArrayHasKey('zippio-public', $localized);
    $places = $localized['zippio-public']['zippio']['places'];
    $this->assertFalse($places['enabled']);
    $this->assertSame('AU', $places['country']);
    $this->assertSame('zippio_places_autocomplete', $places['actions']['autocomplete']);
    $this->assertSame('zippio_places_place_details', $places['actions']['place_details']);
    $this->assertSame('test-nonce-zippio_nonce', $localized['zippio-public']['zippio']['ajax']['nonce']);
  }

  public function test_enqueue_public_localizes_places_proxy_actions_when_license_active(): void {
    zippio_test_configure_active_license();

    $this->run_enqueue_public();

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayNotHasKey('zippio-google-places', $scripts);

    $localized = zippio_test_get_localized_scripts();
    $this->assertArrayHasKey('zippio-public', $localized);
    $places = $localized['zippio-public']['zippio']['places'];
    $this->assertTrue($places['enabled']);
    $this->assertSame('AU', $places['country']);
    $this->assertSame('zippio_places_autocomplete', $places['actions']['autocomplete']);
    $this->assertSame('zippio_places_place_details', $places['actions']['place_details']);
  }
}
