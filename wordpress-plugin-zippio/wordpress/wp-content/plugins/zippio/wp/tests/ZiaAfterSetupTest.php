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
    zippio_test_reset_user_capabilities();
    zippio_test_reset_fs_stub();
    unset(
      $GLOBALS['zippio_test_current_user_can'],
      $GLOBALS['zippio_test_verify_nonce'],
    );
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

  public function test_has_sent_job_of_type_finds_servicem8_beyond_latest_sent_window(): void {
    for ($index = 0; $index < 55; ++$index) {
      zippio_test_seed_submission_job([
        'type' => \Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN,
        'status' => \Zippio_Submission_Job_Repository::STATUS_SENT,
        'created_at' => gmdate('Y-m-d H:i:s', 1_700_000_000 + $index),
      ]);
    }

    zippio_test_seed_submission_job([
      'type' => \Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      'status' => \Zippio_Submission_Job_Repository::STATUS_SENT,
      'created_at' => '2000-01-01 00:00:00',
    ]);

    $repository = zippio_submission_job_repository();

    $this->assertTrue(
      $repository->has_sent_job_of_type(\Zippio_Submission_Job_Repository::TYPE_SERVICEM8),
    );
  }

  public function test_after_setup_intro_copy_uses_brief_receptionist_wording(): void {
    $copy = \Zippio_Zia_Chat::after_setup_intro_copy();
    $this->assertStringContainsString('Coming soon', $copy['waitlist_mention']);
    $this->assertStringContainsString('ServiceM8 jobs', $copy['waitlist_mention']);
  }

  public function test_after_setup_intro_played_flag_persists_in_site_option(): void {
    $this->assertFalse(\Zippio_Zia_Chat::after_setup_intro_was_played());
    \Zippio_Zia_Chat::mark_after_setup_intro_played();
    $this->assertTrue(\Zippio_Zia_Chat::after_setup_intro_was_played());
  }

  public function test_waitlist_offer_closed_flag_persists_in_site_option(): void {
    $this->assertFalse(\Zippio_Zia_Chat::waitlist_offer_was_closed());
    \Zippio_Zia_Chat::mark_waitlist_offer_closed();
    $this->assertTrue(\Zippio_Zia_Chat::waitlist_offer_was_closed());
  }

  public function test_handle_mark_after_setup_intro_played_ajax_sets_site_option(): void {
    zippio_test_set_option(\Zippio_Setup_Wizard_Constants::OPTION_KEY, [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      'current_step' => 11,
    ]);
    zippio_test_seed_submission_job([
      'type' => \Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      'status' => \Zippio_Submission_Job_Repository::STATUS_SENT,
    ]);

    $license = new \Zippio_Test_Freemius_License_Stub();
    $license->expired = false;

    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = true;
    $stub->paying = true;
    $stub->active_valid_license = true;
    $stub->can_use_premium = true;
    $stub->license = $license;
    zippio_test_set_fs_stub($stub);
    \Zippio_License::invalidate_cache();

    $GLOBALS['zippio_test_current_user_can'] = true;
    $GLOBALS['zippio_test_verify_nonce'] = true;
    $_POST = [
      'nonce' => wp_create_nonce(\Zippio_Zia_Chat::NONCE_ACTION),
    ];

    $chat = new \Zippio_Zia_Chat();
    try {
      $chat->handle_mark_after_setup_intro_played();
    } catch (\RuntimeException) {
      // Expected from wp_send_json_success stub.
    }

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertTrue($response['success']);
    $this->assertTrue(\Zippio_Zia_Chat::after_setup_intro_was_played());
  }

  public function test_handle_mark_waitlist_offer_closed_ajax_sets_site_option(): void {
    zippio_test_set_option(\Zippio_Setup_Wizard_Constants::OPTION_KEY, [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      'current_step' => 11,
    ]);
    zippio_test_seed_submission_job([
      'type' => \Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      'status' => \Zippio_Submission_Job_Repository::STATUS_SENT,
    ]);

    $license = new \Zippio_Test_Freemius_License_Stub();
    $license->expired = false;

    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = true;
    $stub->paying = true;
    $stub->active_valid_license = true;
    $stub->can_use_premium = true;
    $stub->license = $license;
    zippio_test_set_fs_stub($stub);
    \Zippio_License::invalidate_cache();

    $GLOBALS['zippio_test_current_user_can'] = true;
    $GLOBALS['zippio_test_verify_nonce'] = true;
    $_POST = [
      'nonce' => wp_create_nonce(\Zippio_Zia_Chat::NONCE_ACTION),
    ];

    $chat = new \Zippio_Zia_Chat();
    try {
      $chat->handle_mark_waitlist_offer_closed();
    } catch (\RuntimeException) {
      // Expected from wp_send_json_success stub.
    }

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertTrue($response['success']);
    $this->assertTrue(\Zippio_Zia_Chat::waitlist_offer_was_closed());
  }

  public function test_handle_mark_waitlist_offer_closed_returns_403_when_user_cannot_manage(): void {
    $this->seed_after_setup_qualified_license();
    zippio_test_set_user_capability('manage_options', false);
    $_POST = [
      'nonce' => wp_create_nonce(\Zippio_Zia_Chat::NONCE_ACTION),
    ];

    $chat = new \Zippio_Zia_Chat();
    try {
      $chat->handle_mark_waitlist_offer_closed();
      $this->fail('Expected wp_send_json_error');
    } catch (\RuntimeException) {
      // Expected from stub.
    }

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertFalse($response['success']);
    $this->assertSame(403, $response['status_code']);
    $this->assertSame('forbidden', $response['data']['code']);
    $this->assertFalse(\Zippio_Zia_Chat::waitlist_offer_was_closed());
  }

  public function test_handle_mark_waitlist_offer_closed_returns_403_when_nonce_is_invalid(): void {
    $this->seed_after_setup_qualified_license();
    $GLOBALS['zippio_test_verify_nonce'] = false;
    $_POST = [
      'nonce' => 'bad-nonce',
    ];

    $chat = new \Zippio_Zia_Chat();
    try {
      $chat->handle_mark_waitlist_offer_closed();
      $this->fail('Expected wp_send_json_error');
    } catch (\RuntimeException) {
      // Expected from stub.
    }

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertFalse($response['success']);
    $this->assertSame(403, $response['status_code']);
    $this->assertSame('forbidden', $response['data']['code']);
    $this->assertFalse(\Zippio_Zia_Chat::waitlist_offer_was_closed());
  }

  public function test_handle_mark_waitlist_offer_closed_returns_403_when_license_is_inactive(): void {
    if (!defined('ZIPPIO_FS_ID')) {
      define('ZIPPIO_FS_ID', 9001);
    }
    zippio_test_configure_expired_license();
    $GLOBALS['zippio_test_current_user_can'] = true;
    $GLOBALS['zippio_test_verify_nonce'] = true;
    $_POST = [
      'nonce' => wp_create_nonce(\Zippio_Zia_Chat::NONCE_ACTION),
    ];

    $chat = new \Zippio_Zia_Chat();
    try {
      $chat->handle_mark_waitlist_offer_closed();
      $this->fail('Expected wp_send_json_error');
    } catch (\RuntimeException) {
      // Expected from stub.
    }

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertFalse($response['success']);
    $this->assertSame(403, $response['status_code']);
    $this->assertSame('license_required', $response['data']['code']);
    $this->assertFalse(\Zippio_Zia_Chat::waitlist_offer_was_closed());
  }

  public function test_handle_mark_waitlist_offer_closed_returns_400_when_not_after_setup_qualified(): void {
    zippio_test_reset_submission_jobs();
    zippio_test_set_option(\Zippio_Setup_Wizard_Constants::OPTION_KEY, [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
      'current_step' => 3,
    ]);

    $license = new \Zippio_Test_Freemius_License_Stub();
    $license->expired = false;

    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = true;
    $stub->paying = true;
    $stub->active_valid_license = true;
    $stub->can_use_premium = true;
    $stub->license = $license;
    zippio_test_set_fs_stub($stub);
    \Zippio_License::invalidate_cache();

    $GLOBALS['zippio_test_current_user_can'] = true;
    $GLOBALS['zippio_test_verify_nonce'] = true;
    $_POST = [
      'nonce' => wp_create_nonce(\Zippio_Zia_Chat::NONCE_ACTION),
    ];

    $chat = new \Zippio_Zia_Chat();
    try {
      $chat->handle_mark_waitlist_offer_closed();
      $this->fail('Expected wp_send_json_error');
    } catch (\RuntimeException) {
      // Expected from stub.
    }

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertFalse($response['success']);
    $this->assertSame(400, $response['status_code']);
    $this->assertSame('not_qualified', $response['data']['code']);
    $this->assertFalse(\Zippio_Zia_Chat::waitlist_offer_was_closed());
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

    $this->assertTrue(
      \Zippio_Asset_Loader::should_enqueue_zia_admin_widget('zippio_page_zippio-settings'),
    );
  }

  private function seed_after_setup_qualified_license(): void {
    zippio_test_set_option(\Zippio_Setup_Wizard_Constants::OPTION_KEY, [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      'current_step' => 11,
    ]);
    zippio_test_seed_submission_job([
      'type' => \Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      'status' => \Zippio_Submission_Job_Repository::STATUS_SENT,
    ]);

    $license = new \Zippio_Test_Freemius_License_Stub();
    $license->expired = false;

    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = true;
    $stub->paying = true;
    $stub->active_valid_license = true;
    $stub->can_use_premium = true;
    $stub->license = $license;
    zippio_test_set_fs_stub($stub);
    \Zippio_License::invalidate_cache();

    $GLOBALS['zippio_test_current_user_can'] = true;
    $GLOBALS['zippio_test_verify_nonce'] = true;
  }
}