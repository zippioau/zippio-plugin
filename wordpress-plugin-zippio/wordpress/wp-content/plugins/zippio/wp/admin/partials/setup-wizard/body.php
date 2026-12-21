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
