<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Setup_Wizard;
use Zippio_Setup_Wizard_Constants;

/**
 * Setup wizard SPA fragment rendering.
 *
 * @covers \Zippio_Setup_Wizard
 */
final class SetupWizardAjaxTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    \Zippio_License::invalidate_cache();
    zippio_test_reset_fs_stub();
    zippio_test_reset_filters();
    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_is_admin();
    unset($GLOBALS['zippio_test_current_user_can']);
    $_GET = [];
    $_POST = [];
    $_REQUEST = [];

    \Zippio_Setup_Wizard::register_hooks();
  }

  protected function tearDown(): void {
    \Zippio_License::invalidate_cache();
    zippio_test_reset_fs_stub();
    zippio_test_reset_filters();
    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_is_admin();
    unset($GLOBALS['zippio_test_current_user_can']);
    unset($_GET, $_POST, $_REQUEST);
    parent::tearDown();
  }

  private function configure_core_admin_access(): void {
    zippio_test_set_option('zippio_license_ever_activated', true);
    \Zippio_License::invalidate_cache();
    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = false;
    zippio_test_set_fs_stub($stub);
    $GLOBALS['zippio_test_current_user_can'] = true;
    zippio_test_set_is_admin(true);
    $GLOBALS['zippio_test_verify_nonce'] = true;
  }

  public function test_build_ajax_payload_includes_step_fragments(): void {
    $this->configure_core_admin_access();
    Zippio_Setup_Wizard::set_current_step(Zippio_Setup_Wizard_Constants::STEP_MIN);

    $payload = Zippio_Setup_Wizard::build_ajax_payload();

    $this->assertSame(Zippio_Setup_Wizard_Constants::STEP_MIN, $payload['step']);
    $this->assertSame([], $payload['scriptInits']);
    $this->assertArrayHasKey('html', $payload);
    $this->assertStringContainsString('Welcome to Zippio', $payload['html']['body']);
    $this->assertStringContainsString('data-zippio-wizard-step-content', $payload['html']['body']);
    $this->assertStringContainsString('data-zippio-wizard-progress', $payload['html']['progress']);
    $this->assertStringContainsString('data-zippio-wizard-action', $payload['html']['footer']);
  }

  public function test_is_wizard_ajax_submission_reads_post_flag(): void {
    $_POST[Zippio_Setup_Wizard_Constants::WIZARD_AJAX_FIELD] = '1';

    $this->assertTrue(Zippio_Setup_Wizard::is_wizard_ajax_submission());
  }

  public function test_get_step_localize_payload_includes_ajax_nonce(): void {
    $this->configure_core_admin_access();

    $payload = Zippio_Setup_Wizard::get_step_localize_payload(2);

    $this->assertArrayHasKey('zippioSetupWizard', $payload);
    $this->assertNotSame('', $payload['zippioSetupWizard']['nonce']);
    $this->assertStringContainsString('admin-ajax.php', $payload['zippioSetupWizard']['ajaxUrl']);
  }
}