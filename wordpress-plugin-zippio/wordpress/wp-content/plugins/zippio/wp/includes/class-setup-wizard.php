<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Setup wizard state, activation redirect, and admin page shell (steps UI in WIZ-004).
 */
final class Zippio_Setup_Wizard {
  /** @var int Transient TTL for one-shot post-activation redirect. */
  private const PENDING_REDIRECT_TTL = DAY_IN_SECONDS;

  public static function register_hooks(): void {
    add_action('admin_init', [self::class, 'maybe_remap_email_step_order'], 4);
    add_action('admin_init', [self::class, 'maybe_redirect_pending_activation'], 5);
    add_filter('wp_redirect', [self::class, 'filter_redirect_after_settings_save'], 10, 1);
    add_action(
      'admin_post_'.Zippio_Setup_Wizard_Constants::ADMIN_POST_SKIP_STEP,
      [self::class, 'handle_skip_step'],
    );
    add_action(
      'admin_post_'.Zippio_Setup_Wizard_Constants::ADMIN_POST_BACK_STEP,
      [self::class, 'handle_back_step'],
    );
    add_action(
      'admin_post_'.Zippio_Setup_Wizard_Constants::ADMIN_POST_ADVANCE_STEP,
      [self::class, 'handle_advance_step'],
    );
    add_action(
      'admin_post_'.Zippio_Setup_Wizard_Constants::ADMIN_POST_DISMISS,
      [self::class, 'handle_dismiss'],
    );
    add_action(
      'admin_post_'.Zippio_Setup_Wizard_Constants::ADMIN_POST_CREATE_QUOTE_PAGE,
      [self::class, 'handle_create_quote_page'],
    );
    add_action(
      'wp_ajax_'.Zippio_Setup_Wizard_Constants::AJAX_ACTION_RENDER,
      [self::class, 'handle_ajax_render'],
    );
  }

  /**
   * @return list<array{platform: string, detected: string, required: string}>
   */
  public static function platform_failures(?string $wordpress = null, ?string $php = null): array {
    if ($wordpress === null) {
      $wordpress = (string) apply_filters(
        'zippio_setup_wizard_wordpress_version',
        get_bloginfo('version'),
      );
    }

    if ($php === null) {
      $php = (string) apply_filters(
        'zippio_setup_wizard_php_version',
        PHP_VERSION,
      );
    }

    $failures = [];

    if (!version_compare($wordpress, ZIPPIO_MIN_WORDPRESS_VERSION, '>=')) {
      $failures[] = [
        'platform' => 'wordpress',
        'detected' => $wordpress,
        'required' => ZIPPIO_MIN_WORDPRESS_VERSION,
      ];
    }

    if (!version_compare($php, ZIPPIO_MIN_PHP_VERSION, '>=')) {
      $failures[] = [
        'platform' => 'php',
        'detected' => $php,
        'required' => ZIPPIO_MIN_PHP_VERSION,
      ];
    }

    return $failures;
  }

  private static function platform_blocks_wizard(): bool {
    return self::platform_failures() !== [];
  }

  public static function is_platform_blocked(): bool {
    return self::platform_blocks_wizard();
  }

  private static function redirect_to_stored_wizard_step(): never {
    self::finish_wizard_navigation([]);
  }

  public static function is_wizard_ajax_submission(): bool {
    if (!isset($_POST[Zippio_Setup_Wizard_Constants::WIZARD_AJAX_FIELD])) {
      return false;
    }

    $value = wp_unslash((string) $_POST[Zippio_Setup_Wizard_Constants::WIZARD_AJAX_FIELD]);

    return $value === '1';
  }

  /**
   * @param array<string, string|null> $flash_query
   */
  public static function finish_wizard_navigation(
    array $flash_query = [],
    ?string $exit_url = null,
  ): never {
    if (self::is_wizard_ajax_submission()) {
      if ($exit_url !== null && $exit_url !== '') {
        wp_send_json_success([
          'exitUrl' => $exit_url,
        ]);
      }

      wp_send_json_success(self::build_ajax_payload($flash_query));
    }

    if ($exit_url !== null && $exit_url !== '') {
      wp_safe_redirect($exit_url);
      exit;
    }

    wp_safe_redirect(self::get_admin_url_with_args(self::get_current_step(), $flash_query));
    exit;
  }

  /**
   * @param array<string, string|null> $flash_query
   */
  public static function finish_wizard_navigation_from_redirect(
    string $redirect_url,
    ?string $exit_url = null,
  ): never {
    $flash_query = self::flash_query_from_url($redirect_url);

    if (self::is_wizard_ajax_submission()) {
      if ($exit_url !== null && $exit_url !== '') {
        wp_send_json_success([
          'exitUrl' => $exit_url,
        ]);
      }

      wp_send_json_success(self::build_ajax_payload($flash_query));
    }

    wp_safe_redirect($redirect_url);
    exit;
  }

  public static function handle_ajax_render(): void {
    self::require_wizard_admin();
    check_ajax_referer(Zippio_Setup_Wizard_Constants::AJAX_NONCE_ACTION, 'nonce');

    $requested_step = isset($_REQUEST['step'])
      ? (int) wp_unslash((string) $_REQUEST['step'])
      : self::get_current_step();

    if (!Zippio_Setup_Wizard_Constants::is_valid_step($requested_step)) {
      wp_send_json_error(['message' => 'invalid_step'], 400);
    }

    $should_visit = isset($_REQUEST['visit'])
      && wp_unslash((string) $_REQUEST['visit']) === '1';

    if ($should_visit) {
      if (self::platform_blocks_wizard()) {
        $requested_step = self::get_current_step();
      } elseif (!self::can_visit_step($requested_step)) {
        wp_send_json_error(['message' => 'forbidden_step'], 403);
      } else {
        $requested_step = self::resolve_step_for_display($requested_step);
        self::set_current_step($requested_step);
      }
    } elseif (self::get_current_step() !== $requested_step) {
      $requested_step = self::get_current_step();
    }

    $flash_query = self::flash_query_from_request();

    wp_send_json_success(self::build_ajax_payload($flash_query));
  }

  /**
   * @param array<string, string|null> $flash_query
   *
   * @return array{
   *   step: int,
   *   url: string,
   *   scriptInits: list<string>,
   *   html: array{notices: string, progress: string, body: string, footer: string},
   *   localize: array<string, mixed>
   * }
   */
  public static function build_ajax_payload(array $flash_query = []): array {
    $context = self::get_template_context($flash_query);
    $step = (int) $context['wizard_step'];

    return [
      'step' => $step,
      'url' => self::get_admin_url_with_args($step, $flash_query),
      'scriptInits' => self::get_step_script_inits($step),
      'html' => [
        'notices' => self::render_partial('step-notices', $context),
        'progress' => self::render_partial('progress', $context),
        'body' => self::render_partial('body', $context),
        'footer' => self::render_partial('footer', $context),
      ],
      'localize' => self::get_step_localize_payload($step),
    ];
  }

  /**
   * @param array<string, string|null> $flash_query
   *
   * @return array<string, mixed>
   */
  public static function get_template_context(array $flash_query = []): array {
    $wizard_context = self::get_render_context();
    $wizard_step = (int) $wizard_context['current_step'];
    $wizard_max_step = self::get_max_step_reached();
    $wizard_steps = $wizard_context['steps'];
    $wizard_skipped_steps = $wizard_context['skipped_steps'];
    $wizard_admin_post_url = (string) $wizard_context['admin_post_url'];
    $wizard_show_back = (bool) $wizard_context['show_back'];
    $wizard_show_skip = (bool) $wizard_context['show_skip'];
    $wizard_show_continue = (bool) $wizard_context['show_continue'];
    $wizard_step_has_save_form = (bool) ($wizard_context['step_has_save_form'] ?? false);
    $wizard_show_exit = (bool) ($wizard_context['show_exit'] ?? false);
    $wizard_continue_label = (string) $wizard_context['continue_label'];
    $wizard_step_meta = $wizard_steps[$wizard_step] ?? null;
    $wizard_step_title = is_array($wizard_step_meta)
      ? (string) $wizard_step_meta['label']
      : sprintf(
        /* translators: %d: wizard step number. */
        __('Step %d', 'zippio'),
        $wizard_step,
      );
    $wizard_step_slug = is_array($wizard_step_meta)
      ? (string) ($wizard_step_meta['slug'] ?? '')
      : '';

    $wizard_form = null;
    $wizard_form_id = self::get_form_id();
    if ($wizard_form_id !== null) {
      $wizard_form_row = zippio_form_repository()->find_by_id($wizard_form_id);
      if ($wizard_form_row !== null) {
        $wizard_form = (object) $wizard_form_row;
      }
    }

    $wizard_quote_page_links = self::get_quote_page_admin_links();
    $wizard_show_create_quote_page = $wizard_form !== null && $wizard_quote_page_links === null;
    $wizard_finish_button_class = $wizard_show_create_quote_page
      && $wizard_step === Zippio_Setup_Wizard_Constants::STEP_MAX
      ? 'button'
      : 'button button-primary';

    $validation_error = null;
    if ($flash_query === []) {
      $validation_error = get_transient('zippio_form_validation_error_'.get_current_user_id());
      if ($validation_error) {
        delete_transient('zippio_form_validation_error_'.get_current_user_id());
      }
    }

    $wizard_platform_failures = self::platform_failures();
    $wizard_platform_blocked = $wizard_platform_failures !== [];
    $wizard_show_exit_button = $wizard_show_exit || $wizard_platform_blocked;
    $wizard_settings_api_errors = zippio_admin_settings_has_errors();
    $flash_error = self::flash_value($flash_query, 'error');
    $flash_saved = self::flash_value($flash_query, 'saved');
    $flash_settings_updated = self::flash_value($flash_query, 'settings-updated');
    $flash_created = self::flash_value($flash_query, 'created');
    $wizard_settings_saved_success = $flash_settings_updated === 'true' && !$wizard_settings_api_errors;
    $wizard_show_step_notice = $validation_error
      || $wizard_settings_api_errors
      || ($flash_error !== null && in_array($flash_error, ['1', 'validation'], true))
      || $wizard_settings_saved_success
      || $flash_saved === '1'
      || (
        $wizard_step_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_COMPLETION
        && $flash_created === '1'
        && $wizard_quote_page_links !== null
      );

    return compact(
      'wizard_context',
      'wizard_step',
      'wizard_max_step',
      'wizard_steps',
      'wizard_skipped_steps',
      'wizard_admin_post_url',
      'wizard_show_back',
      'wizard_show_skip',
      'wizard_show_continue',
      'wizard_step_has_save_form',
      'wizard_show_exit',
      'wizard_continue_label',
      'wizard_step_meta',
      'wizard_step_title',
      'wizard_step_slug',
      'wizard_form',
      'wizard_form_id',
      'wizard_quote_page_links',
      'wizard_show_create_quote_page',
      'wizard_finish_button_class',
      'validation_error',
      'wizard_platform_failures',
      'wizard_platform_blocked',
      'wizard_show_exit_button',
      'wizard_settings_api_errors',
      'flash_error',
      'flash_saved',
      'flash_settings_updated',
      'flash_created',
      'wizard_settings_saved_success',
      'wizard_show_step_notice',
    );
  }

  /**
   * @return array<string, mixed>
   */
  public static function get_step_localize_payload(int $step): array {
    $wizard_slug = Zippio_Setup_Wizard_Constants::slug_for_step($step);
    $payload = [
      'zippioSetupWizard' => [
        'currentStep' => $step,
        'stepCount' => Zippio_Setup_Wizard_Constants::STEP_COUNT,
        'scriptInits' => self::get_step_script_inits($step),
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce(Zippio_Setup_Wizard_Constants::AJAX_NONCE_ACTION),
      ],
    ];

    if ($wizard_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_SERVICEM8_CONNECT) {
      $payload['zippioAdmin'] = [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonces' => [
          'loadJobStaffs' => wp_create_nonce('zippio_servicem8_load_job_staffs'),
          'loadJobCategories' => wp_create_nonce('zippio_servicem8_load_job_categories'),
        ],
      ];
    }

    $wizard_form_editor_slugs = [
      Zippio_Setup_Wizard_Constants::STEP_SLUG_FIRST_FORM,
      Zippio_Setup_Wizard_Constants::STEP_SLUG_CUSTOMER_EMAIL,
      Zippio_Setup_Wizard_Constants::STEP_SLUG_FORM_EMAIL,
      Zippio_Setup_Wizard_Constants::STEP_SLUG_SERVICEM8_MAPPING,
    ];

    if ($wizard_slug !== null && in_array($wizard_slug, $wizard_form_editor_slugs, true)) {
      $form = null;
      $wizard_form_id = self::get_form_id();
      if ($wizard_form_id !== null) {
        $form_row = zippio_form_repository()->find_by_id($wizard_form_id);
        if ($form_row !== null) {
          $form = (object) $form_row;
        }
      }

      $payload['zippioFormData'] = zippio_get_form_editor_data($form);
      $payload['availableFieldTypes'] = Zippio_Field_Types_Schema::get_field_type_labels();
    }

    if ($wizard_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_FORM_APPEARANCE) {
      $form = null;
      $wizard_form_id = self::get_form_id();
      if ($wizard_form_id !== null) {
        $form_row = zippio_form_repository()->find_by_id($wizard_form_id);
        if ($form_row !== null) {
          $form = (object) $form_row;
        }
      }

      $payload['zippioAppearance'] = zippio_get_form_appearance_editor_payload($form);
    }

    return $payload;
  }

  /**
   * @param array<string, mixed> $context
   */
  private static function render_partial(string $name, array $context): string {
    ob_start();
    extract($context, EXTR_SKIP);
    include ZIPPIO_PLUGIN_DIR.'admin/partials/setup-wizard/'.$name.'.php';

    return (string) ob_get_clean();
  }

  private static function resolve_step_for_display(int $step): int {
    if (
      self::step_requires_saved_form($step)
      && self::get_form_id() === null
    ) {
      return Zippio_Setup_Wizard_Constants::STEP_MIN + 1;
    }

    return $step;
  }

  /**
   * @param array<string, string|null> $flash_query
   */
  private static function flash_value(array $flash_query, string $key): ?string {
    if ($flash_query !== []) {
      if (!array_key_exists($key, $flash_query)) {
        return null;
      }

      $value = $flash_query[$key];

      return $value === null || $value === '' ? null : $value;
    }

    if (!isset($_GET[$key])) {
      return null;
    }

    $value = wp_unslash((string) $_GET[$key]);

    return $value === '' ? null : $value;
  }

  /**
   * @return array<string, string|null>
   */
  private static function flash_query_from_request(): array {
    return self::flash_query_from_array($_REQUEST);
  }

  /**
   * @return array<string, string|null>
   */
  private static function flash_query_from_url(string $url): array {
    $parts = wp_parse_url($url);
    if (!is_array($parts) || !isset($parts['query'])) {
      return [];
    }

    parse_str((string) $parts['query'], $query);

    return self::flash_query_from_array($query);
  }

  /**
   * @param array<array-key, mixed> $source
   *
   * @return array<string, string|null>
   */
  private static function flash_query_from_array(array $source): array {
    $flash = [];
    foreach (['error', 'saved', 'settings-updated', 'created'] as $key) {
      if (!isset($source[$key])) {
        continue;
      }

      $value = sanitize_text_field(wp_unslash((string) $source[$key]));
      if ($value !== '') {
        $flash[$key] = $value;
      }
    }

    return $flash;
  }

  public static function install_checkout_url_for_notice(): string {
    $candidate = trim((string) apply_filters(
      'zippio_setup_wizard_install_checkout_url',
      defined('ZIPPIO_INSTALL_CHECKOUT_URL') ? ZIPPIO_INSTALL_CHECKOUT_URL : '',
    ));

    if ($candidate === '' || !preg_match('#^https?://#i', $candidate)) {
      return '';
    }

    $url = esc_url($candidate);

    return $url !== '' ? $url : '';
  }

  /**
   * Run on plugin activation: queue redirect and ensure default wizard state.
   */
  public static function handle_plugin_activation(): void {
    self::ensure_default_state();

    if (!self::should_show_wizard()) {
      return;
    }

    set_transient(
      Zippio_Setup_Wizard_Constants::TRANSIENT_PENDING_REDIRECT,
      '1',
      self::PENDING_REDIRECT_TTL,
    );
  }

  public static function should_show_wizard(): bool {
    $status = self::get_status();

    return $status !== Zippio_Setup_Wizard_Constants::STATUS_COMPLETED
      && $status !== Zippio_Setup_Wizard_Constants::STATUS_DISMISSED;
  }

  public static function complete_wizard(): void {
    self::save_state([
      'status' => Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      'current_step' => Zippio_Setup_Wizard_Constants::STEP_MAX,
      'max_step_reached' => Zippio_Setup_Wizard_Constants::STEP_MAX,
    ]);
  }

  public static function dismiss_wizard(): void {
    self::save_state([
      'status' => Zippio_Setup_Wizard_Constants::STATUS_DISMISSED,
    ]);
  }

  public static function resume_wizard(): void {
    if (self::get_status() === Zippio_Setup_Wizard_Constants::STATUS_COMPLETED) {
      return;
    }

    self::save_state([
      'status' => Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
    ]);
  }

  public static function should_show_resume_notice(): bool {
    if (!self::is_site_wizard_context()) {
      return false;
    }

    if (!Zippio_Admin_Access::user_can_manage()) {
      return false;
    }

    if (!Zippio_License::can_access_core_features()) {
      return false;
    }

    $status = self::get_status();

    return $status !== Zippio_Setup_Wizard_Constants::STATUS_COMPLETED;
  }

  public static function get_current_step(): int {
    $step = (int) (self::get_state()['current_step'] ?? Zippio_Setup_Wizard_Constants::STEP_MIN);

    if (!Zippio_Setup_Wizard_Constants::is_valid_step($step)) {
      return Zippio_Setup_Wizard_Constants::STEP_MIN;
    }

    return $step;
  }

  /**
   * Resolve step for display before render sync (e.g. script localization).
   */
  public static function resolve_display_step(): int {
    if (self::is_wizard_admin_request() && isset($_GET['step']) && $_GET['step'] !== '') {
      $requested = (int) wp_unslash((string) $_GET['step']);

      if (Zippio_Setup_Wizard_Constants::is_valid_step($requested)) {
        return $requested;
      }
    }

    return self::get_current_step();
  }

  /**
   * Keep `?step=` in the URL aligned with stored wizard state; canonicalize missing/invalid args.
   */
  public static function sync_wizard_step_from_request(): void {
    if (!self::is_wizard_admin_request()) {
      return;
    }

    if (self::get_status() === Zippio_Setup_Wizard_Constants::STATUS_DISMISSED) {
      self::resume_wizard();
    }

    $stored = self::get_current_step();

    if (self::platform_blocks_wizard()) {
      if (!isset($_GET['step']) || $_GET['step'] === '') {
        wp_safe_redirect(self::get_admin_url($stored));
        exit;
      }

      $requested = (int) wp_unslash((string) $_GET['step']);
      if ($requested !== $stored) {
        wp_safe_redirect(self::get_admin_url($stored));
        exit;
      }

      return;
    }

    if (!isset($_GET['step']) || $_GET['step'] === '') {
      wp_safe_redirect(self::get_admin_url($stored));
      exit;
    }

    $requested = (int) wp_unslash((string) $_GET['step']);
    if (!Zippio_Setup_Wizard_Constants::is_valid_step($requested)) {
      wp_safe_redirect(self::get_admin_url($stored));
      exit;
    }

    if (!self::can_visit_step($requested)) {
      wp_safe_redirect(self::get_admin_url($stored));
      exit;
    }

    if ($requested !== $stored) {
      self::set_current_step($requested);
    }
  }

  /**
   * Whether the user may open a wizard step from the progress UI (reached, current, or skipped).
   */
  public static function can_visit_step(int $step): bool {
    if (!Zippio_Setup_Wizard_Constants::is_valid_step($step)) {
      return false;
    }

    if ($step <= self::get_max_step_reached()) {
      return true;
    }

    return in_array($step, self::get_state()['skipped_steps'], true);
  }

  /**
   * Highest wizard step the user has progressed to (Continue, save & continue, skip, etc.).
   */
  public static function get_max_step_reached(): int {
    $max = (int) (self::get_state()['max_step_reached'] ?? Zippio_Setup_Wizard_Constants::STEP_MIN);

    if (!Zippio_Setup_Wizard_Constants::is_valid_step($max)) {
      return self::get_current_step();
    }

    return $max;
  }

  /**
   * Whether Continue should submit the step form (vs. advance without saving).
   */
  public static function step_has_save_form(int $step): bool {
    $slug = Zippio_Setup_Wizard_Constants::slug_for_step($step);
    if ($slug === null) {
      return false;
    }

    return match ($slug) {
      Zippio_Setup_Wizard_Constants::STEP_SLUG_WELCOME,
      Zippio_Setup_Wizard_Constants::STEP_SLUG_SERVICEM8_CONNECT,
      Zippio_Setup_Wizard_Constants::STEP_SLUG_COMPLETION => false,
      default => true,
    };
  }

  /**
   * @return array{
   *   current_step: int,
   *   steps: array<int, array{slug: string, label: string}>,
   *   skipped_steps: list<int>,
   *   admin_post_url: string,
   *   show_back: bool,
   *   show_skip: bool,
   *   show_continue: bool,
   *   continue_label: string,
   *   show_exit: bool
   * }
   */
  public static function get_render_context(): array {
    $current_step = self::get_current_step();
    $steps = Zippio_Setup_Wizard_Constants::get_steps();
    $skipped_steps = self::get_state()['skipped_steps'];
    $is_final_step = $current_step === Zippio_Setup_Wizard_Constants::STEP_MAX;

    return [
      'current_step' => $current_step,
      'steps' => $steps,
      'skipped_steps' => $skipped_steps,
      'admin_post_url' => admin_url('admin-post.php'),
      'show_back' => $current_step > Zippio_Setup_Wizard_Constants::STEP_MIN,
      'show_skip' => !$is_final_step,
      'show_continue' => true,
      'step_has_save_form' => self::step_has_save_form($current_step),
      'continue_label' => $is_final_step
        ? __('Finish setup', 'zippio')
        : __('Continue', 'zippio'),
      'show_exit' => !$is_final_step,
    ];
  }

  public static function is_post_wizard_context(): bool {
    if (!isset($_POST[Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD])) {
      return false;
    }

    $value = wp_unslash((string) $_POST[Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD]);

    return $value === Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_VALUE;
  }

  /**
   * Resolve the wizard step to open after a successful save (defaults to next step).
   */
  public static function get_post_wizard_target_step(?int $fallback_step = null): int {
    if (isset($_POST[Zippio_Setup_Wizard_Constants::WIZARD_TARGET_STEP_FIELD])) {
      $requested = (int) wp_unslash((string) $_POST[Zippio_Setup_Wizard_Constants::WIZARD_TARGET_STEP_FIELD]);
      if (Zippio_Setup_Wizard_Constants::is_valid_step($requested)) {
        return $requested;
      }
    }

    if ($fallback_step !== null && Zippio_Setup_Wizard_Constants::is_valid_step($fallback_step)) {
      return $fallback_step;
    }

    $next = self::get_current_step() + 1;

    return Zippio_Setup_Wizard_Constants::is_valid_step($next)
      ? $next
      : Zippio_Setup_Wizard_Constants::STEP_MIN;
  }

  /**
   * @param array<string, string> $query_args
   */
  public static function get_admin_url_with_args(int $step, array $query_args = []): string {
    $url = self::get_admin_url($step);

    foreach ($query_args as $key => $value) {
      $url = add_query_arg($key, $value, $url);
    }

    return $url;
  }

  public static function record_form_save_and_advance(int $form_id, int $target_step): void {
    if ($form_id <= 0 || !Zippio_Setup_Wizard_Constants::is_valid_step($target_step)) {
      return;
    }

    if (self::platform_blocks_wizard()) {
      return;
    }

    self::set_form_id($form_id);
    self::set_current_step($target_step, true);
  }

  public static function record_settings_save_and_advance(int $target_step): void {
    if (!Zippio_Setup_Wizard_Constants::is_valid_step($target_step)) {
      return;
    }

    if (self::platform_blocks_wizard()) {
      return;
    }

    self::set_current_step($target_step, true);
  }

  /**
   * Redirect to step 2 when a form-dependent step is opened without a saved form.
   */
  public static function maybe_redirect_missing_wizard_form(): void {
    if (!self::is_wizard_admin_request()) {
      return;
    }

    if (self::platform_blocks_wizard()) {
      return;
    }

    $step = self::get_current_step();
    $slug = Zippio_Setup_Wizard_Constants::slug_for_step($step);
    $requires_form = in_array(
      $slug,
      [
        Zippio_Setup_Wizard_Constants::STEP_SLUG_CUSTOMER_EMAIL,
        Zippio_Setup_Wizard_Constants::STEP_SLUG_FORM_EMAIL,
        Zippio_Setup_Wizard_Constants::STEP_SLUG_SERVICEM8_MAPPING,
        Zippio_Setup_Wizard_Constants::STEP_SLUG_FORM_APPEARANCE,
      ],
      true,
    );

    if (!$requires_form || self::get_form_id() !== null) {
      return;
    }

    wp_safe_redirect(self::get_admin_url(Zippio_Setup_Wizard_Constants::STEP_MIN + 1));
    exit;
  }

  /**
   * @param string $location
   */
  public static function filter_redirect_after_settings_save($location): string {
    if (!is_string($location) || $location === '') {
      return (string) $location;
    }

    if (!self::is_post_wizard_context()) {
      return $location;
    }

    if (strpos($location, 'settings-updated=true') === false) {
      if (self::is_wizard_ajax_submission()) {
        self::finish_wizard_navigation_from_redirect($location);
      }

      return $location;
    }

    if (self::platform_blocks_wizard()) {
      $location = self::get_admin_url(self::get_current_step());
    } else {
      $target_step = self::get_post_wizard_target_step();
      self::record_settings_save_and_advance($target_step);
      $location = self::get_admin_url_with_args($target_step, ['settings-updated' => 'true']);
    }

    if (self::is_wizard_ajax_submission()) {
      self::finish_wizard_navigation_from_redirect($location);
    }

    return $location;
  }

  public static function get_next_step(int $step): int {
    $next = $step + 1;

    return Zippio_Setup_Wizard_Constants::is_valid_step($next)
      ? $next
      : Zippio_Setup_Wizard_Constants::STEP_MAX;
  }

  public static function step_requires_saved_form(int $step): bool {
    $slug = Zippio_Setup_Wizard_Constants::slug_for_step($step);

    return in_array(
      $slug,
      [
        Zippio_Setup_Wizard_Constants::STEP_SLUG_CUSTOMER_EMAIL,
        Zippio_Setup_Wizard_Constants::STEP_SLUG_FORM_EMAIL,
        Zippio_Setup_Wizard_Constants::STEP_SLUG_SERVICEM8_MAPPING,
        Zippio_Setup_Wizard_Constants::STEP_SLUG_FORM_APPEARANCE,
      ],
      true,
    );
  }

  /**
   * Admin script init mapping for wizard steps (mirrors docs/develop/features/setup-wizard.md).
   *
   * @return list<string>
   */
  public static function get_step_script_inits(int $step): array {
    $slug = Zippio_Setup_Wizard_Constants::slug_for_step($step);

    return match ($slug) {
      Zippio_Setup_Wizard_Constants::STEP_SLUG_FIRST_FORM => [
        'initFormBuilder',
        'initFormEditorToggles',
        'initVariableTags',
      ],
      Zippio_Setup_Wizard_Constants::STEP_SLUG_PLACES,
      Zippio_Setup_Wizard_Constants::STEP_SLUG_RECAPTCHA => [
        'initSettingsPage',
      ],
      Zippio_Setup_Wizard_Constants::STEP_SLUG_CUSTOMER_EMAIL,
      Zippio_Setup_Wizard_Constants::STEP_SLUG_FORM_EMAIL => [
        'initFormEditorToggles',
        'initVariableTags',
      ],
      Zippio_Setup_Wizard_Constants::STEP_SLUG_EMAIL_DELIVERY => [
        'initSmtpSettings',
        'initSettingsPage',
      ],
      Zippio_Setup_Wizard_Constants::STEP_SLUG_SERVICEM8_CONNECT => [
        'initSettingsPage',
      ],
      Zippio_Setup_Wizard_Constants::STEP_SLUG_SERVICEM8_MAPPING => [
        'initFormEditorToggles',
        'initVariableTags',
      ],
      Zippio_Setup_Wizard_Constants::STEP_SLUG_FORM_APPEARANCE => [
        'initAppearanceTab',
      ],
      Zippio_Setup_Wizard_Constants::STEP_SLUG_COMPLETION => [
        'initCopyShortcode',
      ],
      default => [],
    };
  }

  public static function handle_skip_step(): void {
    self::require_wizard_admin();
    check_admin_referer(Zippio_Setup_Wizard_Constants::ADMIN_POST_SKIP_STEP);

    if (self::platform_blocks_wizard()) {
      self::redirect_to_stored_wizard_step();
    }

    $step = self::get_current_step();
    self::mark_step_skipped($step);
    self::advance_from_step($step);

    self::finish_wizard_navigation([]);
  }

  public static function handle_back_step(): void {
    self::require_wizard_admin();
    check_admin_referer(Zippio_Setup_Wizard_Constants::ADMIN_POST_BACK_STEP);

    if (self::platform_blocks_wizard()) {
      self::redirect_to_stored_wizard_step();
    }

    $step = self::get_current_step();
    if ($step > Zippio_Setup_Wizard_Constants::STEP_MIN) {
      self::set_current_step($step - 1);
    }

    self::finish_wizard_navigation([]);
  }

  public static function handle_dismiss(): void {
    self::require_wizard_admin();
    check_admin_referer(Zippio_Setup_Wizard_Constants::ADMIN_POST_DISMISS);

    self::dismiss_wizard();

    self::finish_wizard_navigation(
      [],
      admin_url('admin.php?page='.Zippio_Admin_Access::PAGE_FORMS),
    );
  }

  public static function handle_advance_step(): void {
    self::require_wizard_admin();
    check_admin_referer(Zippio_Setup_Wizard_Constants::ADMIN_POST_ADVANCE_STEP);

    if (self::platform_blocks_wizard()) {
      self::redirect_to_stored_wizard_step();
    }

    $step = self::get_current_step();
    if ($step >= Zippio_Setup_Wizard_Constants::STEP_MAX) {
      self::complete_wizard();

      self::finish_wizard_navigation(
        [],
        admin_url('admin.php?page='.Zippio_Admin_Access::PAGE_FORMS),
      );
    }

    self::set_current_step($step + 1, true);

    self::finish_wizard_navigation([]);
  }

  public static function set_current_step(int $step, bool $track_progress = false): void {
    if (!Zippio_Setup_Wizard_Constants::is_valid_step($step)) {
      return;
    }

    $patch = [
      'current_step' => $step,
    ];

    if ($track_progress) {
      $patch['max_step_reached'] = max(self::get_max_step_reached(), $step);
    }

    if (self::get_status() === Zippio_Setup_Wizard_Constants::STATUS_PENDING) {
      $patch['status'] = Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS;
    }

    self::save_state($patch);
  }

  public static function get_form_id(): ?int {
    $form_id = self::get_state()['form_id'] ?? null;

    if ($form_id === null || $form_id === '') {
      return null;
    }

    $form_id = (int) $form_id;

    return $form_id > 0 ? $form_id : null;
  }

  public static function set_form_id(?int $form_id): void {
    self::save_state([
      'form_id' => ($form_id !== null && $form_id > 0) ? $form_id : null,
    ]);
  }

  public static function get_quote_page_id(): ?int {
    $page_id = self::get_state()['quote_page_id'] ?? null;

    if ($page_id === null || $page_id === '') {
      return null;
    }

    $page_id = (int) $page_id;

    return $page_id > 0 ? $page_id : null;
  }

  public static function set_quote_page_id(?int $page_id): void {
    self::save_state([
      'quote_page_id' => ($page_id !== null && $page_id > 0) ? $page_id : null,
    ]);
  }

  public static function get_default_quote_page_title(): string {
    return (string) apply_filters(
      'zippio_setup_wizard_quote_page_title',
      __('Get a Quote', 'zippio'),
    );
  }

  public static function get_create_quote_page_button_label(): string {
    return (string) apply_filters(
      'zippio_setup_wizard_create_quote_page_button_label',
      __("Create 'Get a Quote' page", 'zippio'),
    );
  }

  /**
   * @return array{edit: string, view: string}|null
   */
  public static function get_quote_page_admin_links(): ?array {
    $page_id = self::get_quote_page_id();
    if ($page_id === null) {
      return null;
    }

    $post = get_post($page_id);
    if (!($post instanceof WP_Post)) {
      return null;
    }

    $status = get_post_status($post);
    if ($status === false || $status === 'trash') {
      return null;
    }

    $edit_link = get_edit_post_link($page_id, 'raw');
    $view_link = get_permalink($page_id);
    if (!is_string($edit_link) || $edit_link === '' || !is_string($view_link) || $view_link === '') {
      return null;
    }

    return [
      'edit' => $edit_link,
      'view' => $view_link,
    ];
  }

  public static function handle_create_quote_page(): void {
    self::require_wizard_admin();

    if (!current_user_can('publish_pages')) {
      wp_die(esc_html__('You do not have permission to publish pages.', 'zippio'));
    }

    check_admin_referer(Zippio_Setup_Wizard_Constants::ADMIN_POST_CREATE_QUOTE_PAGE);

    if (!self::should_show_wizard()) {
      wp_die(esc_html__('Setup wizard is not active.', 'zippio'));
    }

    if (self::platform_blocks_wizard()) {
      self::redirect_to_stored_wizard_step();
    }

    $form_id = self::get_form_id();
    if ($form_id === null) {
      wp_die(esc_html__('Save your form before creating a quote page.', 'zippio'));
    }

    $step = Zippio_Setup_Wizard_Constants::STEP_MAX;
    $existing_page_id = self::get_quote_page_id();
    if ($existing_page_id !== null) {
      $existing_post = get_post($existing_page_id);
      if ($existing_post instanceof WP_Post) {
        $status = get_post_status($existing_post);
        if ($status !== false && $status !== 'trash') {
          self::finish_wizard_navigation(['created' => '1']);
        }
      }
    }

    $title = sanitize_text_field(self::get_default_quote_page_title());
    if ($title === '') {
      $title = 'Get a Quote';
    }

    $page_id = wp_insert_post([
      'post_type' => 'page',
      'post_status' => 'publish',
      'post_title' => $title,
      'post_content' => zippio_form_shortcode_text($form_id),
    ], true);

    if (is_wp_error($page_id) || !is_int($page_id) || $page_id <= 0) {
      wp_die(esc_html__('Could not create the page. Please try again.', 'zippio'));
    }

    self::set_quote_page_id($page_id);

    self::finish_wizard_navigation(['created' => '1']);
  }

  /**
   * Admin URL for the setup wizard screen.
   */
  public static function get_admin_url(?int $step = null): string {
    $url = admin_url(
      'admin.php?page='.Zippio_Admin_Access::PAGE_SETUP_WIZARD,
    );

    if ($step !== null && Zippio_Setup_Wizard_Constants::is_valid_step($step)) {
      $url = add_query_arg('step', (string) $step, $url);
    }

    return $url;
  }

  public static function maybe_redirect_pending_activation(): void {
    if (!is_admin() || self::is_doing_ajax()) {
      return;
    }

    if (!self::is_site_wizard_context()) {
      return;
    }

    if (!Zippio_Admin_Access::user_can_manage()) {
      return;
    }

    if (!Zippio_License::can_access_core_features()) {
      return;
    }

    $pending = get_transient(Zippio_Setup_Wizard_Constants::TRANSIENT_PENDING_REDIRECT);
    if ($pending === false || $pending === '') {
      return;
    }

    if (!self::should_show_wizard()) {
      delete_transient(Zippio_Setup_Wizard_Constants::TRANSIENT_PENDING_REDIRECT);

      return;
    }

    $current_page = isset($_GET['page'])
      ? sanitize_text_field(wp_unslash((string) $_GET['page']))
      : '';

    delete_transient(Zippio_Setup_Wizard_Constants::TRANSIENT_PENDING_REDIRECT);

    if ($current_page === Zippio_Admin_Access::PAGE_SETUP_WIZARD) {
      return;
    }

    wp_safe_redirect(self::get_admin_url(self::get_current_step()));
    exit;
  }

  /**
   * @return array{
   *   status: string,
   *   current_step: int,
   *   skipped_steps: list<int>,
   *   form_id: int|null,
   *   quote_page_id: int|null
   * }
   */
  public static function get_state(): array {
    $stored = get_option(Zippio_Setup_Wizard_Constants::OPTION_KEY, []);

    if (!is_array($stored)) {
      $stored = [];
    }

    return self::normalize_state($stored);
  }

  /**
   * @param array<string, mixed> $patch
   */
  private static function save_state(array $patch): void {
    $state = self::get_state();

    foreach ($patch as $key => $value) {
      $state[$key] = $value;
    }

    $state = self::normalize_state($state);

    update_option(Zippio_Setup_Wizard_Constants::OPTION_KEY, $state, false);
  }

  public static function get_status(): string {
    return self::get_state()['status'];
  }

  /**
   * One-time remap after email steps 5–7 were reordered (old 5→7, 6→5, 7→6).
   */
  public static function maybe_remap_email_step_order(): void {
    if (get_option(Zippio_Setup_Wizard_Constants::OPTION_EMAIL_STEP_ORDER, '') !== '') {
      return;
    }

    $raw = get_option(Zippio_Setup_Wizard_Constants::OPTION_KEY, []);
    if (!is_array($raw)) {
      $raw = [];
    }

    $status = (string) ($raw['status'] ?? Zippio_Setup_Wizard_Constants::STATUS_PENDING);
    $should_remap_indices = in_array(
      $status,
      [
        Zippio_Setup_Wizard_Constants::STATUS_PENDING,
        Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
        Zippio_Setup_Wizard_Constants::STATUS_DISMISSED,
      ],
      true,
    );

    if ($should_remap_indices) {
      $patch = [];

      if (array_key_exists('current_step', $raw)) {
        $patch['current_step'] = self::remap_legacy_email_step_index((int) $raw['current_step']);
      }

      if (array_key_exists('max_step_reached', $raw)) {
        $patch['max_step_reached'] = self::remap_legacy_email_step_index((int) $raw['max_step_reached']);
      }

      if (isset($raw['skipped_steps']) && is_array($raw['skipped_steps'])) {
        $patch['skipped_steps'] = array_values(array_map(
          static fn (mixed $step): int => self::remap_legacy_email_step_index((int) $step),
          $raw['skipped_steps'],
        ));
      }

      if ($patch !== []) {
        self::save_state($patch);
      }
    }

    update_option(Zippio_Setup_Wizard_Constants::OPTION_EMAIL_STEP_ORDER, '1', false);
  }

  private static function remap_legacy_email_step_index(int $step): int {
    return match ($step) {
      5 => 7,
      6 => 5,
      7 => 6,
      default => $step,
    };
  }

  private static function ensure_default_state(): void {
    $existing = get_option(Zippio_Setup_Wizard_Constants::OPTION_KEY, null);

    if ($existing !== null) {
      return;
    }

    update_option(
      Zippio_Setup_Wizard_Constants::OPTION_KEY,
      self::default_state(),
      false,
    );
  }

  /**
   * @return array{
   *   status: string,
   *   current_step: int,
   *   skipped_steps: list<int>,
   *   form_id: int|null,
   *   quote_page_id: int|null
   * }
   */
  private static function default_state(): array {
    return [
      'status' => Zippio_Setup_Wizard_Constants::STATUS_PENDING,
      'current_step' => Zippio_Setup_Wizard_Constants::STEP_MIN,
      'max_step_reached' => Zippio_Setup_Wizard_Constants::STEP_MIN,
      'skipped_steps' => [],
      'form_id' => null,
      'quote_page_id' => null,
    ];
  }

  /**
   * @param array<string, mixed> $state
   * @return array{
   *   status: string,
   *   current_step: int,
   *   skipped_steps: list<int>,
   *   form_id: int|null,
   *   quote_page_id: int|null
   * }
   */
  private static function normalize_state(array $state): array {
    $defaults = self::default_state();

    $status = (string) ($state['status'] ?? $defaults['status']);
    if (!in_array($status, Zippio_Setup_Wizard_Constants::status_values(), true)) {
      $status = $defaults['status'];
    }

    $current_step = (int) ($state['current_step'] ?? $defaults['current_step']);
    if (!Zippio_Setup_Wizard_Constants::is_valid_step($current_step)) {
      $current_step = $defaults['current_step'];
    }

    if (array_key_exists('max_step_reached', $state)) {
      $max_step_reached = (int) $state['max_step_reached'];
      if (!Zippio_Setup_Wizard_Constants::is_valid_step($max_step_reached)) {
        $max_step_reached = $current_step;
      }
    } else {
      $max_step_reached = $current_step;
    }

    $max_step_reached = max($max_step_reached, $current_step);

    $skipped_steps = $state['skipped_steps'] ?? $defaults['skipped_steps'];
    if (!is_array($skipped_steps)) {
      $skipped_steps = [];
    }

    $skipped_steps = array_values(array_unique(array_filter(
      array_map(static fn (mixed $step): int => (int) $step, $skipped_steps),
      static fn (int $step): bool => Zippio_Setup_Wizard_Constants::is_valid_step($step),
    )));

    $form_id = $state['form_id'] ?? null;
    if ($form_id === null || $form_id === '') {
      $form_id = null;
    } else {
      $form_id = (int) $form_id;
      if ($form_id <= 0) {
        $form_id = null;
      }
    }

    $quote_page_id = $state['quote_page_id'] ?? null;
    if ($quote_page_id === null || $quote_page_id === '') {
      $quote_page_id = null;
    } else {
      $quote_page_id = (int) $quote_page_id;
      if ($quote_page_id <= 0) {
        $quote_page_id = null;
      }
    }

    return [
      'status' => $status,
      'current_step' => $current_step,
      'max_step_reached' => $max_step_reached,
      'skipped_steps' => $skipped_steps,
      'form_id' => $form_id,
      'quote_page_id' => $quote_page_id,
    ];
  }

  private static function mark_step_skipped(int $step): void {
    if (!Zippio_Setup_Wizard_Constants::is_valid_step($step)) {
      return;
    }

    $state = self::get_state();
    $skipped = $state['skipped_steps'];

    if (!in_array($step, $skipped, true)) {
      $skipped[] = $step;
    }

    sort($skipped);

    self::save_state([
      'skipped_steps' => $skipped,
    ]);
  }

  private static function advance_from_step(int $step): void {
    if ($step >= Zippio_Setup_Wizard_Constants::STEP_MAX) {
      self::complete_wizard();

      return;
    }

    self::set_current_step($step + 1, true);
  }

  private static function require_wizard_admin(): void {
    if (!self::is_site_wizard_context()) {
      wp_die(esc_html__('Setup wizard is not available in this admin context.', 'zippio'));
    }

    if (!Zippio_Admin_Access::user_can_manage()) {
      wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'zippio'));
    }

    if (!Zippio_License::can_access_core_features()) {
      wp_die(esc_html__('You must activate your license before running setup.', 'zippio'));
    }
  }

  private static function is_site_wizard_context(): bool {
    if (function_exists('is_network_admin') && is_network_admin()) {
      return false;
    }

    return true;
  }

  private static function is_wizard_admin_request(): bool {
    if (!is_admin() || self::is_doing_ajax()) {
      return false;
    }

    if (!self::is_site_wizard_context()) {
      return false;
    }

    $page = isset($_GET['page'])
      ? sanitize_text_field(wp_unslash((string) $_GET['page']))
      : '';

    return $page === Zippio_Admin_Access::PAGE_SETUP_WIZARD;
  }

  private static function is_doing_ajax(): bool {
    if (function_exists('wp_doing_ajax')) {
      return wp_doing_ajax();
    }

    return defined('DOING_AJAX') && DOING_AJAX;
  }
}
