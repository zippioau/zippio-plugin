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
