<?php

defined('ABSPATH') || exit;

$wizard_context = Zippio_Setup_Wizard::get_render_context();
$wizard_step = (int) $wizard_context['current_step'];
$wizard_max_step = Zippio_Setup_Wizard::get_max_step_reached();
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
$wizard_form_id = Zippio_Setup_Wizard::get_form_id();
if ($wizard_form_id !== null) {
  $wizard_form_row = zippio_form_repository()->find_by_id($wizard_form_id);
  if ($wizard_form_row !== null) {
    $wizard_form = (object) $wizard_form_row;
  }
}

$wizard_quote_page_links = Zippio_Setup_Wizard::get_quote_page_admin_links();
$wizard_show_create_quote_page = $wizard_form !== null && $wizard_quote_page_links === null;
$wizard_finish_button_class = $wizard_show_create_quote_page && $wizard_step === Zippio_Setup_Wizard_Constants::STEP_MAX
  ? 'button'
  : 'button button-primary';

$validation_error = get_transient('zippio_form_validation_error_'.get_current_user_id());
if ($validation_error) {
  delete_transient('zippio_form_validation_error_'.get_current_user_id());
}

$wizard_platform_failures = Zippio_Setup_Wizard::platform_failures();
$wizard_platform_blocked = $wizard_platform_failures !== [];
$wizard_show_exit_button = $wizard_show_exit || $wizard_platform_blocked;
$wizard_settings_api_errors = zippio_admin_settings_has_errors();
$wizard_settings_saved_success = isset($_GET['settings-updated'])
  && $_GET['settings-updated'] === 'true'
  && !$wizard_settings_api_errors;
$wizard_show_step_notice = $validation_error
  || $wizard_settings_api_errors
  || (isset($_GET['error']) && in_array($_GET['error'], ['1', 'validation'], true))
  || $wizard_settings_saved_success
  || (isset($_GET['saved']) && $_GET['saved'] === '1')
  || (
    $wizard_step_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_COMPLETION
    && isset($_GET['created'])
    && $_GET['created'] === '1'
    && $wizard_quote_page_links !== null
  );
?>
<div id="zippio-setup-wizard" class="wrap zippio-admin zippio-setup-wizard">
  <header class="zippio-setup-wizard__header">
    <div class="zippio-setup-wizard__header-top">
      <h1 class="zippio-page-title"><?php esc_html_e('Zippio Setup', 'zippio'); ?></h1>
      <?php if ($wizard_show_exit_button) : ?>
        <form
          method="post"
          action="<?php echo esc_url($wizard_admin_post_url); ?>"
          class="zippio-setup-wizard__action-form zippio-setup-wizard__exit-form"
          data-zippio-wizard-action="exit"
        >
          <input
            type="hidden"
            name="action"
            value="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::ADMIN_POST_DISMISS); ?>"
          />
          <?php wp_nonce_field(Zippio_Setup_Wizard_Constants::ADMIN_POST_DISMISS); ?>
          <button type="submit" class="button button-link">
            <?php esc_html_e('Exit setup', 'zippio'); ?>
          </button>
        </form>
      <?php endif; ?>
    </div>
    <?php if ($wizard_show_step_notice) : ?>
      <div class="zippio-setup-wizard__step-notices">
        <?php settings_errors(); ?>
        <?php if ($validation_error) : ?>
          <div class="notice notice-error inline"><p><?php echo esc_html($validation_error); ?></p></div>
        <?php elseif (isset($_GET['error']) && $_GET['error'] === '1') : ?>
          <div class="notice notice-error inline"><p><?php esc_html_e('Error saving form. Please try again.', 'zippio'); ?></p></div>
        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'validation') : ?>
          <div class="notice notice-error inline"><p><?php esc_html_e('Form validation failed. Please review your field settings and try again.', 'zippio'); ?></p></div>
        <?php elseif ($wizard_settings_saved_success) : ?>
          <div class="notice notice-success inline"><p><?php esc_html_e('Settings saved.', 'zippio'); ?></p></div>
        <?php elseif (isset($_GET['saved']) && $_GET['saved'] === '1') : ?>
          <div class="notice notice-success inline"><p><?php esc_html_e('Form saved.', 'zippio'); ?></p></div>
        <?php else : ?>
          <div class="notice notice-success inline">
            <p>
              <?php esc_html_e('Your quote page is ready.', 'zippio'); ?>
              <a href="<?php echo esc_url($wizard_quote_page_links['edit']); ?>">
                <?php esc_html_e('Edit page', 'zippio'); ?>
              </a>
              |
              <a href="<?php echo esc_url($wizard_quote_page_links['view']); ?>" target="_blank" rel="noopener noreferrer">
                <?php esc_html_e('View page', 'zippio'); ?>
              </a>
            </p>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
    <?php if ($wizard_platform_blocked) : ?>
      <div class="notice notice-error">
        <?php foreach ($wizard_platform_failures as $wizard_platform_failure) : ?>
          <p>
            <?php
            if ($wizard_platform_failure['platform'] === 'wordpress') {
              printf(
                /* translators: 1: detected WordPress version, 2: required WordPress version. */
                esc_html__(
                  'WordPress %1$s is installed. Zippio requires WordPress %2$s or newer.',
                  'zippio',
                ),
                esc_html($wizard_platform_failure['detected']),
                esc_html($wizard_platform_failure['required']),
              );
            } else {
              printf(
                /* translators: 1: detected PHP version, 2: required PHP version. */
                esc_html__(
                  'PHP %1$s is installed. Zippio requires PHP %2$s or newer.',
                  'zippio',
                ),
                esc_html($wizard_platform_failure['detected']),
                esc_html($wizard_platform_failure['required']),
              );
            }
            ?>
          </p>
        <?php endforeach; ?>
        <?php
        $wizard_install_offer_link = zippio_install_checkout_offer_link();
        if ($wizard_install_offer_link !== '') :
          ?>
          <p><?php echo $wizard_install_offer_link; ?></p>
        <?php endif; ?>
      </div>
    </header>
</div>
<?php return; ?>
    <?php endif; ?>
    <p class="zippio-setup-wizard__summary">
      <?php
      printf(
        /* translators: 1: current step number, 2: total step count. */
        esc_html__('Step %1$d of %2$d', 'zippio'),
        $wizard_step,
        Zippio_Setup_Wizard_Constants::STEP_COUNT,
      );
      ?>
    </p>

    <div class="zippio-setup-wizard__progress-slider">
      <button
        type="button"
        class="zippio-setup-wizard__progress-nav zippio-setup-wizard__progress-nav--prev"
        data-zippio-wizard-progress-nav="prev"
        aria-label="<?php esc_attr_e('Show earlier steps', 'zippio'); ?>"
        aria-controls="zippio-setup-wizard-progress"
        hidden
      >
        <span class="screen-reader-text"><?php esc_html_e('Earlier steps', 'zippio'); ?></span>
        <span aria-hidden="true">&lsaquo;</span>
      </button>

      <nav
        id="zippio-setup-wizard-progress"
        class="zippio-setup-wizard__progress"
        aria-label="<?php esc_attr_e('Setup progress', 'zippio'); ?>"
        data-zippio-wizard-progress
      >
        <ol class="zippio-setup-wizard__progress-list">
        <?php foreach ($wizard_steps as $step_number => $step_info) : ?>
          <?php
          $step_number = (int) $step_number;
          $is_current = $step_number === $wizard_step;
          $is_skipped = in_array($step_number, $wizard_skipped_steps, true);
          $is_complete = $step_number <= $wizard_max_step
            && $step_number !== $wizard_step
            && !$is_skipped;
          $progress_classes = ['zippio-setup-wizard__progress-item'];

          if ($is_current) {
            $progress_classes[] = 'zippio-setup-wizard__progress-item--current';
          }
          if ($is_complete) {
            $progress_classes[] = 'zippio-setup-wizard__progress-item--complete';
          }
          if ($is_skipped) {
            $progress_classes[] = 'zippio-setup-wizard__progress-item--skipped';
          }

          $step_url = Zippio_Setup_Wizard::get_admin_url($step_number);
          $step_can_visit = Zippio_Setup_Wizard::can_visit_step($step_number);
          ?>
          <li
            class="<?php echo esc_attr(implode(' ', $progress_classes)); ?>"
            <?php echo $is_current ? 'aria-current="step"' : ''; ?>
          >
            <?php if ($step_can_visit) : ?>
            <a
              class="zippio-setup-wizard__progress-link"
              href="<?php echo esc_url($step_url); ?>"
              <?php echo $is_current ? 'aria-current="step"' : ''; ?>
            >
              <span class="zippio-setup-wizard__progress-marker" aria-hidden="true">
                <?php echo esc_html((string) $step_number); ?>
              </span>
              <span class="zippio-setup-wizard__progress-label">
                <?php echo esc_html((string) $step_info['label']); ?>
              </span>
            </a>
            <?php else : ?>
            <span class="zippio-setup-wizard__progress-link zippio-setup-wizard__progress-link--disabled">
              <span class="zippio-setup-wizard__progress-marker" aria-hidden="true">
                <?php echo esc_html((string) $step_number); ?>
              </span>
              <span class="zippio-setup-wizard__progress-label">
                <?php echo esc_html((string) $step_info['label']); ?>
              </span>
            </span>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ol>
    </nav>

      <button
        type="button"
        class="zippio-setup-wizard__progress-nav zippio-setup-wizard__progress-nav--next"
        data-zippio-wizard-progress-nav="next"
        aria-label="<?php esc_attr_e('Show later steps', 'zippio'); ?>"
        aria-controls="zippio-setup-wizard-progress"
        hidden
      >
        <span class="screen-reader-text"><?php esc_html_e('Later steps', 'zippio'); ?></span>
        <span aria-hidden="true">&rsaquo;</span>
      </button>
    </div>
  </header>

  <section class="zippio-setup-wizard__body" aria-labelledby="zippio-setup-wizard-step-title">
    <h2 id="zippio-setup-wizard-step-title" class="zippio-setup-wizard__step-title">
      <?php echo esc_html($wizard_step_title); ?>
    </h2>

    <div
      class="zippio-setup-wizard__content"
      data-zippio-wizard-step-content
      data-zippio-wizard-step-slug="<?php echo esc_attr($wizard_step_slug); ?>"
    >
      <?php if ($wizard_step_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_WELCOME) : ?>
        <div class="zippio-setup-wizard__welcome">
          <p class="zippio-setup-wizard__welcome-lead">
            <?php esc_html_e('Welcome to Zippio. This guided setup walks you through creating your first form and connecting the settings you need to capture leads and sync with your CRM.', 'zippio'); ?>
          </p>
          <p>
            <?php esc_html_e('Each step reuses the same screens you will find later under Forms and Settings, so you can change anything at any time. Use Continue when you are ready to begin.', 'zippio'); ?>
          </p>
          <?php if (!Zippio_License::can_access_core_features()) : ?>
            <p class="zippio-setup-wizard__welcome-note">
              <?php esc_html_e('Activate your license first if prompted — setup continues automatically once your site is connected.', 'zippio'); ?>
            </p>
          <?php endif; ?>
        </div>
      <?php elseif ($wizard_step_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_FIRST_FORM) : ?>
        <?php zippio_render_license_notice(); ?>

        <?php
        $form = $wizard_form;
        $form_action = $wizard_form !== null ? 'zippio_update_form' : 'zippio_save_form';
        $wizard_target_step = Zippio_Setup_Wizard_Constants::STEP_MIN + 2;
        ?>
        <form
          id="zippio-setup-wizard-step-form"
          method="post"
          action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
          class="zippio-form"
          data-zippio-wizard-form-builder
        >
          <?php wp_nonce_field($form_action); ?>
          <input type="hidden" name="action" value="<?php echo esc_attr($form_action); ?>">
          <input
            type="hidden"
            name="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD); ?>"
            value="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_VALUE); ?>"
          >
          <input
            type="hidden"
            name="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_TARGET_STEP_FIELD); ?>"
            value="<?php echo esc_attr((string) $wizard_target_step); ?>"
          >
          <?php if ($wizard_form !== null) : ?>
            <input type="hidden" name="form_id" value="<?php echo esc_attr((string) $wizard_form->id); ?>">
          <?php endif; ?>

          <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/form-editor/tab-form-fields.php'; ?>

          <input type="hidden" name="fields" value="" />
        </form>
      <?php elseif ($wizard_step_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_PLACES) : ?>
        <?php zippio_render_license_notice(); ?>
        <?php
        $wizard_settings_view = (new Zippio_Admin_Settings())->get_view_data();
        extract($wizard_settings_view, EXTR_SKIP);
        $wizard_target_step = Zippio_Setup_Wizard::get_next_step($wizard_step);
        $wizard_settings_referer = Zippio_Setup_Wizard::get_admin_url($wizard_step);
        ?>
        <form
          id="zippio-setup-wizard-step-form"
          method="post"
          action="<?php echo esc_url(admin_url('options.php')); ?>"
          class="zippio-form"
        >
          <?php settings_fields(Zippio_Admin_Settings::SETTINGS_GROUP); ?>
          <input type="hidden" name="_wp_http_referer" value="<?php echo esc_url($wizard_settings_referer); ?>">
          <input
            type="hidden"
            name="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD); ?>"
            value="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_VALUE); ?>"
          >
          <input
            type="hidden"
            name="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_TARGET_STEP_FIELD); ?>"
            value="<?php echo esc_attr((string) $wizard_target_step); ?>"
          >
          <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/settings/places-autocomplete.php'; ?>
        </form>
      <?php elseif ($wizard_step_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_RECAPTCHA) : ?>
        <?php zippio_render_license_notice(); ?>
        <?php
        $wizard_settings_view = (new Zippio_Admin_Settings())->get_view_data();
        extract($wizard_settings_view, EXTR_SKIP);
        $wizard_target_step = Zippio_Setup_Wizard::get_next_step($wizard_step);
        $wizard_settings_referer = Zippio_Setup_Wizard::get_admin_url($wizard_step);
        ?>
        <form
          id="zippio-setup-wizard-step-form"
          method="post"
          action="<?php echo esc_url(admin_url('options.php')); ?>"
          class="zippio-form"
        >
          <?php settings_fields(Zippio_Admin_Settings::SETTINGS_GROUP); ?>
          <input type="hidden" name="_wp_http_referer" value="<?php echo esc_url($wizard_settings_referer); ?>">
          <input
            type="hidden"
            name="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD); ?>"
            value="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_VALUE); ?>"
          >
          <input
            type="hidden"
            name="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_TARGET_STEP_FIELD); ?>"
            value="<?php echo esc_attr((string) $wizard_target_step); ?>"
          >
          <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/settings/google-recaptcha.php'; ?>
        </form>
      <?php elseif ($wizard_step_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_CUSTOMER_EMAIL) : ?>
        <?php zippio_render_license_notice(); ?>
        <?php
        $form = $wizard_form;
        $formData = zippio_get_form_editor_data($form);
        $wizard_embed_tab = true;
        $wizard_target_step = Zippio_Setup_Wizard::get_next_step($wizard_step);
        ?>
        <form
          id="zippio-setup-wizard-step-form"
          method="post"
          action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
          class="zippio-form"
          data-zippio-wizard-form-editor
        >
          <?php wp_nonce_field('zippio_update_form'); ?>
          <input type="hidden" name="action" value="zippio_update_form">
          <input type="hidden" name="form_id" value="<?php echo esc_attr((string) $wizard_form->id); ?>">
          <input
            type="hidden"
            name="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD); ?>"
            value="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_VALUE); ?>"
          >
          <input
            type="hidden"
            name="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_TARGET_STEP_FIELD); ?>"
            value="<?php echo esc_attr((string) $wizard_target_step); ?>"
          >
          <?php zippio_render_wizard_form_preservation_fields($formData, 'customer_email'); ?>
          <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/form-editor/tab-customer-email.php'; ?>
        </form>
      <?php elseif ($wizard_step_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_EMAIL_DELIVERY) : ?>
        <?php zippio_render_license_notice(); ?>
        <?php
        $wizard_settings_view = (new Zippio_Admin_Settings())->get_view_data();
        extract($wizard_settings_view, EXTR_SKIP);
        $wizard_target_step = Zippio_Setup_Wizard::get_next_step($wizard_step);
        $wizard_settings_referer = Zippio_Setup_Wizard::get_admin_url($wizard_step);
        ?>
        <form
          id="zippio-setup-wizard-step-form"
          method="post"
          action="<?php echo esc_url(admin_url('options.php')); ?>"
          class="zippio-form"
        >
          <?php settings_fields(Zippio_Admin_Settings::SETTINGS_GROUP); ?>
          <input type="hidden" name="_wp_http_referer" value="<?php echo esc_url($wizard_settings_referer); ?>">
          <input
            type="hidden"
            name="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD); ?>"
            value="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_VALUE); ?>"
          >
          <input
            type="hidden"
            name="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_TARGET_STEP_FIELD); ?>"
            value="<?php echo esc_attr((string) $wizard_target_step); ?>"
          >
          <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/settings/email-delivery.php'; ?>
        </form>
      <?php elseif ($wizard_step_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_FORM_EMAIL) : ?>
        <?php zippio_render_license_notice(); ?>
        <?php
        $form = $wizard_form;
        $formData = zippio_get_form_editor_data($form);
        $wizard_embed_tab = true;
        $wizard_target_step = Zippio_Setup_Wizard::get_next_step($wizard_step);
        ?>
        <form
          id="zippio-setup-wizard-step-form"
          method="post"
          action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
          class="zippio-form"
          data-zippio-wizard-form-editor
        >
          <?php wp_nonce_field('zippio_update_form'); ?>
          <input type="hidden" name="action" value="zippio_update_form">
          <input type="hidden" name="form_id" value="<?php echo esc_attr((string) $wizard_form->id); ?>">
          <input
            type="hidden"
            name="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD); ?>"
            value="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_VALUE); ?>"
          >
          <input
            type="hidden"
            name="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_TARGET_STEP_FIELD); ?>"
            value="<?php echo esc_attr((string) $wizard_target_step); ?>"
          >
          <?php zippio_render_wizard_form_preservation_fields($formData, 'email'); ?>
          <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/form-editor/tab-email.php'; ?>
        </form>
      <?php elseif ($wizard_step_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_SERVICEM8_CONNECT) : ?>
        <?php zippio_render_license_notice(); ?>
        <?php
        $wizard_settings_view = (new Zippio_Admin_Settings())->get_view_data();
        extract($wizard_settings_view, EXTR_SKIP);
        $servicem8_wizard_step = $wizard_step;
        ?>
        <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/settings/servicem8-global.php'; ?>
      <?php elseif ($wizard_step_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_SERVICEM8_MAPPING) : ?>
        <?php zippio_render_license_notice(); ?>
        <?php
        $form = $wizard_form;
        $formData = zippio_get_form_editor_data($form);
        $wizard_embed_tab = true;
        $wizard_target_step = Zippio_Setup_Wizard::get_next_step($wizard_step);
        ?>
        <form
          id="zippio-setup-wizard-step-form"
          method="post"
          action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
          class="zippio-form"
          data-zippio-wizard-form-editor
        >
          <?php wp_nonce_field('zippio_update_form'); ?>
          <input type="hidden" name="action" value="zippio_update_form">
          <input type="hidden" name="form_id" value="<?php echo esc_attr((string) $wizard_form->id); ?>">
          <input
            type="hidden"
            name="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD); ?>"
            value="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_VALUE); ?>"
          >
          <input
            type="hidden"
            name="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_TARGET_STEP_FIELD); ?>"
            value="<?php echo esc_attr((string) $wizard_target_step); ?>"
          >
          <?php zippio_render_wizard_form_preservation_fields($formData, 'servicem8'); ?>
          <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/form-editor/tab-servicem8.php'; ?>
        </form>
      <?php elseif ($wizard_step_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_FORM_APPEARANCE) : ?>
        <?php zippio_render_license_notice(); ?>
        <?php
        $form = $wizard_form;
        $formData = zippio_get_form_editor_data($form);
        $wizard_target_step = Zippio_Setup_Wizard::get_next_step($wizard_step);
        ?>
        <form
          id="zippio-setup-wizard-step-form"
          method="post"
          action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
          class="zippio-form"
          data-zippio-wizard-form-editor
        >
          <?php wp_nonce_field('zippio_update_form'); ?>
          <input type="hidden" name="action" value="zippio_update_form">
          <input type="hidden" name="form_id" value="<?php echo esc_attr((string) $wizard_form->id); ?>">
          <input
            type="hidden"
            name="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD); ?>"
            value="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_VALUE); ?>"
          >
          <input
            type="hidden"
            name="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::WIZARD_TARGET_STEP_FIELD); ?>"
            value="<?php echo esc_attr((string) $wizard_target_step); ?>"
          >
          <?php zippio_render_wizard_form_preservation_fields($formData, 'appearance'); ?>
          <?php
          $appearance_settings = $formData['appearance'];
          $appearance_wrap_form_editor_tab = false;
          include ZIPPIO_PLUGIN_DIR.'admin/partials/appearance-tab.php';
          ?>
        </form>
      <?php elseif ($wizard_step_slug === Zippio_Setup_Wizard_Constants::STEP_SLUG_COMPLETION) : ?>
        <div class="zippio-setup-wizard__completion">
          <p class="zippio-setup-wizard__completion-lead">
            <?php esc_html_e('Your form is ready. Send a test enquiry from your quote page and check it appears as a job in ServiceM8. You can publish a quote page in one click, or copy the shortcode to embed the form yourself.', 'zippio'); ?>
          </p>
          <?php if ($wizard_form !== null) : ?>
            <?php if ($wizard_show_create_quote_page) : ?>
              <form
                method="post"
                action="<?php echo esc_url($wizard_admin_post_url); ?>"
                class="zippio-setup-wizard__action-form zippio-setup-wizard__create-quote-page"
                data-zippio-wizard-action="create-quote-page"
              >
                <input
                  type="hidden"
                  name="action"
                  value="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::ADMIN_POST_CREATE_QUOTE_PAGE); ?>"
                />
                <?php wp_nonce_field(Zippio_Setup_Wizard_Constants::ADMIN_POST_CREATE_QUOTE_PAGE); ?>
                <button type="submit" class="button button-primary button-hero">
                  <?php echo esc_html(Zippio_Setup_Wizard::get_create_quote_page_button_label()); ?>
                </button>
              </form>
            <?php elseif ($wizard_quote_page_links !== null) : ?>
              <div class="zippio-panel zippio-setup-wizard__quote-page-links">
                <p><?php esc_html_e('Your quote page:', 'zippio'); ?></p>
                <p>
                  <a href="<?php echo esc_url($wizard_quote_page_links['edit']); ?>">
                    <?php esc_html_e('Edit page', 'zippio'); ?>
                  </a>
                  |
                  <a href="<?php echo esc_url($wizard_quote_page_links['view']); ?>" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e('View page', 'zippio'); ?>
                  </a>
                </p>
              </div>
            <?php endif; ?>
            <div class="zippio-section">
              <h3 class="zippio-section__title"><?php esc_html_e('Shortcode', 'zippio'); ?></h3>
              <div class="zippio-panel">
                <p><?php esc_html_e('Use this shortcode to display the form:', 'zippio'); ?></p>
                <?php zippio_render_form_shortcode($wizard_form->id); ?>
              </div>
            </div>
            <ul class="zippio-setup-wizard__completion-links">
              <li>
                <a href="<?php echo esc_url(admin_url('admin.php?page='.Zippio_Admin_Access::PAGE_EDIT_FORM.'&id='.(int) $wizard_form->id)); ?>">
                  <?php esc_html_e('Edit form', 'zippio'); ?>
                </a>
              </li>
              <li>
                <a href="<?php echo esc_url(admin_url('admin.php?page='.Zippio_Admin_Access::PAGE_SETTINGS)); ?>">
                  <?php esc_html_e('Plugin settings', 'zippio'); ?>
                </a>
              </li>
              <li>
                <a href="<?php echo esc_url(admin_url('admin.php?page='.Zippio_Admin_Access::PAGE_FORMS)); ?>">
                  <?php esc_html_e('All forms', 'zippio'); ?>
                </a>
              </li>
            </ul>
          <?php else : ?>
            <p>
              <a href="<?php echo esc_url(admin_url('admin.php?page='.Zippio_Admin_Access::PAGE_FORMS)); ?>">
                <?php esc_html_e('Go to forms', 'zippio'); ?>
              </a>
            </p>
          <?php endif; ?>
        </div>
      <?php else : ?>
        <p class="zippio-setup-wizard__placeholder">
          <?php esc_html_e('Step content will appear here in a follow-up task.', 'zippio'); ?>
        </p>
      <?php endif; ?>
    </div>
  </section>

  <?php $wizard_footer_install_offer_link = zippio_install_checkout_offer_link(); ?>
  <footer class="zippio-setup-wizard__footer">
    <div class="zippio-setup-wizard__actions">
    <div class="zippio-setup-wizard__actions-start">
      <?php if ($wizard_show_skip) : ?>
        <form
          method="post"
          action="<?php echo esc_url($wizard_admin_post_url); ?>"
          class="zippio-setup-wizard__action-form"
          data-zippio-wizard-action="skip"
        >
          <input
            type="hidden"
            name="action"
            value="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::ADMIN_POST_SKIP_STEP); ?>"
          />
          <?php wp_nonce_field(Zippio_Setup_Wizard_Constants::ADMIN_POST_SKIP_STEP); ?>
          <button type="submit" class="button button-link-delete">
            <?php esc_html_e('Skip this step', 'zippio'); ?>
          </button>
        </form>
      <?php endif; ?>
    </div>

    <div class="zippio-setup-wizard__actions-end">
      <?php if ($wizard_show_back) : ?>
        <form
          method="post"
          action="<?php echo esc_url($wizard_admin_post_url); ?>"
          class="zippio-setup-wizard__action-form"
          data-zippio-wizard-action="back"
        >
          <input
            type="hidden"
            name="action"
            value="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::ADMIN_POST_BACK_STEP); ?>"
          />
          <?php wp_nonce_field(Zippio_Setup_Wizard_Constants::ADMIN_POST_BACK_STEP); ?>
          <button type="submit" class="button">
            <?php esc_html_e('Back', 'zippio'); ?>
          </button>
        </form>
      <?php endif; ?>

      <?php if ($wizard_show_continue) : ?>
        <?php if ($wizard_step_has_save_form) : ?>
          <button
            type="submit"
            form="zippio-setup-wizard-step-form"
            class="button button-primary"
            data-zippio-wizard-action="continue"
          >
            <?php echo esc_html($wizard_continue_label); ?>
          </button>
        <?php else : ?>
        <form
          method="post"
          action="<?php echo esc_url($wizard_admin_post_url); ?>"
          class="zippio-setup-wizard__action-form"
          data-zippio-wizard-action="continue"
        >
          <input
            type="hidden"
            name="action"
            value="<?php echo esc_attr(Zippio_Setup_Wizard_Constants::ADMIN_POST_ADVANCE_STEP); ?>"
          />
          <?php wp_nonce_field(Zippio_Setup_Wizard_Constants::ADMIN_POST_ADVANCE_STEP); ?>
          <button type="submit" class="<?php echo esc_attr($wizard_finish_button_class); ?>">
            <?php echo esc_html($wizard_continue_label); ?>
          </button>
        </form>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    </div>
    <?php if ($wizard_footer_install_offer_link !== '') : ?>
      <p class="zippio-setup-wizard__install-offer"><?php echo $wizard_footer_install_offer_link; ?></p>
    <?php endif; ?>
  </footer>
</div>
