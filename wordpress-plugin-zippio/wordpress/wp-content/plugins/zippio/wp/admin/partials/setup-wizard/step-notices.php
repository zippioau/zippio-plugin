    <?php if ($wizard_show_step_notice) : ?>
      <div class="zippio-setup-wizard__step-notices">
        <?php settings_errors(); ?>
        <?php if ($validation_error) : ?>
          <div class="notice notice-error inline"><p><?php echo esc_html($validation_error); ?></p></div>
        <?php elseif ($flash_error === '1') : ?>
          <div class="notice notice-error inline"><p><?php esc_html_e('Error saving form. Please try again.', 'zippio'); ?></p></div>
        <?php elseif ($flash_error === 'validation') : ?>
          <div class="notice notice-error inline"><p><?php esc_html_e('Form validation failed. Please review your field settings and try again.', 'zippio'); ?></p></div>
        <?php elseif ($wizard_settings_saved_success) : ?>
          <div class="notice notice-success inline"><p><?php esc_html_e('Settings saved.', 'zippio'); ?></p></div>
        <?php elseif ($flash_saved === '1') : ?>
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
