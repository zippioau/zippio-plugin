<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @covers \Zippio_Asset_Loader::enqueue_admin
 */
final class AssetLoaderAdminLocalizationTest extends TestCase {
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

    zippio_test_reset_enqueued_assets();
    zippio_test_reset_wpdb();
    zippio_test_seed_asset_manifest('admin');
    zippio_test_seed_asset_manifest('zia-widget', true);
    zippio_test_set_option('zippio_setup_wizard', [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      'current_step' => 11,
    ]);

    $this->loader = new \Zippio_Asset_Loader();
  }

  protected function tearDown(): void {
    putenv('WORDPRESS_ENV');
    putenv('ZIPPIO_DEV_ASSETS');
    zippio_test_reset_enqueued_assets();
    zippio_test_reset_wpdb();
    parent::tearDown();
  }

  public function test_enqueue_admin_localizes_settings_ajax_config(): void {
    $this->loader->enqueue_admin('zippio_page_zippio-settings');

    $localized = zippio_test_get_localized_scripts();
    $this->assertArrayHasKey('zippio-admin', $localized);
    $this->assertArrayHasKey('zippioAdmin', $localized['zippio-admin']);
    $this->assertSame(admin_url('admin-ajax.php'), $localized['zippio-admin']['zippioAdmin']['ajaxUrl']);
    $this->assertArrayHasKey('loadJobStaffs', $localized['zippio-admin']['zippioAdmin']['nonces']);
    $this->assertArrayHasKey('loadJobCategories', $localized['zippio-admin']['zippioAdmin']['nonces']);
  }

  public function test_enqueue_admin_localizes_setup_wizard_config(): void {
    \Zippio_Setup_Wizard::set_current_step(1);
    $this->loader->enqueue_admin('zippio_page_zippio-setup');

    $localized = zippio_test_get_localized_scripts();
    $this->assertArrayHasKey('zippioSetupWizard', $localized['zippio-admin']);
    $this->assertSame(1, $localized['zippio-admin']['zippioSetupWizard']['currentStep']);
  }

  public function test_enqueue_admin_localizes_form_builder_on_setup_wizard_step_two(): void {
    \Zippio_Setup_Wizard::set_current_step(2);
    $this->loader->enqueue_admin('zippio_page_zippio-setup');

    $localized = zippio_test_get_localized_scripts();
    $this->assertArrayHasKey('zippioFormData', $localized['zippio-admin']);
    $this->assertArrayHasKey('availableFieldTypes', $localized['zippio-admin']);
  }

  public function test_enqueue_admin_localizes_appearance_on_setup_wizard_step_ten(): void {
    zippio_test_seed_form(11, [
      'appearance' => wp_json_encode([
        'theme' => 'minimal',
        'general' => [
          'maxWidth' => '640px',
        ],
      ]),
    ]);
    \Zippio_Setup_Wizard::set_form_id(11);
    \Zippio_Setup_Wizard::set_current_step(10);
    $this->loader->enqueue_admin('zippio_page_zippio-setup');

    $localized = zippio_test_get_localized_scripts();
    $this->assertArrayHasKey('zippioAppearance', $localized['zippio-admin']);
    $this->assertSame(
      '640px',
      $localized['zippio-admin']['zippioAppearance']['appearance']['general']['maxWidth'],
    );
    $this->assertSame(
      ['initAppearanceTab'],
      $localized['zippio-admin']['zippioSetupWizard']['scriptInits'],
    );
  }

  public function test_enqueue_admin_enqueues_public_preview_css_on_setup_wizard_appearance_step(): void {
    putenv('WORDPRESS_ENV=production');
    putenv('ZIPPIO_DEV_ASSETS=false');
    zippio_test_seed_asset_manifest('public', true);
    \Zippio_Setup_Wizard::set_current_step(10);
    $this->loader->enqueue_admin('zippio_page_zippio-setup');

    $styles = zippio_test_get_enqueued_styles();
    $this->assertArrayHasKey('zippio-public-preview-css-0', $styles);
  }

  public function test_enqueue_admin_localizes_copy_shortcode_init_on_completion_step(): void {
    \Zippio_Setup_Wizard::set_current_step(11);
    $this->loader->enqueue_admin('zippio_page_zippio-setup');

    $localized = zippio_test_get_localized_scripts();
    $this->assertSame(
      ['initCopyShortcode'],
      $localized['zippio-admin']['zippioSetupWizard']['scriptInits'],
    );
  }

  public function test_enqueue_admin_localizes_form_editor_data_on_edit_page(): void {
    zippio_test_seed_form(7, [
      'name' => 'Contact Form',
      'fields' => wp_json_encode([['type' => 'text', 'label' => 'Name', 'variable' => 'name']]),
      'email' => wp_json_encode(['enabled' => true, 'subject' => 'Hi', 'message' => 'Body']),
      'customer_email' => wp_json_encode([]),
      'servicem8' => wp_json_encode([]),
    ]);

    $_GET['id'] = '7';
    $this->loader->enqueue_admin('zippio_page_zippio-edit');

    $localized = zippio_test_get_localized_scripts();
    $this->assertArrayHasKey('zippio-admin', $localized);
    $this->assertArrayHasKey('zippioFormData', $localized['zippio-admin']);
    $this->assertArrayHasKey('availableFieldTypes', $localized['zippio-admin']);

    $form_data = $localized['zippio-admin']['zippioFormData'];
    $field_types = $localized['zippio-admin']['availableFieldTypes'];

    $this->assertSame('Contact Form', $form_data['name']);
    $this->assertArrayHasKey('text', $field_types);
  }

  public function test_enqueue_admin_hex_escapes_malicious_form_editor_data(): void {
    zippio_test_seed_form(8, [
      'name' => '</script><script>alert(1)</script>',
      'fields' => wp_json_encode([]),
      'email' => wp_json_encode([
        'enabled' => true,
        'subject' => '</script><script>alert(1)</script>',
        'message' => 'Body',
      ]),
      'customer_email' => wp_json_encode([]),
      'servicem8' => wp_json_encode([
        'enabled' => true,
        'job_address' => '<script>alert(1)</script>',
      ]),
    ]);

    $_GET['id'] = '8';
    $this->loader->enqueue_admin('zippio_page_zippio-edit');

    $localized = zippio_test_get_localized_scripts();
    $form_data = $localized['zippio-admin']['zippioFormData'];

    $this->assertStringNotContainsString('<script>alert(1)</script>', wp_json_encode($form_data));
    $this->assertSame('alert(1)', $form_data['name']);
    $this->assertSame('alert(1)', $form_data['email']['subject']);
    $this->assertSame('alert(1)', $form_data['servicem8']['job_address']);
  }

  public function test_enqueue_admin_localizes_appearance_payload_on_edit_page(): void {
    zippio_test_seed_form(9, [
      'appearance' => wp_json_encode([
        'theme' => 'minimal',
        'general' => [
          'maxWidth' => '700px',
        ],
      ]),
    ]);

    $_GET['id'] = '9';
    $this->loader->enqueue_admin('zippio_page_zippio-edit');

    $localized = zippio_test_get_localized_scripts();
    $this->assertArrayHasKey('zippioAppearance', $localized['zippio-admin']);

    $appearance = $localized['zippio-admin']['zippioAppearance'];
    $this->assertArrayHasKey('defaults', $appearance);
    $this->assertArrayHasKey('globalDefaults', $appearance);
    $this->assertArrayHasKey('appearance', $appearance);
    $this->assertArrayNotHasKey('presets', $appearance);
    $this->assertSame('minimal', $appearance['appearance']['theme']);
    $this->assertSame('700px', $appearance['appearance']['general']['maxWidth']);
  }

  public function test_enqueue_admin_localizes_appearance_payload_on_new_page(): void {
    $this->loader->enqueue_admin('zippio_page_zippio-new');

    $localized = zippio_test_get_localized_scripts();
    $this->assertArrayHasKey('zippioAppearance', $localized['zippio-admin']);
    $this->assertSame('minimal', $localized['zippio-admin']['zippioAppearance']['appearance']['theme']);
  }

  public function test_enqueue_admin_localizes_appearance_payload_on_settings_page(): void {
    $this->loader->enqueue_admin('zippio_page_zippio-settings');

    $localized = zippio_test_get_localized_scripts();
    $this->assertArrayHasKey('zippioAppearance', $localized['zippio-admin'] ?? []);
    $this->assertArrayHasKey('globalDefaults', $localized['zippio-admin']['zippioAppearance']);
  }

  public function test_enqueue_admin_enqueues_public_preview_css_on_form_editor_edit_page(): void {
    putenv('WORDPRESS_ENV=production');
    putenv('ZIPPIO_DEV_ASSETS=false');
    zippio_test_seed_asset_manifest('public', true);

    $_GET['id'] = '1';
    $this->loader->enqueue_admin('zippio_page_zippio-edit');

    $styles = zippio_test_get_enqueued_styles();
    $this->assertArrayHasKey('zippio-public-preview-css-0', $styles);
    $this->assertStringContainsString('/assets/public/css/main-test.css', $styles['zippio-public-preview-css-0']['src']);
  }

  public function test_enqueue_admin_enqueues_public_preview_css_on_form_editor_new_page(): void {
    putenv('WORDPRESS_ENV=production');
    putenv('ZIPPIO_DEV_ASSETS=false');
    zippio_test_seed_asset_manifest('public', true);

    $this->loader->enqueue_admin('zippio_page_zippio-new');

    $styles = zippio_test_get_enqueued_styles();
    $this->assertArrayHasKey('zippio-public-preview-css-0', $styles);
  }

  public function test_enqueue_admin_enqueues_public_preview_vite_css_in_dev_mode_on_form_editor(): void {
    putenv('WORDPRESS_ENV=development');
    putenv('ZIPPIO_DEV_ASSETS=true');

    $this->loader->enqueue_admin('zippio_page_zippio-new');

    $styles = zippio_test_get_enqueued_styles();
    $this->assertArrayHasKey('zippio-public-preview', $styles);
    $this->assertStringContainsString('http://localhost:8003/src/scss/style.scss', $styles['zippio-public-preview']['src']);
  }
}
