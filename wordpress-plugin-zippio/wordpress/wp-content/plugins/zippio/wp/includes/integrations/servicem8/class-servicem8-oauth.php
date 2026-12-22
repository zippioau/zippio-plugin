<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * ServiceM8 OAuth authorization flow via zippio-proxy (connect, handoff, disconnect).
 */
class Zippio_ServiceM8_OAuth {
  public const NONCE_CONNECT = 'zippio_servicem8_oauth_connect';

  public const NONCE_DISCONNECT = 'zippio_servicem8_oauth_disconnect';

  public const NOTICE_ARG = 'servicem8_oauth';

  public const HANDOFF_ARG = 'handoff';

  public const NOTICE_CONNECTED = 'connected';

  public const NOTICE_DISCONNECTED = 'disconnected';

  public const NOTICE_ERROR = 'error';

  public const ERROR_CODE_ARG = 'servicem8_oauth_error';

  /** Query arg on connect/disconnect admin-post URLs to return to the setup wizard after OAuth. */
  public const RETURN_TO_ARG = 'return_to';

  public const RETURN_STEP_ARG = 'wizard_step';

  public const RETURN_TO_WIZARD = 'wizard';

  /** Per-user transient prefix; suffix is user ID. TTL {@see RETURN_CONTEXT_TTL}. */
  public const RETURN_CONTEXT_TRANSIENT_PREFIX = 'zippio_servicem8_oauth_return_';

  private const RETURN_CONTEXT_TTL = 900;

  private Zippio_ServiceM8_OAuth_Proxy_Config $proxy_config;

  private Zippio_ServiceM8_OAuth_Tokens $tokens;

  public function __construct(
    ?Zippio_ServiceM8_OAuth_Proxy_Config $proxy_config = null,
    ?Zippio_ServiceM8_OAuth_Tokens $tokens = null,
  ) {
    $this->proxy_config = $proxy_config ?? new Zippio_ServiceM8_OAuth_Proxy_Config();
    $this->tokens = $tokens ?? new Zippio_ServiceM8_OAuth_Tokens();

    add_action('admin_post_zippio_servicem8_oauth_connect', [$this, 'handle_connect']);
    add_action('admin_post_zippio_servicem8_oauth_disconnect', [$this, 'handle_disconnect']);
    add_action('admin_menu', [$this, 'register_settings_handoff_hook'], 999);
    add_filter('allowed_redirect_hosts', [$this, 'allow_proxy_redirect_host']);
  }

  /**
   * Register handoff processing before the settings screen renders.
   */
  public function register_settings_handoff_hook(): void {
    $page_hooks = [
      get_plugin_page_hookname(
        Zippio_Admin_Access::PAGE_SETTINGS,
        Zippio_Admin_Access::PAGE_FORMS,
      ),
      get_plugin_page_hookname(
        Zippio_Admin_Access::PAGE_SETUP_WIZARD,
        Zippio_Admin_Access::PAGE_FORMS,
      ),
    ];

    foreach ($page_hooks as $hook) {
      if (!is_string($hook) || $hook === '') {
        continue;
      }

      add_action('load-'.$hook, [$this, 'maybe_complete_connect_handoff']);
    }
  }

  /**
   * Allow wp_safe_redirect to the OAuth proxy connect endpoint.
   *
   * @param string[] $hosts
   * @return string[]
   */
  public function allow_proxy_redirect_host(array $hosts): array {
    foreach (
      [
        $this->proxy_config->get_browser_proxy_base_url(),
        $this->proxy_config->get_proxy_base_url(),
      ] as $base_url
    ) {
      if ($base_url === '') {
        continue;
      }

      $host = wp_parse_url($base_url, PHP_URL_HOST);
      if (is_string($host) && $host !== '' && !in_array($host, $hosts, true)) {
        $hosts[] = $host;
      }
    }

    return $hosts;
  }

  public function handle_connect(): void {
    $this->require_manage_options();
    $this->capture_connect_return_context_from_request();

    if (!$this->verify_request_nonce(self::NONCE_CONNECT, false)) {
      $this->redirect_to_settings(self::NOTICE_ERROR, 'nonce_failed');
    }

    if (!Zippio_License::can_use_servicem8()) {
      $this->redirect_to_settings(self::NOTICE_ERROR, 'license_inactive');
    }

    if (!$this->proxy_config->is_configured()) {
      $this->redirect_to_settings(self::NOTICE_ERROR, 'not_configured');
    }

    $connect_url = $this->proxy_config->get_connect_url($this->get_connect_return_url());
    if ($connect_url === '') {
      $this->redirect_to_settings(self::NOTICE_ERROR, 'not_configured');
    }

    wp_safe_redirect($connect_url);
    exit;
  }

  /**
   * Exchange a one-time proxy handoff after OAuth completes (settings page load).
   */
  public function maybe_complete_connect_handoff(): void {
    // phpcs:disable WordPress.Security.NonceVerification.Recommended
    $notice = isset($_GET[self::NOTICE_ARG])
      ? sanitize_key(wp_unslash((string) $_GET[self::NOTICE_ARG]))
      : '';
    $handoff = isset($_GET[self::HANDOFF_ARG])
      ? sanitize_text_field(wp_unslash((string) $_GET[self::HANDOFF_ARG]))
      : '';
    // phpcs:enable

    if ($notice !== self::NOTICE_CONNECTED || $handoff === '') {
      return;
    }

    if (!current_user_can('manage_options')) {
      return;
    }

    if (!Zippio_License::can_use_servicem8()) {
      $this->redirect_to_settings(self::NOTICE_ERROR, 'license_inactive');
    }

    if (!$this->proxy_config->is_configured()) {
      $this->redirect_to_settings(self::NOTICE_ERROR, 'not_configured');
    }

    $token_payload = $this->proxy_config->exchange_handoff($handoff);
    if ($token_payload === null) {
      $this->redirect_to_settings(self::NOTICE_ERROR, 'token_exchange_failed');
    }

    $this->persist_connection($token_payload);
    $this->redirect_to_settings(self::NOTICE_CONNECTED);
  }

  public function handle_disconnect(): void {
    $this->require_manage_options();
    $this->capture_connect_return_context_from_request();

    if (!$this->verify_request_nonce(self::NONCE_DISCONNECT, true)) {
      $this->redirect_to_settings(self::NOTICE_ERROR, 'nonce_failed');
    }

    $this->tokens->clear();
    Zippio_ServiceM8_Token_Refresher::unschedule_refresh();

    $this->redirect_to_settings(self::NOTICE_DISCONNECTED);
  }

  /**
   * @param array{
   *   access_token: string,
   *   refresh_token: string,
   *   expires_at: int,
   *   scope: string,
   * } $token_payload
   */
  private function persist_connection(array $token_payload): void {
    if (!$this->tokens->store_tokens($token_payload)) {
      $this->redirect_to_settings(self::NOTICE_ERROR, 'store_failed');
    }

    Zippio_ServiceM8_Token_Refresher::schedule_next_refresh();

    if (class_exists('Zippio_ServiceM8_Cache_Sync')) {
      Zippio_ServiceM8_Cache_Sync::sync_missing_metadata();
    }
  }

  private function get_connect_return_url(): string {
    $wizard_step = $this->get_stored_wizard_return_step();
    if ($wizard_step !== null) {
      return add_query_arg(
        [
          'page' => Zippio_Admin_Access::PAGE_SETUP_WIZARD,
          'step' => (string) $wizard_step,
          self::NOTICE_ARG => self::NOTICE_CONNECTED,
        ],
        admin_url('admin.php'),
      );
    }

    return add_query_arg(
      [
        'page' => Zippio_Admin_Access::PAGE_SETTINGS,
        'tab' => 'crm',
        self::NOTICE_ARG => self::NOTICE_CONNECTED,
      ],
      admin_url('admin.php'),
    );
  }

  private function capture_connect_return_context_from_request(): void {
    // phpcs:disable WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $return_to = isset($_GET[self::RETURN_TO_ARG])
      ? sanitize_key(wp_unslash((string) $_GET[self::RETURN_TO_ARG]))
      : '';
    $wizard_step = isset($_GET[self::RETURN_STEP_ARG])
      ? (int) wp_unslash((string) $_GET[self::RETURN_STEP_ARG])
      : 0;
    // phpcs:enable

    if ($return_to === self::RETURN_TO_WIZARD && Zippio_Setup_Wizard_Constants::is_valid_step($wizard_step)) {
      $this->store_wizard_return_context($wizard_step);

      return;
    }

    $this->clear_wizard_return_context();
  }

  private function store_wizard_return_context(int $step): void {
    $user_id = get_current_user_id();
    if ($user_id <= 0) {
      return;
    }

    $token = wp_generate_password(32, false, false);
    $payload = [
      'return_to' => self::RETURN_TO_WIZARD,
      'step' => $step,
      'token' => $token,
    ];
    $signature = hash_hmac(
      'sha256',
      wp_json_encode([$user_id, $step, $token]) ?: '',
      wp_salt('auth'),
    );

    set_transient(
      self::return_context_transient_key($user_id),
      [
        'payload' => $payload,
        'signature' => $signature,
      ],
      self::RETURN_CONTEXT_TTL,
    );
  }

  private function clear_wizard_return_context(): void {
    $user_id = get_current_user_id();
    if ($user_id <= 0) {
      return;
    }

    delete_transient(self::return_context_transient_key($user_id));
  }

  private function get_stored_wizard_return_step(): ?int {
    $user_id = get_current_user_id();
    if ($user_id <= 0) {
      return null;
    }

    $stored = get_transient(self::return_context_transient_key($user_id));
    if (!is_array($stored)) {
      return null;
    }

    $payload = $stored['payload'] ?? null;
    $signature = $stored['signature'] ?? '';
    if (!is_array($payload) || !is_string($signature) || $signature === '') {
      return null;
    }

    $step = (int) ($payload['step'] ?? 0);
    $token = (string) ($payload['token'] ?? '');
    if (
      ($payload['return_to'] ?? '') !== self::RETURN_TO_WIZARD
      || !Zippio_Setup_Wizard_Constants::is_valid_step($step)
      || $token === ''
    ) {
      return null;
    }

    $expected = hash_hmac(
      'sha256',
      wp_json_encode([$user_id, $step, $token]) ?: '',
      wp_salt('auth'),
    );

    if (!hash_equals($expected, $signature)) {
      return null;
    }

    return $step;
  }

  private static function return_context_transient_key(int $user_id): string {
    return self::RETURN_CONTEXT_TRANSIENT_PREFIX.$user_id;
  }

  private function require_manage_options(): void {
    if (!current_user_can('manage_options')) {
      wp_die('You do not have sufficient permissions to access this page.');
    }
  }

  private function verify_request_nonce(string $action, bool $die_on_failure): bool {
    $nonce = isset($_REQUEST['_wpnonce']) ? sanitize_text_field(wp_unslash((string) $_REQUEST['_wpnonce'])) : '';
    $valid = $nonce !== '' && wp_verify_nonce($nonce, $action);

    if (!$valid && $die_on_failure) {
      wp_die('Security check failed');
    }

    return $valid;
  }

  private function redirect_to_settings(string $notice, string $error_code = ''): void {
    $wizard_step = $this->get_stored_wizard_return_step();
    if ($wizard_step !== null && $notice === self::NOTICE_CONNECTED) {
      $this->clear_wizard_return_context();
    }

    if ($wizard_step !== null) {
      $args = [
        'page' => Zippio_Admin_Access::PAGE_SETUP_WIZARD,
        'step' => (string) $wizard_step,
        self::NOTICE_ARG => $notice,
      ];
    } else {
      $args = [
        'page' => Zippio_Admin_Access::PAGE_SETTINGS,
        'tab' => 'crm',
        self::NOTICE_ARG => $notice,
      ];
    }

    if ($error_code !== '') {
      $args[self::ERROR_CODE_ARG] = sanitize_key($error_code);
    }

    wp_safe_redirect(add_query_arg($args, admin_url('admin.php')));
    exit;
  }
}
