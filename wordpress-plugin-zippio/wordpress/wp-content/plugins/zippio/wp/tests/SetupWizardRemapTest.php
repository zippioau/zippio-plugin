<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Setup_Wizard;
use Zippio_Setup_Wizard_Constants;

/**
 * @covers \Zippio_Setup_Wizard
 * @covers \Zippio_Setup_Wizard_Constants
 */
final class SetupWizardRemapTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_filters();
    Zippio_Setup_Wizard::register_hooks();
  }

  protected function tearDown(): void {
    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_filters();
    parent::tearDown();
  }

  public function test_get_steps_lists_email_delivery_before_form_email_then_customer_email(): void {
    $steps = Zippio_Setup_Wizard_Constants::get_steps();

    $this->assertSame(
      Zippio_Setup_Wizard_Constants::STEP_SLUG_EMAIL_DELIVERY,
      $steps[5]['slug'],
    );
    $this->assertSame(
      Zippio_Setup_Wizard_Constants::STEP_SLUG_FORM_EMAIL,
      $steps[6]['slug'],
    );
    $this->assertSame(
      Zippio_Setup_Wizard_Constants::STEP_SLUG_CUSTOMER_EMAIL,
      $steps[7]['slug'],
    );
  }

  public function test_admin_init_remaps_in_progress_wizard_once(): void {
    update_option(
      Zippio_Setup_Wizard_Constants::OPTION_KEY,
      [
        'status' => Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
        'current_step' => 5,
        'max_step_reached' => 7,
        'skipped_steps' => [6, 7],
        'form_id' => null,
        'quote_page_id' => null,
      ],
      false,
    );

    zippio_test_set_is_admin(true);

    do_action('admin_init');
    do_action('admin_init');

    $state = Zippio_Setup_Wizard::get_state();
    $this->assertSame(7, $state['current_step']);
    $this->assertSame(7, $state['max_step_reached']);
    $this->assertSame([5, 6], $state['skipped_steps']);
    $this->assertSame(
      '1',
      get_option(Zippio_Setup_Wizard_Constants::OPTION_EMAIL_STEP_ORDER),
    );
  }

  public function test_admin_init_does_not_remap_completed_wizard_steps(): void {
    update_option(
      Zippio_Setup_Wizard_Constants::OPTION_KEY,
      [
        'status' => Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
        'current_step' => 6,
        'max_step_reached' => 11,
        'skipped_steps' => [5],
        'form_id' => 1,
        'quote_page_id' => null,
      ],
      false,
    );

    zippio_test_set_is_admin(true);
    do_action('admin_init');

    $state = Zippio_Setup_Wizard::get_state();
    $this->assertSame(Zippio_Setup_Wizard_Constants::STATUS_COMPLETED, $state['status']);
    $this->assertSame(6, $state['current_step']);
    $this->assertSame([5], $state['skipped_steps']);
  }

  public function test_get_status_is_public(): void {
    Zippio_Setup_Wizard::set_current_step(2);

    $this->assertSame(
      Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
      Zippio_Setup_Wizard::get_status(),
    );
  }
}