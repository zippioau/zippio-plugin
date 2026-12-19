<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Setup_Wizard;
use Zippio_Setup_Wizard_Constants;

/**
 * @covers \Zippio_Setup_Wizard::maybe_remap_email_step_order
 */
final class SetupWizardRemapTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();

    zippio_test_reset_options();
    zippio_test_reset_is_admin();
    zippio_test_reset_filters();
    Zippio_Setup_Wizard::register_hooks();
  }

  protected function tearDown(): void {
    zippio_test_reset_options();
    zippio_test_reset_is_admin();
    zippio_test_reset_filters();
    parent::tearDown();
  }

  public function test_in_progress_wizard_remaps_email_step_indices_once(): void {
    update_option(
      Zippio_Setup_Wizard_Constants::OPTION_KEY,
      [
        'status' => Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
        'current_step' => 7,
        'max_step_reached' => 7,
        'skipped_steps' => [5, 6, 7],
      ],
      false,
    );

    Zippio_Setup_Wizard::maybe_remap_email_step_order();

    $state = get_option(Zippio_Setup_Wizard_Constants::OPTION_KEY, []);
    $this->assertIsArray($state);
    $this->assertSame(Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS, $state['status']);
    $this->assertSame(6, $state['current_step']);
    $this->assertSame(6, $state['max_step_reached']);
    $this->assertSame([7, 5, 6], $state['skipped_steps']);
    $this->assertSame('1', get_option(Zippio_Setup_Wizard_Constants::OPTION_EMAIL_STEP_ORDER, ''));

    update_option(
      Zippio_Setup_Wizard_Constants::OPTION_KEY,
      [
        'status' => Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
        'current_step' => 5,
        'max_step_reached' => 6,
        'skipped_steps' => [6],
      ],
      false,
    );
    update_option(Zippio_Setup_Wizard_Constants::OPTION_EMAIL_STEP_ORDER, '', false);

    Zippio_Setup_Wizard::maybe_remap_email_step_order();

    $state_after_second_pass = get_option(Zippio_Setup_Wizard_Constants::OPTION_KEY, []);
    $this->assertIsArray($state_after_second_pass);
    $this->assertSame(7, $state_after_second_pass['current_step']);
    $this->assertSame(7, $state_after_second_pass['max_step_reached']);
    $this->assertSame([5], $state_after_second_pass['skipped_steps']);
  }

  public function test_completed_wizard_email_step_indices_are_not_remapped(): void {
    update_option(
      Zippio_Setup_Wizard_Constants::OPTION_KEY,
      [
        'status' => Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
        'current_step' => 7,
        'max_step_reached' => 7,
        'skipped_steps' => [6],
      ],
      false,
    );

    Zippio_Setup_Wizard::maybe_remap_email_step_order();

    $state = get_option(Zippio_Setup_Wizard_Constants::OPTION_KEY, []);
    $this->assertIsArray($state);
    $this->assertSame(Zippio_Setup_Wizard_Constants::STATUS_COMPLETED, $state['status']);
    $this->assertSame(7, $state['current_step']);
    $this->assertSame(7, $state['max_step_reached']);
    $this->assertSame([6], $state['skipped_steps']);
    $this->assertSame('1', get_option(Zippio_Setup_Wizard_Constants::OPTION_EMAIL_STEP_ORDER, ''));
  }

  public function test_dismissed_wizard_remaps_email_step_indices_once(): void {
    update_option(
      Zippio_Setup_Wizard_Constants::OPTION_KEY,
      [
        'status' => Zippio_Setup_Wizard_Constants::STATUS_DISMISSED,
        'current_step' => 5,
        'max_step_reached' => 7,
        'skipped_steps' => [6],
      ],
      false,
    );

    Zippio_Setup_Wizard::maybe_remap_email_step_order();

    $state = get_option(Zippio_Setup_Wizard_Constants::OPTION_KEY, []);
    $this->assertIsArray($state);
    $this->assertSame(Zippio_Setup_Wizard_Constants::STATUS_DISMISSED, $state['status']);
    $this->assertSame(7, $state['current_step']);
    $this->assertSame(7, $state['max_step_reached']);
    $this->assertSame([5], $state['skipped_steps']);
    $this->assertSame('1', get_option(Zippio_Setup_Wizard_Constants::OPTION_EMAIL_STEP_ORDER, ''));

    $state['current_step'] = 5;
    update_option(Zippio_Setup_Wizard_Constants::OPTION_KEY, $state, false);

    Zippio_Setup_Wizard::maybe_remap_email_step_order();

    $state_after_rerun = get_option(Zippio_Setup_Wizard_Constants::OPTION_KEY, []);
    $this->assertIsArray($state_after_rerun);
    $this->assertSame(5, $state_after_rerun['current_step']);
  }

  public function test_dismissed_wizard_can_resume_on_admin_request_with_remapped_step(): void {
    update_option(
      Zippio_Setup_Wizard_Constants::OPTION_KEY,
      [
        'status' => Zippio_Setup_Wizard_Constants::STATUS_DISMISSED,
        'current_step' => 5,
        'max_step_reached' => 5,
        'skipped_steps' => [],
      ],
      false,
    );

    Zippio_Setup_Wizard::maybe_remap_email_step_order();

    zippio_test_set_is_admin(true);
    $_GET['page'] = Zippio_Setup_Wizard_Constants::ADMIN_PAGE_SLUG;
    $_GET['step'] = '7';

    Zippio_Setup_Wizard::sync_wizard_step_from_request();

    $state = get_option(Zippio_Setup_Wizard_Constants::OPTION_KEY, []);
    $this->assertIsArray($state);
    $this->assertSame(Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS, $state['status']);
    $this->assertSame(7, Zippio_Setup_Wizard::resolve_display_step());

    unset($_GET['page'], $_GET['step']);
  }
}