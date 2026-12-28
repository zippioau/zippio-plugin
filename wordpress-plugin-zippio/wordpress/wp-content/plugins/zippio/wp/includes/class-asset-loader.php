<?php

defined('ABSPATH') || exit;

class Zippio_Asset_Loader {
  public const SHORTCODE_TAG = 'zippio-form';

  private static ?self $instance = null;

  private static bool $shortcode_requested = false;

  private static bool $public_assets_enqueued = false;

  /** @var string[] */
  private array $module_script_handles = [];

  private ?string $zia_widget_photo_url = null;

  public static function instance(): self {
    if (self::$instance === null) {
      self::$instance = new self();
    }

    return self::$instance;
  }

  public static function request_public_assets(): void {
    self::$shortcode_requested = true;
  }

  public static function ensure_public_assets_enqueued(): void {
    self::request_public_assets();
    self::instance()->enqueue_public();
  }

  /**
   * Resets enqueue state between PHPUnit cases.
   */
  public static function reset_enqueue_state(): void {
    self::$instance = null;
    self::$shortcode_requested = false;
    self::$public_assets_enqueued = false;
  }

  public function maybe_enqueue_public(): void {
    if (is_admin() || !$this->should_enqueue_public_assets()) {
      return;
    }

    $this->enqueue_public();
  }

  private function should_enqueue_public_assets(): bool {
    if (self::$shortcode_requested) {
      return true;
    }

    return $this->post_content_has_form_shortcode();
  }

  private function post_content_has_form_shortcode(): bool {
    global $post;

    if (!isset($post) || !is_object($post) || !isset($post->post_content)) {
      return false;
    }

    $content = (string) $post->post_content;

    return has_shortcode($content, self::SHORTCODE_TAG);
  }

  public function enqueue_public(): void {
    if (self::$public_assets_enqueued) {
      return;
    }

    self::$public_assets_enqueued = true;

    $places_settings = get_option('zippio_places_settings', []);
    $google_recaptcha_settings = get_option('zippio_google_recaptcha_settings', []);
    $places_enabled = Zippio_License::can_use_places()
      && zippio_setting_is_enabled($places_settings);

    if (zippio_setting_is_enabled($google_recaptcha_settings) && !empty($google_recaptcha_settings['public_key'])) {
      wp_enqueue_script('zippio-google-recaptcha', 'https://www.google.com/recaptcha/api.js?render='.esc_attr($google_recaptcha_settings['public_key']), [], ZIPPIO_VERSION, true);
    }

    $this->enqueue_context_assets('public');
    $this->localize_public_scripts($places_settings, $places_enabled, $google_recaptcha_settings);
  }

  private function localize_public_scripts(
    array $places_settings,
    bool $places_enabled,
    array $google_recaptcha_settings,
  ): void {
    $script_handle = 'zippio-public';

    if (!wp_script_is($script_handle, 'enqueued')) {
      return;
    }

    zippio_localize_script($script_handle, 'zippio', [
      'site_domain' => parse_url(home_url(), PHP_URL_HOST),
      'ajax' => [
        'url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('zippio_nonce'),
      ],
      'places' => [
        'enabled' => $places_enabled,
        'country' => ($places_settings['country'] ?? ''),
        'actions' => [
          'autocomplete' => 'zippio_places_autocomplete',
          'place_details' => 'zippio_places_place_details',
        ],
      ],
      'google_recaptcha' => [
        'enabled' => zippio_setting_is_enabled($google_recaptcha_settings),
        'public_key' => ($google_recaptcha_settings['public_key'] ?? false),
      ],
    ]);
  }

  public function enqueue_admin(string $hook): void {
    if (strpos($hook, 'zippio') !== false) {
      wp_enqueue_editor();
      wp_enqueue_media();

      $this->enqueue_context_assets('admin', ['jquery', 'jquery-ui-sortable']);
      $this->localize_admin_scripts($hook);

      if (self::should_enqueue_zia_admin_widget($hook)) {
        $this->enqueue_zia_widget_assets();
        $this->localize_zia_widget_scripts();
      }
    }
  }

  public static function should_enqueue_zia_admin_widget(?string $admin_hook = null): bool {
    if (!class_exists('Zippio_Setup_Wizard_Constants', false)) {
      return false;
    }

    $shell_mode = class_exists('Zippio_Zia_Chat', false)
      ? Zippio_Zia_Chat::resolve_shell_mode()
      : 'setup';

    if ($shell_mode === 'after_setup') {
      return true;
    }

    if ($admin_hook === null || $admin_hook === '') {
      return false;
    }

    return str_contains($admin_hook, 'zippio');
  }

  private function localize_zia_widget_scripts(): void {
    if (!wp_script_is('zippio-zia-widget', 'enqueued')) {
      return;
    }

    $install_url = class_exists('Zippio_Setup_Wizard', false)
      ? Zippio_Setup_Wizard::install_checkout_url_for_notice()
      : '';

    $default_support_url = class_exists('Zippio_Zia_Chat')
      ? Zippio_Zia_Chat::resolve_support_url()
      : 'mailto:support@zippio.com.au';
    $support_url = (string) apply_filters('zippio_zia_support_url', $default_support_url);

    $after_setup_intro = class_exists('Zippio_Zia_Chat', false)
      ? Zippio_Zia_Chat::after_setup_intro_copy()
      : ['congratulations' => '', 'waitlist_mention' => ''];

    $localized = [
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'ajaxAction' => 'zippio_zia_chat',
      'waitlistAjaxAction' => 'zippio_zia_waitlist',
      'nonce' => wp_create_nonce('zippio_zia_chat'),
      'licensed' => Zippio_License::can_use_zia(),
      'shellMode' => class_exists('Zippio_Zia_Chat', false) ? Zippio_Zia_Chat::resolve_shell_mode() : 'setup',
      'afterSetupIntro' => $after_setup_intro,
      'afterSetupIntroPlayed' => class_exists('Zippio_Zia_Chat', false)
        ? Zippio_Zia_Chat::after_setup_intro_was_played()
        : false,
      'introMarkAjaxAction' => class_exists('Zippio_Zia_Chat', false)
        ? Zippio_Zia_Chat::INTRO_PLAYED_AJAX_ACTION
        : '',
      'waitlistOfferClosed' => class_exists('Zippio_Zia_Chat', false)
        ? Zippio_Zia_Chat::waitlist_offer_was_closed()
        : false,
      'waitlistCloseAjaxAction' => class_exists('Zippio_Zia_Chat', false)
        ? Zippio_Zia_Chat::WAITLIST_OFFER_CLOSED_AJAX_ACTION
        : '',
      'firstOpenLine' => class_exists('Zippio_Zia_Chat', false)
      && Zippio_Zia_Chat::resolve_shell_mode() === 'setup'
        ? Zippio_Zia_Chat::setup_first_open_instruction()
        : '',
      'installUrl' => $install_url,
      'supportUrl' => $support_url,
      'labels' => [
        'launcher' => __('Chat with Zia', 'zippio'),
        'aiLabel' => __('Zia · AI', 'zippio'),
        'composerPlaceholder' => __('Type your message…', 'zippio'),
        'attachScreenshot' => __('Attach screenshot', 'zippio'),
        'screenshotAttached' => __('Screenshot attached', 'zippio'),
        /* translators: %d: number of screenshot images attached to the chat message */
        'screenshotsAttached' => __('%d screenshots attached', 'zippio'),
        'screenshotInvalid' => __('Use a JPEG, PNG, or WebP image up to 5 MB.', 'zippio'),
        /* translators: %d: maximum number of screenshot images per chat message */
        'screenshotTooMany' => __('You can attach up to %d screenshots at a time.', 'zippio'),
        'send' => __('Send', 'zippio'),
        'install' => __('Book and pay for an install', 'zippio'),
        'contact' => __('Contact us', 'zippio'),
        'websitesSeo' => __('Websites & SEO', 'zippio'),
        'support' => class_exists('Zippio_Zia_Chat', false)
          ? Zippio_Zia_Chat::support_label_for_mailto($support_url)
          : __('Email support', 'zippio'),
        'licenseRequired' => __('Activate your licence to chat with Zia.', 'zippio'),
        'sending' => __('Sending…', 'zippio'),
        'assistantTyping' => __('Zia is typing', 'zippio'),
        'errorGeneric' => __('Something went wrong. Try again.', 'zippio'),
        'needHelp' => __('Need help?', 'zippio'),
        'registerInterest' => __('Yes, let me know when it launches', 'zippio'),
        'waitlistName' => __('Your name', 'zippio'),
        'waitlistBusiness' => __('Business name', 'zippio'),
        'waitlistEmail' => __('Email', 'zippio'),
        'waitlistPhone' => __('Phone', 'zippio'),
        'waitlistWebsite' => __('Website', 'zippio'),
        'waitlistSubmit' => __('Send my details', 'zippio'),
        'waitlistCancel' => __('Cancel', 'zippio'),
      ],
    ];

    if (is_string($this->zia_widget_photo_url) && $this->zia_widget_photo_url !== '') {
      $localized['photoUrl'] = $this->zia_widget_photo_url;
    }

    zippio_localize_script('zippio-zia-widget', 'zippioZia', $localized);
  }

  private function enqueue_zia_widget_assets(): void {
    $this->zia_widget_photo_url = null;

    if ($this->should_enqueue_vite_dev_assets('zia-widget')) {
      $this->enqueue_zia_widget_dev_assets();

      return;
    }

    $this->enqueue_zia_widget_production_assets();
  }

  private function enqueue_zia_widget_production_assets(): void {
    $manifest_path = ZIPPIO_PLUGIN_DIR.'assets/zia-widget/manifest.json';

    if (!is_readable($manifest_path)) {
      error_log('Zippio: Zia widget manifest not found at '.$manifest_path.'. Run make plugin-assets-build.');
      return;
    }

    $manifest = json_decode((string) file_get_contents($manifest_path), true);
    if (!is_array($manifest)) {
      error_log('Zippio: invalid Zia widget manifest at '.$manifest_path);
      return;
    }

    $resolved = zippio_resolve_vite_manifest_entry($manifest);
    if ($resolved === null) {
      error_log('Zippio: could not resolve Zia widget manifest entry at '.$manifest_path);
      return;
    }

    $entry = $resolved['entry'];
    $base_url = ZIPPIO_PLUGIN_URL.'assets/zia-widget/';

    $webp_file = zippio_resolve_vite_manifest_webp_file($manifest);
    if (is_string($webp_file) && $webp_file !== '') {
      $this->zia_widget_photo_url = $base_url.$webp_file;
    }

    $this->enqueue_manifest_styles('zia-widget', 'zippio-zia-widget');

    if (empty($entry['file']) || !is_string($entry['file'])) {
      error_log('Zippio: missing Zia widget JS file in manifest at '.$manifest_path);
      return;
    }

    $script_handle = 'zippio-zia-widget';
    wp_enqueue_script(
      $script_handle,
      $base_url.$entry['file'],
      [],
      ZIPPIO_VERSION,
      true
    );
    $this->module_script_handles[] = $script_handle;
  }

  private function enqueue_zia_widget_dev_assets(): void {
    $base_url = $this->get_vite_dev_base_url('zia-widget');
    if ($base_url === '') {
      return;
    }

    $vite_client_handle = 'zippio-vite-client-zia-widget';
    $script_handle = 'zippio-zia-widget';

    $this->zia_widget_photo_url = rtrim($base_url, '/').'/src/assets/zia.webp';

    wp_enqueue_script($vite_client_handle, $base_url.'/@vite/client', [], null, true);
    wp_enqueue_script($script_handle, $base_url.'/src/main.ts', [], null, true);

    $this->module_script_handles[] = $vite_client_handle;
    $this->module_script_handles[] = $script_handle;
  }

  private function localize_admin_scripts(string $hook): void {
    $script_handle = 'zippio-admin';

    if (!wp_script_is($script_handle, 'enqueued')) {
      return;
    }

    if (strpos($hook, 'zippio-settings') !== false) {
      zippio_localize_script($script_handle, 'zippioAdmin', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonces' => [
          'loadJobStaffs' => wp_create_nonce('zippio_servicem8_load_job_staffs'),
          'loadJobCategories' => wp_create_nonce('zippio_servicem8_load_job_categories'),
        ],
      ]);
      $this->enqueue_public_styles_for_preview();
      zippio_localize_script(
        $script_handle,
        'zippioAppearance',
        zippio_get_form_appearance_editor_payload(null)
      );
    }

    if (strpos($hook, 'zippio-setup') !== false) {
      $wizard_step = Zippio_Setup_Wizard::resolve_display_step();
      $wizard_slug = Zippio_Setup_Wizard_Constants::slug_for_step($wizard_step);

      zippio_localize_script($script_handle, 'zippioSetupWizard', [
        'currentStep' => $wizard_step,
        'stepCount' => Zippio_Setup_Wizard_Constants::STEP_COUNT,
        'scriptInits' => Zippio_Setup_Wizard::get_step_script_inits($wizard_step),
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce(Zippio_Setup_Wizard_Constants::AJAX_NONCE_ACTION),
      ]);

      if ($wizard_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_SERVICEM8_CONNECT) {
        zippio_localize_script($script_handle, 'zippioAdmin', [
          'ajaxUrl' => admin_url('admin-ajax.php'),
          'nonces' => [
            'loadJobStaffs' => wp_create_nonce('zippio_servicem8_load_job_staffs'),
            'loadJobCategories' => wp_create_nonce('zippio_servicem8_load_job_categories'),
          ],
        ]);
      }

      $wizard_form_editor_slugs = [
        Zippio_Setup_Wizard_Constants::STEP_SLUG_FIRST_FORM,
        Zippio_Setup_Wizard_Constants::STEP_SLUG_CUSTOMER_EMAIL,
        Zippio_Setup_Wizard_Constants::STEP_SLUG_FORM_EMAIL,
        Zippio_Setup_Wizard_Constants::STEP_SLUG_SERVICEM8_MAPPING,
      ];

      if ($wizard_slug !== null && in_array($wizard_slug, $wizard_form_editor_slugs, true)) {
        $form = null;
        $wizard_form_id = Zippio_Setup_Wizard::get_form_id();
        if ($wizard_form_id !== null) {
          $form_row = zippio_form_repository()->find_by_id($wizard_form_id);
          if ($form_row !== null) {
            $form = (object) $form_row;
          }
        }

        zippio_localize_script($script_handle, 'zippioFormData', zippio_get_form_editor_data($form));
        zippio_localize_script(
          $script_handle,
          'availableFieldTypes',
          Zippio_Field_Types_Schema::get_field_type_labels(),
        );
      }

      if ($wizard_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_FORM_APPEARANCE) {
        $form = null;
        $wizard_form_id = Zippio_Setup_Wizard::get_form_id();
        if ($wizard_form_id !== null) {
          $form_row = zippio_form_repository()->find_by_id($wizard_form_id);
          if ($form_row !== null) {
            $form = (object) $form_row;
          }
        }

        $this->enqueue_public_styles_for_preview();
        zippio_localize_script(
          $script_handle,
          'zippioAppearance',
          zippio_get_form_appearance_editor_payload($form),
        );
      }
    }

    if (strpos($hook, 'zippio-new') !== false || strpos($hook, 'zippio-edit') !== false) {
      $form = null;

      if (strpos($hook, 'zippio-edit') !== false) {
        $form_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if ($form_id > 0) {
          $form_row = zippio_form_repository()->find_by_id($form_id);
          if ($form_row !== null) {
            $form = (object) $form_row;
          }
        }
      }

      $this->enqueue_public_styles_for_preview();
      zippio_localize_script($script_handle, 'zippioFormData', zippio_get_form_editor_data($form));
      zippio_localize_script(
        $script_handle,
        'zippioAppearance',
        zippio_get_form_appearance_editor_payload($form)
      );
      zippio_localize_script($script_handle, 'availableFieldTypes', Zippio_Field_Types_Schema::get_field_type_labels());
    }
  }

  public function add_module_type(string $tag, string $handle, string $src): string {
    if (!in_array($handle, $this->module_script_handles, true)) {
      return $tag;
    }

    if (preg_match('/type=(["\'])module\1/', $tag)) {
      return $tag;
    }

    if (preg_match('/type=(["\'])[^"\']+\1/', $tag)) {
      return preg_replace('/type=(["\'])[^"\']+\1/', 'type="module"', $tag);
    }

    return str_replace('<script ', '<script type="module" ', $tag);
  }

  private function should_enqueue_vite_dev_assets(string $context): bool {
    if ($this->is_dev_assets_override_enabled()) {
      return true;
    }

    if ($this->has_production_manifest($context)) {
      return false;
    }

    return $this->is_dev_environment();
  }

  private function is_dev_assets_override_enabled(): bool {
    if (defined('ZIPPIO_DEV_ASSETS') && ZIPPIO_DEV_ASSETS) {
      return true;
    }

    $env = getenv('ZIPPIO_DEV_ASSETS');
    return $env !== false
      && $env !== ''
      && filter_var($env, FILTER_VALIDATE_BOOLEAN);
  }

  private function has_production_manifest(string $context): bool {
    $manifest_path = ZIPPIO_PLUGIN_DIR.'assets/'.$context.'/manifest.json';
    if (!is_readable($manifest_path)) {
      return false;
    }

    $manifest = json_decode((string) file_get_contents($manifest_path), true);
    if (!is_array($manifest)) {
      return false;
    }

    $entry = $manifest['src/main.ts'] ?? null;
    if (!is_array($entry) || empty($entry['file']) || !is_string($entry['file'])) {
      return false;
    }

    return is_file(ZIPPIO_PLUGIN_DIR.'assets/'.$context.'/'.$entry['file']);
  }

  private function is_dev_environment(): bool {
    if (defined('WORDPRESS_ENV') && WORDPRESS_ENV === 'development') {
      return true;
    }

    $env = getenv('WORDPRESS_ENV');
    return $env !== false && $env === 'development';
  }

  private function get_vite_dev_base_url(string $context): string {
    $constant = 'ZIPPIO_VITE_DEV_URL_'.strtoupper($context);
    if (defined($constant)) {
      return constant($constant);
    }

    return match ($context) {
      'admin' => 'http://localhost:8002',
      'public' => 'http://localhost:8003',
      'zia-widget' => 'http://localhost:8004',
      default => '',
    };
  }

  private function enqueue_context_assets(string $context, array $deps = []): void {
    if ($this->should_enqueue_vite_dev_assets($context)) {
      $this->enqueue_vite_dev_assets($context);
      return;
    }

    $this->enqueue_production_assets($context, $deps);
  }

  private function enqueue_public_styles_for_preview(): void {
    if ($this->should_enqueue_vite_dev_assets('public')) {
      $base_url = $this->get_vite_dev_base_url('public');
      if ($base_url !== '') {
        wp_enqueue_style(
          'zippio-public-preview',
          $base_url.'/src/scss/style.scss',
          [],
          null
        );
      }

      return;
    }

    $this->enqueue_manifest_styles('public', 'zippio-public-preview');
  }

  /**
   * @return bool Whether any stylesheet was enqueued.
   */
  private function enqueue_manifest_styles(string $context, string $handle_prefix): bool {
    $manifest_path = ZIPPIO_PLUGIN_DIR.'assets/'.$context.'/manifest.json';

    if (!is_readable($manifest_path)) {
      error_log('Zippio: manifest not found at '.$manifest_path.'. Run make plugin-assets-build.');
      return false;
    }

    $manifest = json_decode((string) file_get_contents($manifest_path), true);
    if (!is_array($manifest)) {
      error_log('Zippio: invalid manifest at '.$manifest_path);
      return false;
    }

    $resolved = zippio_resolve_vite_manifest_entry($manifest);
    if ($resolved === null) {
      error_log('Zippio: could not resolve manifest entry at '.$manifest_path);
      return false;
    }

    $entry = $resolved['entry'];
    $base_url = ZIPPIO_PLUGIN_URL.'assets/'.$context.'/';

    if (empty($entry['css']) || !is_array($entry['css'])) {
      return false;
    }

    $enqueued = false;
    foreach ($entry['css'] as $index => $css_file) {
      if (!is_string($css_file) || $css_file === '') {
        continue;
      }

      wp_enqueue_style(
        $handle_prefix.'-css-'.$index,
        $base_url.$css_file,
        [],
        ZIPPIO_VERSION
      );
      $enqueued = true;
    }

    return $enqueued;
  }

  private function enqueue_vite_dev_assets(string $context): void {
    $base_url = $this->get_vite_dev_base_url($context);
    if ($base_url === '') {
      return;
    }

    $vite_client_handle = 'zippio-vite-client-'.$context;
    $main_handle = 'zippio-'.$context;

    wp_enqueue_script($vite_client_handle, $base_url.'/@vite/client', [], null, true);
    wp_enqueue_script($main_handle, $base_url.'/src/main.ts', [], null, true);

    $this->module_script_handles[] = $vite_client_handle;
    $this->module_script_handles[] = $main_handle;
  }

  private function enqueue_production_assets(string $context, array $deps = []): void {
    $manifest_path = ZIPPIO_PLUGIN_DIR.'assets/'.$context.'/manifest.json';

    if (!file_exists($manifest_path)) {
      error_log('Zippio: manifest not found at '.$manifest_path.'. Run make plugin-assets-build.');
      return;
    }

    $manifest = json_decode((string) file_get_contents($manifest_path), true);
    if (!is_array($manifest)) {
      error_log('Zippio: invalid manifest at '.$manifest_path);
      return;
    }

    $resolved = zippio_resolve_vite_manifest_entry($manifest);
    if ($resolved === null) {
      error_log('Zippio: could not resolve manifest entry at '.$manifest_path);
      return;
    }

    $entry = $resolved['entry'];
    $base_url = ZIPPIO_PLUGIN_URL.'assets/'.$context.'/';

    $this->enqueue_manifest_styles($context, 'zippio-'.$context);

    if (empty($entry['file']) || !is_string($entry['file'])) {
      error_log('Zippio: missing JS file in manifest entry at '.$manifest_path);
      return;
    }

    $script_handle = 'zippio-'.$context;
    wp_enqueue_script(
      $script_handle,
      $base_url.$entry['file'],
      $deps,
      ZIPPIO_VERSION,
      true
    );
    $this->module_script_handles[] = $script_handle;
  }
}
