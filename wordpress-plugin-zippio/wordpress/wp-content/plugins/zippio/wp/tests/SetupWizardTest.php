<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Setup_Wizard;
use Zippio_Setup_Wizard_Constants;
use RuntimeException;

/**
 * Setup wizard activation redirect and state helpers.
 *
 * @covers \Zippio_Setup_Wizard
 * @covers \Zippio_Plugin_Activator
 */
final class SetupWizardTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    require_once dirname(__DIR__).'/includes/class-db-schema.php';
    require_once dirname(__DIR__).'/includes/class-plugin-activator.php';

    \Zippio_License::invalidate_cache();
    zippio_test_reset_fs_stub();
    zippio_test_reset_filters();
    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_is_admin();
    unset($GLOBALS['zippio_test_current_user_can']);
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
  }

  public function test_activate_sets_pending_redirect_transient(): void {
    \Zippio_Plugin_Activator::activate();

    $this->assertSame(
      '1',
      get_transient(Zippio_Setup_Wizard_Constants::TRANSIENT_PENDING_REDIRECT),
    );
  }

  public function test_activate_does_not_set_transient_when_wizard_completed(): void {
    update_option(
      Zippio_Setup_Wizard_Constants::OPTION_KEY,
      [
        'status' => Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
        'current_step' => Zippio_Setup_Wizard_Constants::STEP_MAX,
        'skipped_steps' => [],
        'form_id' => null,
      ],
      false,
    );

    \Zippio_Plugin_Activator::activate();

    $this->assertFalse(
      get_transient(Zippio_Setup_Wizard_Constants::TRANSIENT_PENDING_REDIRECT),
    );
  }

  public function test_redirect_runs_once_for_eligible_admin(): void {
    $this->configure_core_admin_access();
    set_transient(Zippio_Setup_Wizard_Constants::TRANSIENT_PENDING_REDIRECT, '1', DAY_IN_SECONDS);

    try {
      do_action('admin_init');
      $this->fail('Expected redirect to setup wizard.');
    } catch (RuntimeException $exception) {
      $this->assertStringContainsString('wp_redirect called in unit test:', $exception->getMessage());
      $this->assertStringContainsString(
        'page='.Zippio_Setup_Wizard_Constants::ADMIN_PAGE_SLUG,
        $exception->getMessage(),
      );
    }

    $this->assertFalse(
      get_transient(Zippio_Setup_Wizard_Constants::TRANSIENT_PENDING_REDIRECT),
    );
  }

  public function test_redirect_skipped_when_wizard_completed(): void {
    $this->configure_core_admin_access();
    Zippio_Setup_Wizard::complete_wizard();
    set_transient(Zippio_Setup_Wizard_Constants::TRANSIENT_PENDING_REDIRECT, '1', DAY_IN_SECONDS);

    try {
      do_action('admin_init');
    } catch (RuntimeException $exception) {
      $this->fail('Completed wizard must not redirect: '.$exception->getMessage());
    }

    $this->assertFalse(
      get_transient(Zippio_Setup_Wizard_Constants::TRANSIENT_PENDING_REDIRECT),
    );
  }

  public function test_redirect_skipped_when_wizard_dismissed(): void {
    $this->configure_core_admin_access();
    Zippio_Setup_Wizard::dismiss_wizard();
    set_transient(Zippio_Setup_Wizard_Constants::TRANSIENT_PENDING_REDIRECT, '1', DAY_IN_SECONDS);

    try {
      do_action('admin_init');
    } catch (RuntimeException $exception) {
      $this->fail('Dismissed wizard must not redirect: '.$exception->getMessage());
    }

    $this->assertFalse(
      get_transient(Zippio_Setup_Wizard_Constants::TRANSIENT_PENDING_REDIRECT),
    );
  }

  public function test_redirect_deferred_without_core_feature_access(): void {
    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = false;
    zippio_test_set_fs_stub($stub);
    $GLOBALS['zippio_test_current_user_can'] = true;
    zippio_test_set_is_admin(true);
    set_transient(Zippio_Setup_Wizard_Constants::TRANSIENT_PENDING_REDIRECT, '1', DAY_IN_SECONDS);

    try {
      do_action('admin_init');
    } catch (RuntimeException $exception) {
      $this->fail('Fresh install must defer wizard redirect until license connect: '.$exception->getMessage());
    }

    $this->assertSame(
      '1',
      get_transient(Zippio_Setup_Wizard_Constants::TRANSIENT_PENDING_REDIRECT),
    );
  }

  public function test_state_helpers_track_step_and_form_id(): void {
    $this->assertTrue(Zippio_Setup_Wizard::should_show_wizard());
    $this->assertSame(1, Zippio_Setup_Wizard::get_current_step());
    $this->assertNull(Zippio_Setup_Wizard::get_form_id());

    Zippio_Setup_Wizard::set_current_step(3);
    Zippio_Setup_Wizard::set_form_id(42);

    $this->assertSame(3, Zippio_Setup_Wizard::get_current_step());
    $this->assertSame(42, Zippio_Setup_Wizard::get_form_id());

    $state = Zippio_Setup_Wizard::get_state();
    $this->assertSame(Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS, $state['status']);

    Zippio_Setup_Wizard::dismiss_wizard();
    $this->assertFalse(Zippio_Setup_Wizard::should_show_wizard());

    update_option(
      Zippio_Setup_Wizard_Constants::OPTION_KEY,
      [
        'status' => Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
        'current_step' => 2,
        'skipped_steps' => [],
        'form_id' => 7,
      ],
      false,
    );

    Zippio_Setup_Wizard::complete_wizard();
    $this->assertFalse(Zippio_Setup_Wizard::should_show_wizard());
    $this->assertSame(
      Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      Zippio_Setup_Wizard::get_state()['status'],
    );
    $this->assertSame(Zippio_Setup_Wizard_Constants::STEP_MAX, Zippio_Setup_Wizard::get_current_step());
  }

  public function test_render_context_shows_continue_and_save_form_on_first_form_step(): void {
    Zippio_Setup_Wizard::set_current_step(2);

    $context = Zippio_Setup_Wizard::get_render_context();

    $this->assertTrue($context['show_continue']);
    $this->assertTrue($context['step_has_save_form']);
  }

  public function test_step_has_save_form_is_false_for_welcome(): void {
    $this->assertFalse(
      Zippio_Setup_Wizard::step_has_save_form(Zippio_Setup_Wizard_Constants::STEP_MIN),
    );
  }

  public function test_can_visit_step_allows_completed_and_blocks_future_steps(): void {
    Zippio_Setup_Wizard::set_current_step(5, true);

    $this->assertTrue(Zippio_Setup_Wizard::can_visit_step(1));
    $this->assertTrue(Zippio_Setup_Wizard::can_visit_step(5));
    $this->assertFalse(Zippio_Setup_Wizard::can_visit_step(6));
  }

  public function test_can_visit_step_keeps_reached_steps_after_navigating_back(): void {
    Zippio_Setup_Wizard::set_current_step(4, true);
    Zippio_Setup_Wizard::set_current_step(1);

    $this->assertSame(1, Zippio_Setup_Wizard::get_current_step());
    $this->assertSame(4, Zippio_Setup_Wizard::get_max_step_reached());
    $this->assertTrue(Zippio_Setup_Wizard::can_visit_step(2));
    $this->assertTrue(Zippio_Setup_Wizard::can_visit_step(3));
    $this->assertTrue(Zippio_Setup_Wizard::can_visit_step(4));
    $this->assertFalse(Zippio_Setup_Wizard::can_visit_step(5));
  }

  public function test_sync_wizard_step_from_request_updates_state_when_visiting_completed_step(): void {
    zippio_test_set_is_admin(true);
    Zippio_Setup_Wizard::set_current_step(6);
    $_GET['page'] = \Zippio_Admin_Access::PAGE_SETUP_WIZARD;
    $_GET['step'] = '3';

    Zippio_Setup_Wizard::sync_wizard_step_from_request();

    $this->assertSame(3, Zippio_Setup_Wizard::get_current_step());
  }

  public function test_is_post_wizard_context_requires_flag_value(): void {
    $this->assertFalse(Zippio_Setup_Wizard::is_post_wizard_context());

    $_POST[Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD] = '0';
    $this->assertFalse(Zippio_Setup_Wizard::is_post_wizard_context());

    $_POST[Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD]
      = Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_VALUE;
    $this->assertTrue(Zippio_Setup_Wizard::is_post_wizard_context());
  }

  public function test_get_post_wizard_target_step_reads_hidden_field(): void {
    $_POST[Zippio_Setup_Wizard_Constants::WIZARD_TARGET_STEP_FIELD] = '4';
    Zippio_Setup_Wizard::set_current_step(2);

    $this->assertSame(4, Zippio_Setup_Wizard::get_post_wizard_target_step());
  }

  public function test_filter_redirect_after_settings_save_advances_wizard_step(): void {
    Zippio_Setup_Wizard::set_current_step(3);
    $_POST[Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD]
      = Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_VALUE;
    $_POST[Zippio_Setup_Wizard_Constants::WIZARD_TARGET_STEP_FIELD] = '4';

    $redirect = Zippio_Setup_Wizard::filter_redirect_after_settings_save(
      admin_url('admin.php?page=zippio-setup&step=3&settings-updated=true'),
    );

    $this->assertStringContainsString('step=4', $redirect);
    $this->assertStringContainsString('settings-updated=true', $redirect);
    $this->assertSame(4, Zippio_Setup_Wizard::get_current_step());
  }

  public function test_filter_redirect_after_settings_save_returns_ajax_payload(): void {
    $this->configure_core_admin_access();
    Zippio_Setup_Wizard::set_current_step(3);
    $_POST[Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD]
      = Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_VALUE;
    $_POST[Zippio_Setup_Wizard_Constants::WIZARD_TARGET_STEP_FIELD] = '4';
    $_POST[Zippio_Setup_Wizard_Constants::WIZARD_AJAX_FIELD] = '1';

    try {
      Zippio_Setup_Wizard::filter_redirect_after_settings_save(
        admin_url('admin.php?page=zippio-setup&step=3&settings-updated=true'),
      );
      $this->fail('Expected wp_send_json_success to exit.');
    } catch (RuntimeException) {
      // Expected from wp_send_json_success stub.
    }

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertTrue($response['success']);
    $this->assertIsArray($response['data']);
    $this->assertSame(4, $response['data']['step']);
    $this->assertStringContainsString('reCAPTCHA', $response['data']['html']['body']);

    $this->assertSame(4, Zippio_Setup_Wizard::get_current_step());
  }

  public function test_get_step_script_inits_for_places_step(): void {
    $inits = Zippio_Setup_Wizard::get_step_script_inits(3);

    $this->assertSame(['initSettingsPage'], $inits);
  }

  public function test_get_step_script_inits_for_email_delivery_step(): void {
    $inits = Zippio_Setup_Wizard::get_step_script_inits(5);

    $this->assertSame(['initSmtpSettings', 'initSettingsPage'], $inits);
  }

  public function test_get_step_script_inits_for_servicem8_connect_step(): void {
    $inits = Zippio_Setup_Wizard::get_step_script_inits(8);

    $this->assertSame(['initSettingsPage'], $inits);
  }

  public function test_get_step_script_inits_for_servicem8_mapping_step(): void {
    $inits = Zippio_Setup_Wizard::get_step_script_inits(9);

    $this->assertSame(['initFormEditorToggles', 'initVariableTags'], $inits);
  }

  public function test_get_step_script_inits_for_form_appearance_step(): void {
    $inits = Zippio_Setup_Wizard::get_step_script_inits(10);

    $this->assertSame(['initAppearanceTab'], $inits);
  }

  public function test_get_step_script_inits_for_completion_step(): void {
    $inits = Zippio_Setup_Wizard::get_step_script_inits(11);

    $this->assertSame(['initCopyShortcode'], $inits);
  }

  public function test_render_context_uses_finish_label_on_completion_step(): void {
    Zippio_Setup_Wizard::set_current_step(Zippio_Setup_Wizard_Constants::STEP_MAX);

    $context = Zippio_Setup_Wizard::get_render_context();

    $this->assertSame(__('Finish setup', 'zippio'), $context['continue_label']);
    $this->assertFalse($context['show_skip']);
  }
}
