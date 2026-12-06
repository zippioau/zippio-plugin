<?php

defined('ABSPATH') || exit;

/**
 * Admin page access control for fresh install vs post-deactivation license states.
 */
class Zippio_Admin_Access {
  public const PAGE_FORMS = 'zippio';
  public const PAGE_NEW_FORM = 'zippio-new';
  public const PAGE_EDIT_FORM = 'zippio-edit';
  public const PAGE_SETTINGS = 'zippio-settings';

  public const PAGE_DELIVERY_FAILURES = 'zippio-delivery-failures';

  /** Hidden admin page; must match Zippio_Setup_Wizard_Constants::ADMIN_PAGE_SLUG. */
  public const PAGE_SETUP_WIZARD = Zippio_Setup_Wizard_Constants::ADMIN_PAGE_SLUG;

  /** @var list<string> */
  private const GATED_SETTINGS_OPTIONS = [
    'zippio_email_settings',
    'zippio_servicem8_settings',
    'zippio_places_settings',
    'zippio_google_recaptcha_settings',
  ];

  public static function register_hooks(): void {
    add_action('admin_init', [self::class, 'register_settings_save_guards'], 1);
  }

  public static function register_settings_save_guards(): void {
    if (!self::requires_activation_gate()) {
      return;
    }

    foreach (self::GATED_SETTINGS_OPTIONS as $option_name) {
      add_filter(
        'pre_update_option_'.$option_name,
        [self::class, 'reject_settings_update'],
        10,
        3,
      );
    }
  }

  /**
   * @param mixed $value
   * @param mixed $old_value
   */
  public static function reject_settings_update($value, $old_value, string $option): mixed {
    return $old_value;
  }

  public static function user_can_manage(): bool {
    return current_user_can('manage_options');
  }

  public static function requires_activation_gate(): bool {
    return Zippio_License::requires_license_activation();
  }

  public static function can_access_core_admin(): bool {
    return self::user_can_manage() && Zippio_License::can_access_core_features();
  }

  public static function can_access_settings_tab(string $tab): bool {
    if (!self::user_can_manage()) {
      return false;
    }

    if ($tab === 'license') {
      return true;
    }

    return Zippio_License::can_access_core_features();
  }

  public static function is_settings_license_only(): bool {
    return self::requires_activation_gate();
  }

  /**
   * Prefer the Freemius connect screen on fresh installs; fall back to License settings.
   */
  public static function get_activation_redirect_url(): string {
    if (!Zippio_License::is_plugin_connected()) {
      if (self::is_freemius_connect_available()) {
        return admin_url('admin.php?page='.self::PAGE_FORMS);
      }

      return admin_url('admin.php?page='.self::PAGE_SETTINGS);
    }

    return admin_url('admin.php?page='.self::PAGE_SETTINGS);
  }

  public static function maybe_redirect_for_activation(): void {
    if (!self::requires_activation_gate()) {
      return;
    }

    $redirect_url = self::get_activation_redirect_url();
    $current_page = isset($_GET['page']) ? sanitize_text_field(wp_unslash((string) $_GET['page'])) : '';

    if ($current_page !== '' && self::url_points_to_admin_page($redirect_url, $current_page)) {
      return;
    }

    if ($current_page === self::PAGE_SETUP_WIZARD) {
      return;
    }

    wp_safe_redirect($redirect_url);
    exit;
  }

  public static function enforce_page_access(bool $require_core_access = true): void {
    if (!self::user_can_manage()) {
      wp_die('You do not have sufficient permissions to access this page.');
    }

    if ($require_core_access) {
      self::maybe_redirect_for_activation();
    }
  }

  private static function is_freemius_connect_available(): bool {
    if (function_exists('zippio_fs_is_configured') && !zippio_fs_is_configured()) {
      return false;
    }

    if (function_exists('zippio_fs')) {
      return zippio_fs() !== null;
    }

    global $zippio_fs;

    return isset($zippio_fs) && is_object($zippio_fs);
  }

  private static function url_points_to_admin_page(string $url, string $page_slug): bool {
    $query = parse_url($url, PHP_URL_QUERY);
    if (!is_string($query)) {
      return false;
    }

    parse_str($query, $params);

    return ($params['page'] ?? '') === $page_slug;
  }
}
