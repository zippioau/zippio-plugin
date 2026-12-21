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
              data-zippio-wizard-step="<?php echo esc_attr((string) $step_number); ?>"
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
