<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Setup wizard identifiers and step contract (implementation in Zippio_Setup_Wizard).
 */
final class Zippio_Setup_Wizard_Constants {
  public const OPTION_KEY = 'zippio_setup_wizard';

  /** Set after one-time email-step index remap (see Zippio_Setup_Wizard::maybe_remap_email_step_order). */
  public const OPTION_EMAIL_STEP_ORDER = 'zippio_setup_wizard_email_step_order';

  /** Set on activation; consumed once on admin_init to redirect eligible admins. */
  public const TRANSIENT_PENDING_REDIRECT = 'zippio_setup_wizard_pending_redirect';

  public const STEP_COUNT = 11;

  public const STEP_MIN = 1;

  public const STEP_MAX = self::STEP_COUNT;

  /**
   * Hidden admin submenu slug; WIZ-002 registers via Zippio_Admin_Access::PAGE_SETUP_WIZARD.
   */
  public const ADMIN_PAGE_SLUG = 'zippio-setup';

  public const ADMIN_POST_SKIP_STEP = 'zippio_wizard_skip_step';

  public const ADMIN_POST_BACK_STEP = 'zippio_wizard_back_step';

  public const ADMIN_POST_ADVANCE_STEP = 'zippio_wizard_advance_step';

  public const ADMIN_POST_DISMISS = 'zippio_wizard_dismiss';

  public const ADMIN_POST_CREATE_QUOTE_PAGE = 'zippio_setup_wizard_create_quote_page';

  public const AJAX_ACTION_RENDER = 'zippio_setup_wizard_render';

  public const AJAX_NONCE_ACTION = 'zippio_setup_wizard_ajax';

  /** Posted with wizard navigation and saves to respond with JSON instead of redirecting. */
  public const WIZARD_AJAX_FIELD = 'zippio_wizard_ajax';

  /** Posted with form/settings saves so controllers redirect back to the wizard. */
  public const WIZARD_CONTEXT_FIELD = 'wizard_context';

  /** Posted value for {@see self::WIZARD_CONTEXT_FIELD} when saving from the wizard. */
  public const WIZARD_CONTEXT_VALUE = '1';

  /** Target wizard step (1–11) after a successful form/settings save. */
  public const WIZARD_TARGET_STEP_FIELD = 'wizard_target_step';

  public const STATUS_PENDING = 'pending';

  public const STATUS_IN_PROGRESS = 'in_progress';

  public const STATUS_COMPLETED = 'completed';

  public const STATUS_DISMISSED = 'dismissed';

  public const STEP_SLUG_WELCOME = 'welcome';

  public const STEP_SLUG_FIRST_FORM = 'first-form';

  public const STEP_SLUG_PLACES = 'places-autocomplete';

  public const STEP_SLUG_RECAPTCHA = 'google-recaptcha';

  public const STEP_SLUG_CUSTOMER_EMAIL = 'customer-email';

  public const STEP_SLUG_EMAIL_DELIVERY = 'email-delivery';

  public const STEP_SLUG_FORM_EMAIL = 'form-email';

  public const STEP_SLUG_SERVICEM8_CONNECT = 'servicem8-connect';

  public const STEP_SLUG_SERVICEM8_MAPPING = 'servicem8-mapping';

  public const STEP_SLUG_FORM_APPEARANCE = 'form-appearance';

  public const STEP_SLUG_COMPLETION = 'completion';

  /**
   * @return list<string>
   */
  public static function status_values(): array {
    return [
      self::STATUS_PENDING,
      self::STATUS_IN_PROGRESS,
      self::STATUS_COMPLETED,
      self::STATUS_DISMISSED,
    ];
  }

  /**
   * Step index (1–11) → slug and admin label.
   *
   * @return array<int, array{slug: string, label: string}>
   */
  public static function get_steps(): array {
    return [
      1 => [
        'slug' => self::STEP_SLUG_WELCOME,
        'label' => __('Welcome', 'zippio'),
      ],
      2 => [
        'slug' => self::STEP_SLUG_FIRST_FORM,
        'label' => __('Create your first form', 'zippio'),
      ],
      3 => [
        'slug' => self::STEP_SLUG_PLACES,
        'label' => __('Address suggestions', 'zippio'),
      ],
      4 => [
        'slug' => self::STEP_SLUG_RECAPTCHA,
        'label' => __('Google reCAPTCHA', 'zippio'),
      ],
      5 => [
        'slug' => self::STEP_SLUG_EMAIL_DELIVERY,
        'label' => __('Email delivery', 'zippio'),
      ],
      6 => [
        'slug' => self::STEP_SLUG_FORM_EMAIL,
        'label' => __('Form email notifications', 'zippio'),
      ],
      7 => [
        'slug' => self::STEP_SLUG_CUSTOMER_EMAIL,
        'label' => __('Customer email', 'zippio'),
      ],
      8 => [
        'slug' => self::STEP_SLUG_SERVICEM8_CONNECT,
        'label' => __('Connect ServiceM8', 'zippio'),
      ],
      9 => [
        'slug' => self::STEP_SLUG_SERVICEM8_MAPPING,
        'label' => __('ServiceM8 form mapping', 'zippio'),
      ],
      10 => [
        'slug' => self::STEP_SLUG_FORM_APPEARANCE,
        'label' => __('Form appearance', 'zippio'),
      ],
      11 => [
        'slug' => self::STEP_SLUG_COMPLETION,
        'label' => __('Setup complete', 'zippio'),
      ],
    ];
  }

  public static function slug_for_step(int $step): ?string {
    $steps = self::get_steps();

    return $steps[$step]['slug'] ?? null;
  }

  public static function is_valid_step(int $step): bool {
    return $step >= self::STEP_MIN && $step <= self::STEP_MAX;
  }
}
