<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @covers \Zippio_Zia_Chat
 * @covers \Zippio_Submission_Job_Repository
 * @covers \Zippio_Asset_Loader::should_enqueue_zia_admin_widget
 */
final class ZiaAfterSetupTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();

    require_once dirname(__DIR__).'/includes/class-zia-chat.php';
    require_once dirname(__DIR__).'/includes/repositories/class-submission-job-repository.php';

    zippio_test_reset_options();
    zippio_test_reset_submission_jobs();
  }

  protected function tearDown(): void {
    zippio_test_reset_submission_jobs();
    zippio_test_reset_options();
    parent::tearDown();
  }

  public function test_resolve_cap_mode_stays_setup_when_wizard_is_dismissed(): void {
    zippio_test_set_option(\Zippio_Setup_Wizard_Constants::OPTION_KEY, [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_DISMISSED,
      'current_step' => 3,
    ]);

    $this->assertSame('setup', \Zippio_Zia_Chat::resolve_cap_mode());
    $this->assertSame('setup', \Zippio_Zia_Chat::resolve_shell_mode());
  }

  public function test_resolve_cap_mode_stays_setup_when_wizard_completed_without_sent_servicem8_job(): void {
    zippio_test_set_option(\Zippio_Setup_Wizard_Constants::OPTION_KEY, [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      'current_step' => 11,
    ]);

    $this->assertSame('setup', \Zippio_Zia_Chat::resolve_cap_mode());
    $this->assertSame('setup', \Zippio_Zia_Chat::resolve_shell_mode());
  }

  public function test_resolve_cap_mode_uses_post_setup_after_completed_wizard_and_sent_servicem8_job(): void {
    zippio_test_set_option(\Zippio_Setup_Wizard_Constants::OPTION_KEY, [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      'current_step' => 11,
    ]);

    zippio_test_seed_submission_job([
      'type' => \Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      'status' => \Zippio_Submission_Job_Repository::STATUS_SENT,
    ]);

    $this->assertSame('post_setup', \Zippio_Zia_Chat::resolve_cap_mode());
    $this->assertSame('after_setup', \Zippio_Zia_Chat::resolve_shell_mode());
  }

  public function test_should_enqueue_zia_widget_on_zippio_admin_after_setup(): void {
    zippio_test_set_option(\Zippio_Setup_Wizard_Constants::OPTION_KEY, [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      'current_step' => 11,
    ]);
    zippio_test_seed_submission_job([
      'type' => \Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      'status' => \Zippio_Submission_Job_Repository::STATUS_SENT,
    ]);

    $this->assertTrue(\Zippio_Asset_Loader::should_enqueue_zia_admin_widget());
  }
}