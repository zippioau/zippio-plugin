<?php

class Zippio_Admin_Settings {
  public const SETTINGS_GROUP = 'zippio_settings';

  /** Options registered on the shared Settings → Save form (also used by setup wizard steps). */
  private const SETTINGS_OPTIONS = [
    'zippio_email_settings',
    'zippio_servicem8_settings',
    'zippio_places_settings',
    'zippio_google_recaptcha_settings',
    Zippio_Form_Appearance::OPTION_DEFAULTS,
  ];

  public function __construct() {
    add_action('admin_init', [$this, 'register_settings']);
  }

  public function register_settings(): void {
    register_setting(self::SETTINGS_GROUP, 'zippio_email_settings', [
      'type' => 'array',
      'sanitize_callback' => [Zippio_Settings_Sanitizer::class, 'sanitize_email_settings'],
    ]);
    register_setting(self::SETTINGS_GROUP, 'zippio_servicem8_settings', [
      'type' => 'array',
      'sanitize_callback' => [Zippio_Settings_Sanitizer::class, 'sanitize_servicem8_settings'],
    ]);
    register_setting(self::SETTINGS_GROUP, 'zippio_places_settings', [
      'type' => 'array',
      'sanitize_callback' => [Zippio_Settings_Sanitizer::class, 'sanitize_places_settings'],
    ]);
    register_setting(self::SETTINGS_GROUP, 'zippio_google_recaptcha_settings', [
      'type' => 'array',
      'sanitize_callback' => [Zippio_Settings_Sanitizer::class, 'sanitize_google_recaptcha_settings'],
    ]);
    register_setting(self::SETTINGS_GROUP, Zippio_Form_Appearance::OPTION_DEFAULTS, [
      'type' => 'array',
      'default' => Zippio_Form_Appearance::get_defaults(),
      'sanitize_callback' => [Zippio_Form_Appearance::class, 'sanitize_global_defaults'],
    ]);

    foreach (self::SETTINGS_OPTIONS as $option_name) {
      add_filter(
        'pre_update_option_'.$option_name,
        static function ($value, $old_value) use ($option_name) {
          return self::preserve_settings_option_when_not_posted($option_name, $value, $old_value);
        },
        10,
        2,
      );
    }
  }

  /**
   * options.php updates every option in a settings group. Wizard steps POST one block at a time.
   *
   * @param mixed $value
   * @param mixed $old_value
   * @return mixed
   */
  public static function preserve_settings_option_when_not_posted(
    string $option_name,
    $value,
    $old_value,
  ) {
    if (!self::is_settings_group_options_post()) {
      return $value;
    }

    if (array_key_exists($option_name, $_POST)) {
      return $value;
    }

    return $old_value;
  }

  private static function is_settings_group_options_post(): bool {
    if (!is_admin()) {
      return false;
    }

    $action = isset($_POST['action']) ? wp_unslash((string) $_POST['action']) : '';
    if ($action !== 'update') {
      return false;
    }

    $option_page = isset($_POST['option_page']) ? wp_unslash((string) $_POST['option_page']) : '';

    return $option_page === self::SETTINGS_GROUP;
  }

  /**
   * @return array{
   *   email_settings: array<string, mixed>,
   *   servicem8_connection: array<string, mixed>,
   *   places_settings: array<string, mixed>,
   *   google_recaptcha_settings: array<string, mixed>,
   *   license_status: array<string, mixed>,
   *   license_plan_name: string,
   *   license_account_url: string,
   *   settings_license_only: bool,
   *   encrypted_secrets: array<string, string>,
   *   form_appearance_defaults: array<string, mixed>
   * }
   */
  public function get_view_data(): array {
    $email_settings = get_option('zippio_email_settings', []);
    $places_settings = get_option('zippio_places_settings', []);
    $google_recaptcha_settings = get_option('zippio_google_recaptcha_settings', []);

    $encrypted_secrets = [
      'smtp_password' => isset($email_settings['smtp_password']) ? (string) $email_settings['smtp_password'] : '',
      'recaptcha_secret_key' => isset($google_recaptcha_settings['secret_key']) ? (string) $google_recaptcha_settings['secret_key'] : '',
    ];

    unset($email_settings['smtp_password']);
    unset($places_settings['api_key']);
    unset($google_recaptcha_settings['secret_key']);

    return [
      'email_settings' => $email_settings,
      'servicem8_connection' => $this->get_servicem8_connection_view_data(),
      'places_settings' => $places_settings,
      'google_recaptcha_settings' => $google_recaptcha_settings,
      'encrypted_secrets' => $encrypted_secrets,
      'license_status' => Zippio_License::get_status(),
      'license_plan_name' => Zippio_License::get_plan_name(),
      'license_account_url' => Zippio_License::get_account_url(),
      'settings_license_only' => Zippio_Admin_Access::is_settings_license_only(),
      'form_appearance_defaults' => zippio_get_global_form_appearance_defaults(),
    ];
  }

  /**
   * @return array{
   *   oauth_configured: bool,
   *   status: string,
   *   connected_at: int,
   *   scope: string,
   *   last_error: string,
   *   connect_url: string,
   *   disconnect_url: string,
   * }
   */
  private function get_servicem8_connection_view_data(): array {
    $proxy_config = new Zippio_ServiceM8_OAuth_Proxy_Config();
    $tokens = new Zippio_ServiceM8_OAuth_Tokens();

    return [
      'oauth_configured' => $proxy_config->is_configured(),
      'status' => $tokens->get_connection_status(),
      'connected_at' => $tokens->get_connected_at(),
      'scope' => $tokens->get_scope(),
      'last_error' => $tokens->get_last_error(),
      'connect_url' => zippio_get_servicem8_oauth_connect_url(),
      'disconnect_url' => zippio_get_servicem8_oauth_disconnect_url(),
    ];
  }
}
