<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Admin_Access;
use Zippio_Form_Appearance;
use Zippio_ServiceM8_OAuth;
use Zippio_Setup_Wizard;
use Zippio_Setup_Wizard_Constants;
use RuntimeException;

/**
 * Setup wizard admin-post actions, resume flow, and OAuth URL helpers.
 *
 * @covers \Zippio_Setup_Wizard
 */
final class SetupWizardActionsTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth.php';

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

  private function set_wizard_admin_request(int $step): void {
    $_GET['page'] = Zippio_Admin_Access::PAGE_SETUP_WIZARD;
    $_GET['step'] = (string) $step;
  }

  private function extract_redirect_url(RuntimeException $exception): string {
    $prefix = 'wp_redirect called in unit test: ';
    $message = $exception->getMessage();

    $this->assertStringContainsString($prefix, $message);

    return substr($message, strlen($prefix));
  }

  public function test_handle_skip_step_on_form_appearance_does_not_change_global_defaults(): void {
    $this->configure_core_admin_access();
    zippio_test_set_option(Zippio_Form_Appearance::OPTION_DEFAULTS, Zippio_Form_Appearance::get_defaults());
    Zippio_Setup_Wizard::set_current_step(10);
    $_REQUEST['_wpnonce'] = wp_create_nonce(Zippio_Setup_Wizard_Constants::ADMIN_POST_SKIP_STEP);

    try {
      Zippio_Setup_Wizard::handle_skip_step();
    } catch (RuntimeException) {
      // Expected redirect.
    }

    $defaults = zippio_get_global_form_appearance_defaults();
    $this->assertSame('minimal', $defaults['theme']);
    $this->assertSame('#000000', $defaults['brandColor'] ?? '#000000');
  }

  public function test_handle_skip_step_marks_step_skipped_and_advances(): void {
    $this->configure_core_admin_access();
    Zippio_Setup_Wizard::set_current_step(4);
    $_REQUEST['_wpnonce'] = wp_create_nonce(Zippio_Setup_Wizard_Constants::ADMIN_POST_SKIP_STEP);

    try {
      Zippio_Setup_Wizard::handle_skip_step();
      $this->fail('Expected redirect after skip.');
    } catch (RuntimeException $exception) {
      $redirect = $this->extract_redirect_url($exception);
      $this->assertStringContainsString('step=5', $redirect);
    }

    $state = Zippio_Setup_Wizard::get_state();
    $this->assertSame(5, Zippio_Setup_Wizard::get_current_step());
    $this->assertSame([4], $state['skipped_steps']);
  }

  public function test_handle_skip_step_does_not_duplicate_skipped_step_entries(): void {
    $this->configure_core_admin_access();
    update_option(
      Zippio_Setup_Wizard_Constants::OPTION_KEY,
      [
        'status' => Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
        'current_step' => 3,
        'skipped_steps' => [3],
        'form_id' => null,
      ],
      false,
    );
    Zippio_Setup_Wizard::set_current_step(3);
    $_REQUEST['_wpnonce'] = wp_create_nonce(Zippio_Setup_Wizard_Constants::ADMIN_POST_SKIP_STEP);

    try {
      Zippio_Setup_Wizard::handle_skip_step();
    } catch (RuntimeException) {
      // Expected redirect.
    }

    $this->assertSame([3], Zippio_Setup_Wizard::get_state()['skipped_steps']);
  }

  public function test_handle_skip_step_on_final_step_completes_wizard(): void {
    $this->configure_core_admin_access();
    Zippio_Setup_Wizard::set_current_step(Zippio_Setup_Wizard_Constants::STEP_MAX);
    $_REQUEST['_wpnonce'] = wp_create_nonce(Zippio_Setup_Wizard_Constants::ADMIN_POST_SKIP_STEP);

    try {
      Zippio_Setup_Wizard::handle_skip_step();
    } catch (RuntimeException) {
      // Expected redirect.
    }

    $this->assertSame(
      Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      Zippio_Setup_Wizard::get_state()['status'],
    );
  }

  public function test_handle_advance_step_on_completion_completes_and_redirects_to_forms_list(): void {
    $this->configure_core_admin_access();
    Zippio_Setup_Wizard::set_current_step(Zippio_Setup_Wizard_Constants::STEP_MAX);
    $_REQUEST['_wpnonce'] = wp_create_nonce(Zippio_Setup_Wizard_Constants::ADMIN_POST_ADVANCE_STEP);

    try {
      Zippio_Setup_Wizard::handle_advance_step();
      $this->fail('Expected redirect after finishing setup.');
    } catch (RuntimeException $exception) {
      $redirect = $this->extract_redirect_url($exception);
      $this->assertStringContainsString('page='.Zippio_Admin_Access::PAGE_FORMS, $redirect);
      $this->assertStringNotContainsString(Zippio_Admin_Access::PAGE_SETUP_WIZARD, $redirect);
    }

    $this->assertSame(
      Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      Zippio_Setup_Wizard::get_state()['status'],
    );
    $this->assertFalse(Zippio_Setup_Wizard::should_show_wizard());
  }

  public function test_handle_dismiss_sets_dismissed_and_redirects_to_forms_list(): void {
    $this->configure_core_admin_access();
    Zippio_Setup_Wizard::set_current_step(6);
    $_REQUEST['_wpnonce'] = wp_create_nonce(Zippio_Setup_Wizard_Constants::ADMIN_POST_DISMISS);

    try {
      Zippio_Setup_Wizard::handle_dismiss();
      $this->fail('Expected redirect after dismiss.');
    } catch (RuntimeException $exception) {
      $redirect = $this->extract_redirect_url($exception);
      $this->assertStringContainsString('page='.Zippio_Admin_Access::PAGE_FORMS, $redirect);
    }

    $this->assertSame(
      Zippio_Setup_Wizard_Constants::STATUS_DISMISSED,
      Zippio_Setup_Wizard::get_state()['status'],
    );
    $this->assertFalse(Zippio_Setup_Wizard::should_show_wizard());
  }

  public function test_handle_back_step_decrements_current_step(): void {
    $this->configure_core_admin_access();
    Zippio_Setup_Wizard::set_current_step(5);
    $_REQUEST['_wpnonce'] = wp_create_nonce(Zippio_Setup_Wizard_Constants::ADMIN_POST_BACK_STEP);

    try {
      Zippio_Setup_Wizard::handle_back_step();
    } catch (RuntimeException $exception) {
      $redirect = $this->extract_redirect_url($exception);
      $this->assertStringContainsString('step=4', $redirect);
    }

    $this->assertSame(4, Zippio_Setup_Wizard::get_current_step());
  }

  public function test_sync_wizard_step_from_request_resumes_dismissed_wizard(): void {
    $this->configure_core_admin_access();
    Zippio_Setup_Wizard::set_current_step(7);
    Zippio_Setup_Wizard::dismiss_wizard();
    $this->set_wizard_admin_request(7);

    Zippio_Setup_Wizard::sync_wizard_step_from_request();

    $this->assertSame(
      Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
      Zippio_Setup_Wizard::get_state()['status'],
    );
    $this->assertSame(7, Zippio_Setup_Wizard::get_current_step());
  }

  public function test_should_show_resume_notice_when_dismissed_but_not_completed(): void {
    $this->configure_core_admin_access();
    Zippio_Setup_Wizard::dismiss_wizard();

    $this->assertTrue(Zippio_Setup_Wizard::should_show_resume_notice());
  }

  public function test_should_show_resume_notice_is_false_when_completed(): void {
    $this->configure_core_admin_access();
    Zippio_Setup_Wizard::complete_wizard();

    $this->assertFalse(Zippio_Setup_Wizard::should_show_resume_notice());
  }

  public function test_servicem8_oauth_connect_url_includes_wizard_return_query_args(): void {
    $url = zippio_get_servicem8_oauth_connect_url(8);

    $this->assertStringContainsString(Zippio_ServiceM8_OAuth::RETURN_TO_ARG.'='.Zippio_ServiceM8_OAuth::RETURN_TO_WIZARD, $url);
    $this->assertStringContainsString(Zippio_ServiceM8_OAuth::RETURN_STEP_ARG.'=8', $url);
    $this->assertStringContainsString('action=zippio_servicem8_oauth_connect', $url);
  }

  public function test_servicem8_oauth_connect_url_omits_wizard_args_for_invalid_step(): void {
    $url = zippio_get_servicem8_oauth_connect_url(99);

    $this->assertStringNotContainsString(Zippio_ServiceM8_OAuth::RETURN_TO_ARG, $url);
    $this->assertStringNotContainsString(Zippio_ServiceM8_OAuth::RETURN_STEP_ARG, $url);
  }
}
