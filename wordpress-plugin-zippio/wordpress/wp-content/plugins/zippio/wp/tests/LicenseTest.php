<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * License service abstraction (FS-002, FS-003).
 *
 * @covers \Zippio_License
 */
final class LicenseTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    \Zippio_License::invalidate_cache();
    zippio_test_reset_fs_stub();
    zippio_test_reset_filters();
    zippio_test_reset_home_url();
    zippio_test_reset_options();
    zippio_test_reset_actions();
    zippio_test_reset_admin_menu_globals();
  }

  protected function tearDown(): void {
    \Zippio_License::invalidate_cache();
    zippio_test_reset_fs_stub();
    zippio_test_reset_filters();
    zippio_test_reset_home_url();
    zippio_test_reset_options();
    zippio_test_reset_actions();
    zippio_test_reset_admin_menu_globals();
    parent::tearDown();
  }

  private function configure_active_trial(string $expiration = '2027-06-15'): \Zippio_Test_Freemius_Stub {
    $license = new \Zippio_Test_Freemius_License_Stub();
    $license->expired = false;
    $license->expiration = $expiration;

    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = true;
    $stub->paying = false;
    $stub->trial = true;
    $stub->active_valid_license = true;
    $stub->can_use_premium = true;
    $stub->license = $license;

    zippio_test_set_fs_stub($stub);

    return $stub;
  }

  private function configure_active_license(string $expiration = '2027-06-15'): \Zippio_Test_Freemius_Stub {
    $license = new \Zippio_Test_Freemius_License_Stub();
    $license->expired = false;
    $license->expiration = $expiration;

    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = true;
    $stub->paying = true;
    $stub->active_valid_license = true;
    $stub->can_use_premium = true;
    $stub->license = $license;

    zippio_test_set_fs_stub($stub);

    return $stub;
  }

  private function configure_expired_license(string $expiration = '2025-01-01'): \Zippio_Test_Freemius_Stub {
    $license = new \Zippio_Test_Freemius_License_Stub();
    $license->expired = true;
    $license->expiration = $expiration;

    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = true;
    $stub->paying = true;
    $stub->active_valid_license = true;
    $stub->can_use_premium = true;
    $stub->license = $license;

    zippio_test_set_fs_stub($stub);

    return $stub;
  }

  private function configure_unregistered_license(): \Zippio_Test_Freemius_Stub {
    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = false;

    zippio_test_set_fs_stub($stub);

    return $stub;
  }

  private function configure_post_deactivation_state(): void {
    zippio_test_set_option('zippio_license_ever_activated', true);
    $this->configure_unregistered_license();
  }

  private function configure_active_license_with_domains(
    string $authorized_site_url,
    string $current_home_url,
    string $expiration = '2027-06-15',
  ): \Zippio_Test_Freemius_Stub {
    zippio_test_set_home_url($current_home_url);

    $stub = $this->configure_active_license($expiration);
    $stub->site_url = $authorized_site_url;

    return $stub;
  }

  public function test_active_freemius_trial_enables_premium_integrations(): void {
    $stub = $this->configure_active_trial();

    $this->assertFalse($stub->paying);
    $this->assertTrue($stub->trial);
    $this->assertTrue(\Zippio_License::is_subscription_active());
    $this->assertTrue(\Zippio_License::can_use_places());
    $this->assertTrue(\Zippio_License::can_use_servicem8());
  }

  public function test_expired_trial_disables_premium_integrations(): void {
    $stub = $this->configure_active_trial('2025-01-01');
    $this->assertNotNull($stub->license);
    $stub->license->expired = true;

    \Zippio_License::invalidate_cache();

    $this->assertFalse(\Zippio_License::is_subscription_active());
    $this->assertFalse(\Zippio_License::can_use_places());
    $this->assertFalse(\Zippio_License::can_use_servicem8());
  }

  public function test_get_status_returns_active_for_valid_trial(): void {
    $expiration = '2027-06-15';
    $this->configure_active_trial($expiration);

    $status = \Zippio_License::get_status();

    $this->assertSame('active', $status['status']);
    $this->assertSame('Subscription is active.', $status['message']);
    $this->assertSame($expiration, $status['expires_at']);
  }

  public function test_active_paying_license_enables_premium_integrations(): void {
    $this->configure_active_license();

    $this->assertTrue(\Zippio_License::is_subscription_active());
    $this->assertTrue(\Zippio_License::can_use_places());
    $this->assertTrue(\Zippio_License::can_use_servicem8());
  }

  public function test_active_paying_license_allows_email(): void {
    $this->configure_active_license();

    $this->assertTrue(\Zippio_License::can_send_email());
  }

  public function test_expired_license_disables_premium_integrations(): void {
    $this->configure_expired_license();

    $this->assertFalse(\Zippio_License::is_subscription_active());
    $this->assertFalse(\Zippio_License::can_use_places());
    $this->assertFalse(\Zippio_License::can_use_servicem8());
  }

  public function test_expired_license_allows_email(): void {
    $this->configure_expired_license();

    $this->assertTrue(\Zippio_License::can_send_email());
  }

  public function test_unregistered_license_disables_premium_integrations(): void {
    $this->configure_unregistered_license();

    $this->assertFalse(\Zippio_License::is_subscription_active());
    $this->assertFalse(\Zippio_License::can_use_places());
    $this->assertFalse(\Zippio_License::can_use_servicem8());
  }

  public function test_zippio_license_active_filter_can_force_active_state(): void {
    $this->configure_expired_license();

    add_filter('zippio_license_active', static fn (bool $active): bool => true);

    $this->assertTrue(\Zippio_License::is_subscription_active());
    $this->assertTrue(\Zippio_License::can_use_places());
    $this->assertTrue(\Zippio_License::can_use_servicem8());
  }

  public function test_zippio_license_active_filter_can_force_inactive_state(): void {
    $this->configure_active_license();

    add_filter('zippio_license_active', static fn (bool $active): bool => false);

    $this->assertFalse(\Zippio_License::is_subscription_active());
    $this->assertFalse(\Zippio_License::can_use_places());
    $this->assertFalse(\Zippio_License::can_use_servicem8());
  }

  public function test_get_status_returns_active_for_valid_paying_license(): void {
    $expiration = '2027-06-15';
    $this->configure_active_license($expiration);

    $status = \Zippio_License::get_status();

    $this->assertSame('active', $status['status']);
    $this->assertSame('Subscription is active.', $status['message']);
    $this->assertSame('example.com', $status['domain']);
    $this->assertSame($expiration, $status['expires_at']);
  }

  public function test_get_status_returns_expired_for_expired_license(): void {
    $expiration = '2025-01-01';
    $this->configure_expired_license($expiration);

    $status = \Zippio_License::get_status();

    $this->assertSame('expired', $status['status']);
    $this->assertSame(
      'Subscription has expired. Renew to restore premium integrations.',
      $status['message'],
    );
    $this->assertSame('example.com', $status['domain']);
    $this->assertSame($expiration, $status['expires_at']);
  }

  public function test_get_status_returns_unregistered_when_not_connected(): void {
    $this->configure_unregistered_license();

    $status = \Zippio_License::get_status();

    $this->assertSame('unregistered', $status['status']);
    $this->assertSame('Plugin is not connected to a Freemius account.', $status['message']);
    $this->assertSame('example.com', $status['domain']);
    $this->assertNull($status['expires_at']);
  }

  public function test_get_status_returns_inactive_when_freemius_unavailable(): void {
    zippio_test_reset_fs_stub();

    $status = \Zippio_License::get_status();

    $this->assertSame('inactive', $status['status']);
    $this->assertSame('License service is unavailable.', $status['message']);
    $this->assertSame('example.com', $status['domain']);
    $this->assertNull($status['expires_at']);
  }

  public function test_get_status_returns_inactive_when_registered_but_not_paying(): void {
    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = true;
    $stub->paying = false;
    $stub->active_valid_license = false;
    $stub->can_use_premium = false;
    zippio_test_set_fs_stub($stub);

    $status = \Zippio_License::get_status();

    $this->assertSame('inactive', $status['status']);
    $this->assertSame(
      'No active subscription — address autocomplete and ServiceM8 require a renewed license. Email capture continues to work.',
      $status['message'],
    );
    $this->assertSame('example.com', $status['domain']);
    $this->assertNull($status['expires_at']);
  }

  public function test_is_domain_authorized_returns_true_when_hosts_match(): void {
    $this->configure_active_license_with_domains(
      'https://example.com',
      'https://example.com',
    );

    $this->assertTrue(\Zippio_License::is_domain_authorized());
  }

  public function test_is_domain_authorized_returns_true_for_case_insensitive_host_match(): void {
    $this->configure_active_license_with_domains(
      'https://Example.COM',
      'https://example.com',
    );

    $this->assertTrue(\Zippio_License::is_domain_authorized());
  }

  public function test_is_domain_authorized_returns_false_on_domain_mismatch(): void {
    $this->configure_active_license_with_domains(
      'https://licensed.example.com',
      'https://other.example.com',
    );

    $this->assertFalse(\Zippio_License::is_domain_authorized());
  }

  public function test_domain_mismatch_blocks_premium_integrations(): void {
    $this->configure_active_license_with_domains(
      'https://licensed.example.com',
      'https://other.example.com',
    );

    $this->assertFalse(\Zippio_License::is_subscription_active());
    $this->assertFalse(\Zippio_License::can_use_places());
    $this->assertFalse(\Zippio_License::can_use_servicem8());
  }

  public function test_get_status_returns_domain_mismatch_with_actionable_message(): void {
    $expiration = '2027-06-15';
    $this->configure_active_license_with_domains(
      'https://licensed.example.com',
      'https://other.example.com',
      $expiration,
    );

    $status = \Zippio_License::get_status();

    $this->assertSame('domain_mismatch', $status['status']);
    $this->assertSame(
      'License is activated for licensed.example.com, but this site runs at other.example.com. Activate the license on this domain or update your Freemius account to restore premium integrations.',
      $status['message'],
    );
    $this->assertSame('other.example.com', $status['domain']);
    $this->assertSame('licensed.example.com', $status['authorized_domain']);
    $this->assertSame($expiration, $status['expires_at']);
  }

  public function test_get_authorized_domain_returns_host_from_freemius_site_url(): void {
    $stub = $this->configure_active_license();
    $stub->site_url = 'https://mysite.example.com/wp';

    $this->assertSame('mysite.example.com', \Zippio_License::get_authorized_domain());
  }

  public function test_get_authorized_domain_normalizes_site_url_without_scheme(): void {
    $stub = $this->configure_active_license();
    $stub->site_url = 'mysite.example.com';

    $this->assertSame('mysite.example.com', \Zippio_License::get_authorized_domain());
  }

  public function test_get_authorized_domain_returns_empty_when_not_registered(): void {
    $this->configure_unregistered_license();

    $this->assertSame('', \Zippio_License::get_authorized_domain());
  }

  public function test_is_domain_authorized_returns_true_when_not_registered(): void {
    zippio_test_set_home_url('https://other.example.com');
    $this->configure_unregistered_license();

    $this->assertTrue(\Zippio_License::is_domain_authorized());
  }

  public function test_get_admin_notice_returns_null_when_subscription_active(): void {
    $this->configure_active_license();

    $this->assertNull(\Zippio_License::get_admin_notice());
  }

  public function test_get_admin_notice_returns_expired_warning(): void {
    $this->configure_expired_license();

    $notice = \Zippio_License::get_admin_notice();

    $this->assertIsArray($notice);
    $this->assertSame('notice notice-warning', $notice['type']);
    $this->assertSame(
      \Zippio_License::get_premium_paused_message(),
      $notice['message'],
    );
    $this->assertSame('Renew subscription', $notice['account_link_text']);
  }

  public function test_get_admin_notice_returns_unregistered_error(): void {
    $this->configure_unregistered_license();

    $notice = \Zippio_License::get_admin_notice();

    $this->assertIsArray($notice);
    $this->assertSame('notice notice-error', $notice['type']);
    $this->assertSame(
      'Activate your license to enable Zippio integrations.',
      $notice['message'],
    );
    $this->assertSame('Activate license', $notice['account_link_text']);
  }

  public function test_get_admin_notice_returns_domain_mismatch_error(): void {
    $this->configure_active_license_with_domains(
      'https://licensed.example.com',
      'https://other.example.com',
    );

    $notice = \Zippio_License::get_admin_notice();

    $this->assertIsArray($notice);
    $this->assertSame('notice notice-error', $notice['type']);
    $this->assertSame(
      'License is activated for licensed.example.com, but this site runs at other.example.com. Activate the license on this domain or update your Freemius account to restore premium integrations.',
      $notice['message'],
    );
    $this->assertSame('Manage license & account', $notice['account_link_text']);
  }

  public function test_get_admin_notice_returns_inactive_warning_when_not_paying(): void {
    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = true;
    $stub->paying = false;
    $stub->active_valid_license = false;
    $stub->can_use_premium = false;
    zippio_test_set_fs_stub($stub);

    $notice = \Zippio_License::get_admin_notice();

    $this->assertIsArray($notice);
    $this->assertSame('notice notice-warning', $notice['type']);
    $this->assertSame(
      'No active subscription — address autocomplete and ServiceM8 require a renewed license. Email capture continues to work.',
      $notice['message'],
    );
    $this->assertSame('Renew subscription', $notice['account_link_text']);
  }

  public function test_get_admin_notice_returns_deactivated_warning_after_license_removal(): void {
    $this->configure_post_deactivation_state();

    $notice = \Zippio_License::get_admin_notice();

    $this->assertIsArray($notice);
    $this->assertSame('notice notice-warning', $notice['type']);
    $this->assertSame(
      \Zippio_License::get_premium_paused_message(),
      $notice['message'],
    );
    $this->assertSame('Reactivate license', $notice['account_link_text']);
  }

  public function test_get_status_returns_deactivated_when_unregistered_after_prior_activation(): void {
    $this->configure_post_deactivation_state();

    $status = \Zippio_License::get_status();

    $this->assertSame('deactivated', $status['status']);
    $this->assertSame(
      'License deactivated — address autocomplete and ServiceM8 automation are paused.',
      $status['message'],
    );
  }

  public function test_get_account_url_falls_back_to_settings_when_account_submenu_missing(): void {
    $this->configure_active_license();

    $url = \Zippio_License::get_account_url();

    $this->assertStringContainsString('page=zippio-settings', $url);
  }

  public function test_get_account_url_uses_freemius_account_when_submenu_registered(): void {
    $this->configure_active_license();
    $GLOBALS['submenu']['zippio'] = [
      ['Account', 'manage_options', 'zippio-account', 'Account'],
    ];
    \Zippio_License::invalidate_cache();

    $url = \Zippio_License::get_account_url();

    $this->assertStringContainsString('page=zippio-account', $url);
  }

  public function test_get_account_url_uses_activation_url_when_not_connected(): void {
    $this->configure_unregistered_license();

    $url = \Zippio_License::get_account_url();

    $this->assertStringContainsString('page=zippio', $url);
  }

  public function test_repeated_license_checks_hit_freemius_once_per_flag(): void {
    $stub = $this->configure_active_license();

    \Zippio_License::is_subscription_active();
    \Zippio_License::can_use_places();
    \Zippio_License::can_use_servicem8();
    \Zippio_License::get_status();
    \Zippio_License::get_plan_name();
    \Zippio_License::get_account_url();
    \Zippio_License::get_admin_notice();

    $this->assertSame(1, $stub->call_counts['is_paying'] ?? 0);
    $this->assertSame(1, $stub->call_counts['has_active_valid_license'] ?? 0);
    $this->assertSame(1, $stub->call_counts['can_use_premium_code'] ?? 0);
    $this->assertSame(1, $stub->call_counts['get_plan_name'] ?? 0);
    $this->assertSame(1, $stub->call_counts['get_account_url'] ?? 0);
  }

  public function test_register_freemius_hooks_invalidates_cache_on_license_change(): void {
    $stub = $this->configure_active_license();
    \Zippio_License::register_freemius_hooks();

    $this->assertArrayHasKey('after_license_change', $stub->actions);
    $this->assertArrayHasKey('after_license_activation', $stub->actions);
    $this->assertArrayHasKey('after_license_deactivation', $stub->actions);

    \Zippio_License::is_subscription_active();
    $this->assertSame(1, $stub->call_counts['is_paying'] ?? 0);

    foreach ($stub->actions['after_license_change'] as $callback) {
      $callback();
    }

    $stub->paying = false;
    $this->assertFalse(\Zippio_License::is_subscription_active());
    $this->assertSame(2, $stub->call_counts['is_paying'] ?? 0);
  }

  public function test_after_license_activation_sets_ever_activated_option(): void {
    $stub = $this->configure_unregistered_license();
    \Zippio_License::register_freemius_hooks();

    $this->assertFalse(get_option('zippio_license_ever_activated', false));

    foreach ($stub->actions['after_license_activation'] as $callback) {
      $callback();
    }

    $this->assertTrue(get_option('zippio_license_ever_activated', false));
    $this->assertTrue(\Zippio_License::has_ever_been_licensed());
  }

  public function test_after_license_activation_does_not_overwrite_existing_flag(): void {
    zippio_test_set_option('zippio_license_ever_activated', true);
    $stub = $this->configure_unregistered_license();
    \Zippio_License::register_freemius_hooks();

    foreach ($stub->actions['after_license_activation'] as $callback) {
      $callback();
    }

    $this->assertTrue(get_option('zippio_license_ever_activated', false));
  }

  public function test_after_license_deactivation_sets_ever_activated_option(): void {
    $stub = $this->configure_unregistered_license();
    \Zippio_License::register_freemius_hooks();

    $this->assertFalse(get_option('zippio_license_ever_activated', false));

    foreach ($stub->actions['after_license_deactivation'] as $callback) {
      $callback();
    }

    $this->assertTrue(get_option('zippio_license_ever_activated', false));
    $this->assertTrue(\Zippio_License::can_access_core_features());
  }

  public function test_unregistered_without_flag_denies_core_access(): void {
    $this->configure_unregistered_license();

    $this->assertFalse(\Zippio_License::has_ever_been_licensed());
    $this->assertFalse(\Zippio_License::can_access_core_features());
    $this->assertTrue(\Zippio_License::requires_license_activation());
    $this->assertFalse(\Zippio_License::can_configure_email_settings());
  }

  public function test_fresh_install_requires_license_activation_before_core_access(): void {
    $this->configure_unregistered_license();

    $this->assertFalse(\Zippio_License::is_plugin_connected());
    $this->assertFalse(\Zippio_License::has_ever_been_licensed());
    $this->assertFalse(\Zippio_License::can_access_core_features());
    $this->assertTrue(\Zippio_License::requires_license_activation());
    $this->assertFalse(\Zippio_License::can_configure_email_settings());
  }

  public function test_fresh_install_without_freemius_requires_license_activation(): void {
    zippio_test_reset_fs_stub();

    $this->assertFalse(\Zippio_License::is_plugin_connected());
    $this->assertFalse(\Zippio_License::has_ever_been_licensed());
    $this->assertFalse(\Zippio_License::can_access_core_features());
    $this->assertTrue(\Zippio_License::requires_license_activation());
    $this->assertFalse(\Zippio_License::can_configure_email_settings());
  }

  public function test_post_deactivation_grants_core_access_without_active_connection(): void {
    $this->configure_post_deactivation_state();

    $this->assertFalse(\Zippio_License::is_plugin_connected());
    $this->assertTrue(\Zippio_License::has_ever_been_licensed());
    $this->assertTrue(\Zippio_License::can_access_core_features());
    $this->assertFalse(\Zippio_License::requires_license_activation());
    $this->assertTrue(\Zippio_License::can_configure_email_settings());
    $this->assertFalse(\Zippio_License::is_subscription_active());
    $this->assertFalse(\Zippio_License::can_use_places());
    $this->assertFalse(\Zippio_License::can_use_servicem8());
  }

  public function test_active_subscription_grants_core_and_premium_access(): void {
    $this->configure_active_license();

    $this->assertTrue(\Zippio_License::is_plugin_connected());
    $this->assertFalse(\Zippio_License::has_ever_been_licensed());
    $this->assertTrue(\Zippio_License::can_access_core_features());
    $this->assertFalse(\Zippio_License::requires_license_activation());
    $this->assertTrue(\Zippio_License::can_configure_email_settings());
    $this->assertTrue(\Zippio_License::is_subscription_active());
    $this->assertTrue(\Zippio_License::can_use_places());
    $this->assertTrue(\Zippio_License::can_use_servicem8());
  }

  public function test_active_subscription_with_prior_activation_flag_still_grants_core_access(): void {
    zippio_test_set_option('zippio_license_ever_activated', true);
    $this->configure_active_license();

    $this->assertTrue(\Zippio_License::is_plugin_connected());
    $this->assertTrue(\Zippio_License::has_ever_been_licensed());
    $this->assertTrue(\Zippio_License::can_access_core_features());
    $this->assertFalse(\Zippio_License::requires_license_activation());
    $this->assertTrue(\Zippio_License::can_configure_email_settings());
    $this->assertTrue(\Zippio_License::is_subscription_active());
    $this->assertTrue(\Zippio_License::can_use_places());
    $this->assertTrue(\Zippio_License::can_use_servicem8());
  }

  public function test_expired_subscription_retains_core_access_when_still_connected(): void {
    $this->configure_expired_license();

    $this->assertTrue(\Zippio_License::is_plugin_connected());
    $this->assertFalse(\Zippio_License::has_ever_been_licensed());
    $this->assertTrue(\Zippio_License::can_access_core_features());
    $this->assertFalse(\Zippio_License::requires_license_activation());
    $this->assertTrue(\Zippio_License::can_configure_email_settings());
    $this->assertFalse(\Zippio_License::is_subscription_active());
    $this->assertFalse(\Zippio_License::can_use_places());
    $this->assertFalse(\Zippio_License::can_use_servicem8());
    $this->assertTrue(\Zippio_License::can_send_email());
  }

  public function test_registered_but_inactive_subscription_still_allows_core_access(): void {
    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = true;
    $stub->paying = false;
    $stub->active_valid_license = false;
    $stub->can_use_premium = false;
    zippio_test_set_fs_stub($stub);

    $this->assertTrue(\Zippio_License::is_plugin_connected());
    $this->assertFalse(\Zippio_License::has_ever_been_licensed());
    $this->assertTrue(\Zippio_License::can_access_core_features());
    $this->assertFalse(\Zippio_License::requires_license_activation());
    $this->assertTrue(\Zippio_License::can_configure_email_settings());
    $this->assertFalse(\Zippio_License::is_subscription_active());
    $this->assertFalse(\Zippio_License::can_use_places());
    $this->assertFalse(\Zippio_License::can_use_servicem8());
  }

  public function test_has_ever_been_licensed_reads_persistent_option(): void {
    $this->assertFalse(\Zippio_License::has_ever_been_licensed());

    zippio_test_set_option('zippio_license_ever_activated', true);
    \Zippio_License::invalidate_cache();

    $this->assertTrue(\Zippio_License::has_ever_been_licensed());
  }

  public function test_is_plugin_connected_returns_false_when_freemius_unavailable(): void {
    zippio_test_reset_fs_stub();

    $this->assertFalse(\Zippio_License::is_plugin_connected());
  }

  public function test_can_use_zia_during_setup_when_connected_without_active_subscription(): void {
    zippio_test_set_option(\Zippio_Setup_Wizard_Constants::OPTION_KEY, [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
      'current_step' => 1,
    ]);

    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = true;
    $stub->paying = false;
    $stub->trial = false;
    $stub->active_valid_license = false;
    $stub->can_use_premium = false;
    zippio_test_set_fs_stub($stub);
    \Zippio_License::invalidate_cache();

    $this->assertFalse(\Zippio_License::is_subscription_active());
    $this->assertTrue(\Zippio_License::can_access_core_features());
    $this->assertTrue(\Zippio_License::can_use_zia());
  }

  public function test_can_use_zia_requires_subscription_after_setup_wizard(): void {
    zippio_test_set_option(\Zippio_Setup_Wizard_Constants::OPTION_KEY, [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      'current_step' => 11,
    ]);

    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = true;
    $stub->paying = false;
    $stub->trial = false;
    $stub->active_valid_license = false;
    $stub->can_use_premium = false;
    zippio_test_set_fs_stub($stub);
    \Zippio_License::invalidate_cache();

    $this->assertFalse(\Zippio_License::is_subscription_active());
    $this->assertFalse(\Zippio_License::can_use_zia());
  }

  public function test_can_use_zia_false_when_expired_even_during_setup(): void {
    zippio_test_set_option(\Zippio_Setup_Wizard_Constants::OPTION_KEY, [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
      'current_step' => 2,
    ]);

    $this->configure_expired_license();
    \Zippio_License::invalidate_cache();

    $this->assertFalse(\Zippio_License::can_use_zia());
  }
}
