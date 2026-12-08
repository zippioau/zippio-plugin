<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/** @var array<int, array<string, mixed>> $failed_jobs */

$failed_count = zippio_submission_dead_letter_count();

if (isset($_GET['retried']) && is_numeric($_GET['retried']) && (int) $_GET['retried'] > 0) {
  $retried = (int) $_GET['retried'];
  echo '<div class="notice notice-success"><p>';
  echo esc_html(
    sprintf(
      /* translators: %d: number of jobs queued for retry */
      _n(
        'Retried %d delivery job.',
        'Retried %d delivery jobs.',
        $retried,
        'zippio',
      ),
      $retried,
    ),
  );
  echo '</p></div>';
}

if (isset($_GET['retry_error']) && $_GET['retry_error'] === '1') {
  echo '<div class="notice notice-error"><p>';
  echo esc_html__('Unable to retry the selected delivery. It may have already been sent or removed.', 'zippio');
  echo '</p></div>';
}

if (isset($_GET['deleted']) && is_numeric($_GET['deleted']) && (int) $_GET['deleted'] >= 0) {
  $deleted = (int) $_GET['deleted'];
  echo '<div class="notice notice-success"><p>';
  echo esc_html(
    sprintf(
      /* translators: %d: number of submission jobs removed */
      _n(
        'Removed %d submission job for that visitor.',
        'Removed %d submission jobs for that visitor.',
        $deleted,
        'zippio',
      ),
      $deleted,
    ),
  );
  echo '</p></div>';
}

?>

<div class="wrap zippio-admin">
  <h1 class="wp-heading-inline"><?php echo esc_html__('Failed deliveries', 'zippio'); ?></h1>

  <?php if ($failed_count > 0) : ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;margin-left:8px;">
      <?php wp_nonce_field(Zippio_Submission_Delivery_Admin::ADMIN_POST_RETRY_ALL); ?>
      <input type="hidden" name="action" value="<?php echo esc_attr(Zippio_Submission_Delivery_Admin::ADMIN_POST_RETRY_ALL); ?>" />
      <?php submit_button(__('Retry all', 'zippio'), 'secondary', 'submit', false); ?>
    </form>
  <?php endif; ?>

  <?php zippio_render_license_notice(); ?>

  <p>
    <?php
    echo esc_html__(
      'Visitors already saw a success message for these submissions. The steps below did not finish — email notifications or ServiceM8 sync.',
      'zippio',
    );
    ?>
  </p>

  <h2><?php echo esc_html__('Visitor data', 'zippio'); ?></h2>
  <p><?php echo esc_html__('Export or permanently delete every stored submission job that contains a visitor email in the form data.', 'zippio'); ?></p>
  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-bottom:8px;">
    <?php wp_nonce_field(Zippio_Submission_Delivery_Admin::ADMIN_POST_EXPORT_BY_EMAIL); ?>
    <input type="hidden" name="action" value="<?php echo esc_attr(Zippio_Submission_Delivery_Admin::ADMIN_POST_EXPORT_BY_EMAIL); ?>" />
    <label for="zippio-visitor-email-export"><?php echo esc_html__('Visitor email', 'zippio'); ?></label>
    <input type="email" class="regular-text" id="zippio-visitor-email-export" name="email" required />
    <?php submit_button(__('Export', 'zippio'), 'secondary', 'submit', false); ?>
  </form>
  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field(Zippio_Submission_Delivery_Admin::ADMIN_POST_DELETE_BY_EMAIL); ?>
    <input type="hidden" name="action" value="<?php echo esc_attr(Zippio_Submission_Delivery_Admin::ADMIN_POST_DELETE_BY_EMAIL); ?>" />
    <label for="zippio-visitor-email-delete"><?php echo esc_html__('Visitor email', 'zippio'); ?></label>
    <input type="email" class="regular-text" id="zippio-visitor-email-delete" name="email" required />
    <?php submit_button(__('Delete', 'zippio'), 'delete', 'submit', false); ?>
  </form>

  <?php if ($failed_jobs === []) : ?>
    <p><?php echo esc_html__('No failed deliveries right now.', 'zippio'); ?></p>
  <?php else : ?>
    <table class="wp-list-table widefat fixed striped">
      <thead>
        <tr>
          <th><?php echo esc_html__('Type', 'zippio'); ?></th>
          <th><?php echo esc_html__('Form', 'zippio'); ?></th>
          <th><?php echo esc_html__('Attempts', 'zippio'); ?></th>
          <th><?php echo esc_html__('Last updated', 'zippio'); ?></th>
          <th><?php echo esc_html__('Actions', 'zippio'); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($failed_jobs as $job) : ?>
          <?php
            $job_id = isset($job['job_id']) ? (string) $job['job_id'] : '';
            $type = isset($job['type']) ? (string) $job['type'] : '';
            $form_id = isset($job['form_id']) ? (int) $job['form_id'] : 0;
            $attempts = isset($job['attempts']) ? (int) $job['attempts'] : 0;
            $updated_at = isset($job['updated_at']) ? (string) $job['updated_at'] : '';
            $form_row = $form_id > 0 ? zippio_form_repository()->find_by_id($form_id) : null;
            $form_label = is_array($form_row) && isset($form_row['name'])
              ? (string) $form_row['name']
              : ($form_id > 0 ? (string) $form_id : '—');
          ?>
          <tr>
            <td><?php echo esc_html(zippio_submission_job_type_label($type)); ?></td>
            <td>
              <?php if ($form_id > 0) : ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=zippio-edit&id='.$form_id)); ?>">
                  <?php echo esc_html($form_label); ?>
                </a>
              <?php else : ?>
                <?php echo esc_html($form_label); ?>
              <?php endif; ?>
            </td>
            <td><?php echo esc_html((string) $attempts); ?></td>
            <td><?php echo esc_html($updated_at !== '' ? $updated_at : '—'); ?></td>
            <td>
              <?php if ($job_id !== '') : ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                  <?php wp_nonce_field(Zippio_Submission_Delivery_Admin::ADMIN_POST_RETRY_JOB); ?>
                  <input type="hidden" name="action" value="<?php echo esc_attr(Zippio_Submission_Delivery_Admin::ADMIN_POST_RETRY_JOB); ?>" />
                  <input type="hidden" name="job_id" value="<?php echo esc_attr($job_id); ?>" />
                  <?php submit_button(__('Retry', 'zippio'), 'secondary', 'submit', false); ?>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>