<?php

defined('ABSPATH') || exit;

/**
 * Central license gate for Zippio premium integrations.
 *
 * Two-tier access model:
 * - Core tier: forms and email settings (requires Freemius connection or prior activation)
 * - Premium tier: address autocomplete and ServiceM8 (requires active paying subscription or trial)
 *
 * The ever-activated flag persists across deactivation/expiry so core features remain
 * available on sites that previously activated a license.
 *
 * All Freemius SDK access for licensing must go through this class.
 */
class Zippio_License {
  private const EVER_ACTIVATED_OPTION = 'zippio_license_ever_activated';

  /** @var array<string, mixed> */
  private static array $cache = [];

  public static function register_hooks(): void {
    add_action('zippio_fs_loaded', [self::class, 'register_freemius_hooks']);
  }

  public static function register_freemius_hooks(): void {
    $fs = self::get_freemius();
    if ($fs === null || !method_exists($fs, 'add_action')) {
      return;
    }

    $fs->add_action('after_license_activation', [self::class, 'handle_license_activation']);
    $fs->add_action('after_license_deactivation', [self::class, 'handle_license_deactivation']);
    $fs->add_action('after_license_change', [self::class, 'handle_license_change']);
  }

  public static function handle_license_activation(): void {
    self::mark_ever_activated();
    self::invalidate_cache();
  }

  /**
   * License removal still proves the site was licensed; keep core access afterward.
   */
  public static function handle_license_deactivation(): void {
    self::mark_ever_activated();
    self::invalidate_cache();
  }

  public static function handle_license_change(): void {
    if (self::is_plugin_connected()) {
      self::mark_ever_activated();
    }

    self::invalidate_cache();
  }

  public static function invalidate_cache(): void {
    self::$cache = [];
  }

  /**
   * @return bool Whether the option was newly set (false if already set).
   */
  private static function mark_ever_activated(): bool {
    if (get_option(self::EVER_ACTIVATED_OPTION, false)) {
      return false;
    }

    return update_option(self::EVER_ACTIVATED_OPTION, true, false);
  }

  /**
   * Whether the site has a valid, non-expired paying subscription or active trial.
   */
  public static function is_subscription_active(): bool {
    return (bool) apply_filters(
      'zippio_license_active',
      self::memoize('subscription_active', [self::class, 'evaluate_subscription_active']),
    );
  }

  /**
   * Whether the site is registered with Freemius (license connected).
   */
  public static function is_plugin_connected(): bool {
    return self::memoize('plugin_connected', static function (): bool {
      $fs = self::get_freemius();
      if ($fs === null) {
        return false;
      }

      return (bool) $fs->is_registered();
    });
  }

  /**
   * Whether a license was ever activated on this site (persistent after deactivation).
   */
  public static function has_ever_been_licensed(): bool {
    return self::memoize('ever_licensed', static function (): bool {
      return (bool) get_option(self::EVER_ACTIVATED_OPTION, false);
    });
  }

  /**
   * Whether core plugin features (forms, email settings) are available.
   *
   * Active connection or prior activation grants access; fresh installs require activation.
   */
  public static function can_access_core_features(): bool {
    return self::is_plugin_connected() || self::has_ever_been_licensed();
  }

  /**
   * Whether the site is a fresh install that must activate a license before core access.
   */
  public static function requires_license_activation(): bool {
    return !self::can_access_core_features();
  }

  /**
   * Whether email notification settings can be configured in admin.
   */
  public static function can_configure_email_settings(): bool {
    return self::can_access_core_features();
  }

  public static function can_use_places(): bool {
    return self::is_subscription_active();
  }

  public static function can_use_servicem8(): bool {
    return self::is_subscription_active();
  }

  /**
   * Whether the admin Zia setup assistant chat may be used.
   *
   * Active trial or subscription always qualifies. During setup wizard, a Freemius-connected
   * site may chat before billing/trial starts so onboarding help matches the licence prompt.
   */
  public static function can_use_zia(): bool {
    if (self::is_subscription_active()) {
      return true;
    }

    if (!self::can_access_core_features() || !self::is_plugin_connected()) {
      return false;
    }

    $fs = self::get_freemius();
    if ($fs !== null && self::is_license_expired($fs)) {
      return false;
    }

    return self::is_setup_wizard_open();
  }

  private static function is_setup_wizard_open(): bool {
    if (!class_exists('Zippio_Setup_Wizard_Constants', false)
      || !class_exists('Zippio_Setup_Wizard', false)) {
      return false;
    }

    $status = Zippio_Setup_Wizard::get_status();

    return in_array(
      $status,
      [
        Zippio_Setup_Wizard_Constants::STATUS_PENDING,
        Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
      ],
      true,
    );
  }

  /**
   * Email delivery is intentionally not gated by subscription status.
   */
  public static function can_send_email(): bool {
    return true;
  }

  /**
   * User-facing message when core features work but premium integrations are paused.
   */
  public static function get_premium_paused_message(): string {
    return __(
      'No active subscription — address autocomplete and ServiceM8 require a renewed license. Email capture continues to work.',
      'zippio',
    );
  }

  /**
   * Whether premium integrations (address autocomplete, ServiceM8) are blocked by license state.
   */
  public static function is_premium_unavailable(): bool {
    return !self::is_subscription_active();
  }

  /**
   * Host registered with Freemius for this license activation.
   */
  public static function get_authorized_domain(): string {
    return self::memoize('authorized_domain', static function (): string {
      $fs = self::get_freemius();
      if ($fs === null || !$fs->is_registered()) {
        return '';
      }

      if (!method_exists($fs, 'get_site')) {
        return '';
      }

      $site = $fs->get_site();
      if (!is_object($site) || !property_exists($site, 'url')) {
        return '';
      }

      return self::extract_host_from_url((string) $site->url);
    });
  }

  /**
   * Whether the current WordPress site host matches the Freemius activation domain.
   */
  public static function is_domain_authorized(): bool {
    return self::memoize('domain_authorized', static function (): bool {
      $fs = self::get_freemius();
      if ($fs === null || !$fs->is_registered()) {
        return true;
      }

      $authorized = self::get_authorized_domain();
      if ($authorized === '') {
        return false;
      }

      $current = self::get_current_domain();
      if ($current === '') {
        return false;
      }

      return self::normalize_host($current) === self::normalize_host($authorized);
    });
  }

  public static function get_plan_name(): string {
    return self::memoize('plan_name', static function (): string {
      $fs = self::get_freemius();
      if ($fs === null || !method_exists($fs, 'get_plan_name')) {
        return '';
      }

      $plan_name = $fs->get_plan_name();

      return is_string($plan_name) ? $plan_name : '';
    });
  }

  public static function get_account_url(): string {
    return self::memoize('account_url', static function (): string {
      $fs = self::get_freemius();
      if ($fs === null) {
        return zippio_get_license_settings_admin_url();
      }

      if (!self::is_plugin_connected()) {
        if (method_exists($fs, 'get_activation_url')) {
          $activation_url = $fs->get_activation_url();

          return is_string($activation_url) && $activation_url !== ''
            ? $activation_url
            : zippio_get_license_settings_admin_url();
        }

        return zippio_get_license_settings_admin_url();
      }

      if (!method_exists($fs, 'get_account_url')) {
        return zippio_get_license_settings_admin_url();
      }

      $account_url = $fs->get_account_url();
      if (!is_string($account_url) || $account_url === '') {
        return zippio_get_license_settings_admin_url();
      }

      $account_page = zippio_parse_admin_page_slug($account_url);
      if (zippio_is_admin_submenu_registered(Zippio_Admin_Access::PAGE_FORMS, $account_page)) {
        return $account_url;
      }

      return zippio_get_license_settings_admin_url();
    });
  }

  /**
   * Admin notice payload for inactive subscription states.
   *
   * @return array{type: string, message: string, account_link_text: string}|null
   */
  public static function get_admin_notice(): ?array {
    return self::memoize('admin_notice', static function (): ?array {
      $status = self::get_status();

      switch ($status['status']) {
        case 'active':
          return null;

        case 'expired':
          return [
            'type' => 'notice notice-warning',
            'message' => self::get_premium_paused_message(),
            'account_link_text' => __('Renew subscription', 'zippio'),
          ];

        case 'deactivated':
          return [
            'type' => 'notice notice-warning',
            'message' => self::get_premium_paused_message(),
            'account_link_text' => __('Reactivate license', 'zippio'),
          ];

        case 'unregistered':
          return [
            'type' => 'notice notice-error',
            'message' => __(
              'Activate your license to enable Zippio integrations.',
              'zippio',
            ),
            'account_link_text' => __('Activate license', 'zippio'),
          ];

        case 'domain_mismatch':
          return [
            'type' => 'notice notice-error',
            'message' => $status['message'],
            'account_link_text' => __('Manage license & account', 'zippio'),
          ];

        case 'inactive':
          return [
            'type' => 'notice notice-warning',
            'message' => self::can_access_core_features()
              ? self::get_premium_paused_message()
              : $status['message'],
            'account_link_text' => $status['message'] === __('License service is unavailable.', 'zippio')
              ? __('Manage license & account', 'zippio')
              : __('Renew subscription', 'zippio'),
          ];

        default:
          return [
            'type' => 'notice notice-warning',
            'message' => $status['message'],
            'account_link_text' => __('Manage license & account', 'zippio'),
          ];
      }
    });
  }

  /**
   * @return array{
   *   status: string,
   *   message: string,
   *   domain: string,
   *   authorized_domain: string,
   *   expires_at: string|null
   * }
   */
  public static function get_status(): array {
    return self::memoize('status', static function (): array {
      $domain = self::get_current_domain();
      $authorized_domain = self::get_authorized_domain();
      $fs = self::get_freemius();

      if ($fs === null) {
        return [
          'status' => 'inactive',
          'message' => __('License service is unavailable.', 'zippio'),
          'domain' => $domain,
          'authorized_domain' => $authorized_domain,
          'expires_at' => null,
        ];
      }

      if (!$fs->is_registered()) {
        if (self::has_ever_been_licensed()) {
          return [
            'status' => 'deactivated',
            'message' => __(
              'License deactivated — address autocomplete and ServiceM8 automation are paused.',
              'zippio',
            ),
            'domain' => $domain,
            'authorized_domain' => $authorized_domain,
            'expires_at' => self::get_license_expiration($fs),
          ];
        }

        return [
          'status' => 'unregistered',
          'message' => __('Plugin is not connected to a Freemius account.', 'zippio'),
          'domain' => $domain,
          'authorized_domain' => $authorized_domain,
          'expires_at' => self::get_license_expiration($fs),
        ];
      }

      if (self::is_subscription_active()) {
        return [
          'status' => 'active',
          'message' => __('Subscription is active.', 'zippio'),
          'domain' => $domain,
          'authorized_domain' => $authorized_domain,
          'expires_at' => self::get_license_expiration($fs),
        ];
      }

      if (!self::is_domain_authorized()) {
        return [
          'status' => 'domain_mismatch',
          'message' => self::get_domain_mismatch_message($domain, $authorized_domain),
          'domain' => $domain,
          'authorized_domain' => $authorized_domain,
          'expires_at' => self::get_license_expiration($fs),
        ];
      }

      if (self::is_license_expired($fs)) {
        return [
          'status' => 'expired',
          'message' => __(
            'Subscription has expired. Renew to restore premium integrations.',
            'zippio',
          ),
          'domain' => $domain,
          'authorized_domain' => $authorized_domain,
          'expires_at' => self::get_license_expiration($fs),
        ];
      }

      return [
        'status' => 'inactive',
        'message' => __(
          'No active subscription — address autocomplete and ServiceM8 require a renewed license. Email capture continues to work.',
          'zippio',
        ),
        'domain' => $domain,
        'authorized_domain' => $authorized_domain,
        'expires_at' => self::get_license_expiration($fs),
      ];
    });
  }

  private static function evaluate_subscription_active(): bool {
    $fs = self::get_freemius();
    if ($fs === null) {
      return false;
    }

    if (!$fs->is_registered()) {
      return false;
    }

    if (!self::is_domain_authorized()) {
      return false;
    }

    $isPaying = $fs->is_paying();
    $isTrial = method_exists($fs, 'is_trial') && $fs->is_trial();
    if (!$isPaying && !$isTrial) {
      return false;
    }

    if (!$fs->has_active_valid_license()) {
      return false;
    }

    if (!$fs->can_use_premium_code()) {
      return false;
    }

    if (self::is_license_expired($fs)) {
      return false;
    }

    return true;
  }

  private static function get_domain_mismatch_message(string $current_domain, string $authorized_domain): string {
    $current_label = $current_domain !== '' ? $current_domain : __('this site', 'zippio');
    $authorized_label = $authorized_domain !== '' ? $authorized_domain : __('another domain', 'zippio');

    return sprintf(
      __(
        'License is activated for %1$s, but this site runs at %2$s. Activate the license on this domain or update your Freemius account to restore premium integrations.',
        'zippio',
      ),
      $authorized_label,
      $current_label,
    );
  }

  /**
   * @return object|null
   */
  private static function get_freemius() {
    if (function_exists('zippio_fs')) {
      $fs = zippio_fs();

      if (is_object($fs)) {
        return $fs;
      }
    }

    global $zippio_fs;

    return (isset($zippio_fs) && is_object($zippio_fs)) ? $zippio_fs : null;
  }

  private static function is_license_expired(object $fs): bool {
    if (!method_exists($fs, '_get_license')) {
      return false;
    }

    $license = $fs->_get_license();
    if (!is_object($license) || !method_exists($license, 'is_expired')) {
      return false;
    }

    return (bool) $license->is_expired();
  }

  private static function get_license_expiration(object $fs): ?string {
    if (!method_exists($fs, '_get_license')) {
      return null;
    }

    $license = $fs->_get_license();
    if (!is_object($license) || !property_exists($license, 'expiration')) {
      return null;
    }

    $expiration = $license->expiration;

    return is_string($expiration) && $expiration !== '' ? $expiration : null;
  }

  private static function get_current_domain(): string {
    return self::memoize('current_domain', static function (): string {
      if (!function_exists('home_url')) {
        return '';
      }

      $host = parse_url(home_url(), PHP_URL_HOST);

      return is_string($host) ? $host : '';
    });
  }

  private static function extract_host_from_url(string $url): string {
    if ($url === '') {
      return '';
    }

    if (!preg_match('#^https?://#i', $url)) {
      $url = 'https://'.ltrim($url, '/');
    }

    $host = parse_url($url, PHP_URL_HOST);

    return is_string($host) ? $host : '';
  }

  private static function normalize_host(string $host): string {
    return strtolower($host);
  }

  /**
   * @template T
   *
   * @param callable(): T $resolver
   *
   * @return T
   */
  private static function memoize(string $key, callable $resolver): mixed {
    if (array_key_exists($key, self::$cache)) {
      return self::$cache[$key];
    }

    self::$cache[$key] = $resolver();

    return self::$cache[$key];
  }
}
