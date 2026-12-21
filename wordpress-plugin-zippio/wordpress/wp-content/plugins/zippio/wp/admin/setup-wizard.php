<?php

defined('ABSPATH') || exit;

extract(Zippio_Setup_Wizard::get_template_context(), EXTR_SKIP);
?>
<div
  id="zippio-setup-wizard"
  class="wrap zippio-admin zippio-setup-wizard"
  data-zippio-wizard-spa="1"
>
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
    <div data-zippio-wizard-region="notices">
      <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/setup-wizard/step-notices.php'; ?>
    </div>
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
    <div data-zippio-wizard-region="progress">
      <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/setup-wizard/progress.php'; ?>
    </div>
  </header>

  <div data-zippio-wizard-region="body">
    <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/setup-wizard/body.php'; ?>
  </div>

  <div data-zippio-wizard-region="footer">
    <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/setup-wizard/footer.php'; ?>
  </div>
</div>