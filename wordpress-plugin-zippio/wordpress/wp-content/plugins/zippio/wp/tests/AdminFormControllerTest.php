<?php

declare(strict_types=1);

namespace Zippio\Tests;

use ReflectionMethod;
use RuntimeException;

/**
 * Admin form controller routing and authorization (A4).
 *
 * @covers \Zippio_Admin_Form_Controller
 */
final class AdminFormControllerTest extends TestCase {
  private \Zippio_Admin_Form_Controller $controller;

  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    require_once dirname(__DIR__).'/includes/class-setup-wizard-constants.php';
    require_once dirname(__DIR__).'/includes/class-setup-wizard.php';
    require_once dirname(__DIR__).'/includes/class-form-service.php';
    require_once dirname(__DIR__).'/includes/class-admin-form-controller.php';

    zippio_test_reset_transients();
    zippio_test_reset_wpdb();
    zippio_test_reset_options();
    $GLOBALS['zippio_test_current_user_id'] = 1;
    $GLOBALS['zippio_test_current_user_can'] = true;
    $GLOBALS['zippio_test_verify_nonce'] = true;
    zippio_test_set_option('zippio_license_ever_activated', true);
    \Zippio_License::invalidate_cache();
    $_POST = [];

    $this->controller = new \Zippio_Admin_Form_Controller();
  }

  protected function tearDown(): void {
    zippio_test_reset_transients();
    zippio_test_reset_wpdb();
    zippio_test_reset_options();
    \Zippio_License::invalidate_cache();
    unset(
      $GLOBALS['zippio_test_current_user_id'],
      $GLOBALS['zippio_test_current_user_can'],
      $GLOBALS['zippio_test_verify_nonce'],
      $_POST
    );

    parent::tearDown();
  }

  private function seed_wizard_context(int $target_step = 3): void {
    $_POST[\Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD]
      = \Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_VALUE;
    $_POST[\Zippio_Setup_Wizard_Constants::WIZARD_TARGET_STEP_FIELD] = (string) $target_step;
    \Zippio_Setup_Wizard::set_current_step(2);
  }

  private function seed_valid_form_post(): void {
    $_POST['name'] = 'Contact Form';
    $_POST['fields'] = wp_json_encode([
      [
        'type' => 'text',
        'label' => 'Name',
        'variable' => 'name',
      ],
    ]) ?? '[]';
    $_POST['email'] = ['enabled' => '0'];
    $_POST['customer_email'] = ['enabled' => '0'];
    $_POST['servicem8'] = ['enabled' => '0'];
    $_POST['_wpnonce'] = 'test-nonce';
  }

  public function test_handle_save_form_rejects_unauthorized_users(): void {
    $GLOBALS['zippio_test_current_user_can'] = false;
    $this->seed_valid_form_post();

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('wp_die called in unit test');

    $this->controller->handle_save_form();
  }

  public function test_handle_save_form_rejects_fresh_install_without_license(): void {
    zippio_test_reset_options();
    \Zippio_License::invalidate_cache();
    zippio_test_reset_fs_stub();

    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = false;
    zippio_test_set_fs_stub($stub);

    $this->seed_valid_form_post();

    $this->assertTrue(\Zippio_License::requires_license_activation());
    $this->assertFalse(\Zippio_License::can_access_core_features());

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('wp_die called in unit test');

    $this->controller->handle_save_form();
  }

  public function test_handle_save_form_rejects_invalid_nonce(): void {
    $GLOBALS['zippio_test_verify_nonce'] = false;
    $this->seed_valid_form_post();

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('wp_die called in unit test');

    $this->controller->handle_save_form();
  }

  public function test_handle_save_form_redirects_on_success(): void {
    $this->seed_valid_form_post();

    try {
      $this->controller->handle_save_form();
      $this->fail('Expected redirect after save.');
    } catch (RuntimeException $exception) {
      $this->assertStringContainsString('wp_redirect called in unit test:', $exception->getMessage());
      $this->assertStringContainsString('page=zippio&saved=1', $exception->getMessage());
    }

    $forms = zippio_form_repository()->find_all();
    $this->assertCount(1, $forms);
    $this->assertSame('Contact Form', $forms[0]['name']);
  }

  public function test_handle_save_form_redirects_to_wizard_after_wizard_context_save(): void {
    $this->seed_valid_form_post();
    $this->seed_wizard_context(3);

    try {
      $this->controller->handle_save_form();
      $this->fail('Expected redirect after wizard save.');
    } catch (RuntimeException $exception) {
      $message = $exception->getMessage();
      $this->assertStringContainsString('wp_redirect called in unit test:', $message);
      $this->assertStringContainsString('page=zippio-setup', $message);
      $this->assertStringContainsString('step=3', $message);
      $this->assertStringContainsString('saved=1', $message);
    }

    $forms = zippio_form_repository()->find_all();
    $this->assertCount(1, $forms);

    $this->assertSame(3, \Zippio_Setup_Wizard::get_current_step());
    $this->assertSame((int) $forms[0]['id'], \Zippio_Setup_Wizard::get_form_id());
  }

  public function test_handle_update_form_redirects_to_wizard_with_wizard_context(): void {
    zippio_test_seed_form(5, ['name' => 'Existing Form']);
    $this->seed_valid_form_post();
    $_POST['form_id'] = '5';
    $this->seed_wizard_context(3);

    try {
      $this->controller->handle_update_form();
      $this->fail('Expected redirect after wizard update.');
    } catch (RuntimeException $exception) {
      $message = $exception->getMessage();
      $this->assertStringContainsString('page=zippio-setup', $message);
      $this->assertStringContainsString('step=3', $message);
      $this->assertStringContainsString('saved=1', $message);
    }

    $this->assertSame(3, \Zippio_Setup_Wizard::get_current_step());
    $this->assertSame(5, \Zippio_Setup_Wizard::get_form_id());
  }

  public function test_handle_delete_form_rejects_unauthorized_users(): void {
    $GLOBALS['zippio_test_current_user_can'] = false;
    zippio_test_seed_form(1, ['name' => 'Existing Form']);
    $_POST['form_id'] = '1';
    $_POST['_wpnonce'] = 'test-nonce';

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('wp_die called in unit test');

    $this->controller->handle_delete_form();
  }

  public function test_handle_delete_form_redirects_after_delete(): void {
    zippio_test_seed_form(1, ['name' => 'Existing Form']);
    $_POST['form_id'] = '1';
    $_POST['_wpnonce'] = 'test-nonce';

    try {
      $this->controller->handle_delete_form();
      $this->fail('Expected redirect after delete.');
    } catch (RuntimeException $exception) {
      $this->assertStringContainsString('wp_redirect called in unit test:', $exception->getMessage());
      $this->assertStringContainsString('page=zippio&deleted=1', $exception->getMessage());
    }

    $this->assertSame([], zippio_form_repository()->find_all());
  }

  public function test_controller_registers_admin_post_hooks(): void {
    $hooks = $GLOBALS['zippio_test_action_hooks'] ?? [];

    $this->assertArrayHasKey('admin_post_zippio_save_form', $hooks);
    $this->assertArrayHasKey('admin_post_zippio_update_form', $hooks);
    $this->assertArrayHasKey('admin_post_zippio_delete_form', $hooks);
  }
}
