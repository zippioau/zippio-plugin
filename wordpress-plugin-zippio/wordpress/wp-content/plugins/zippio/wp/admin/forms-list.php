<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

// Show messages about successful operations
if (isset($_GET['saved']) && $_GET['saved'] === '1') {
  echo '<div class="notice notice-success"><p>Form saved successfully!</p></div>';
}
if (isset($_GET['updated']) && $_GET['updated'] === '1') {
  echo '<div class="notice notice-success"><p>Form updated successfully!</p></div>';
}
if (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
  echo '<div class="notice notice-success"><p>Form deleted!</p></div>';
}
if (isset($_GET['delete_error']) && $_GET['delete_error'] === '1') {
  echo '<div class="notice notice-error"><p>Unable to delete form. Please try again.</p></div>';
}
?>

<div class="wrap zippio-admin">
  <h1 class="wp-heading-inline zippio-page-title">Zippio Forms</h1>
  <a href="<?php echo esc_url(admin_url('admin.php?page=zippio-new')); ?>" class="page-title-action">Add New</a>

  <?php zippio_render_license_notice(); ?>
  <?php zippio_render_setup_wizard_resume_notice(); ?>
  <?php zippio_render_servicem8_notice(); ?>
  <?php zippio_render_submission_delivery_notice(); ?>

  <table class="wp-list-table widefat fixed striped">
    <thead>
      <tr>
        <th>Name</th>
        <th>Shortcode</th>
        <th>Customer Email</th>
        <th>Email</th>
        <th>ServiceM8</th>
        <th>Created</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($forms)): ?>
        <?php foreach ($forms as $form): ?>
          <tr>
            <td><?php echo esc_html($form->name); ?></td>
            <td><?php zippio_render_form_shortcode($form->id); ?></td>
            <td>
              <?php
              $customer_settings = json_decode($form->customer_email ?? '{}', true);
              zippio_render_integration_status_icon(
                is_array($customer_settings) ? $customer_settings : null,
                'Customer Email',
                ['subject', 'message']
              );
              ?>
            </td>
            <td>
              <?php
              $settings = json_decode($form->email, true);
              zippio_render_integration_status_icon(
                is_array($settings) ? $settings : null,
                'Email',
                ['subject', 'message']
              );
              ?>
            </td>
            <td>
              <?php
              $settings = json_decode($form->servicem8, true);
              zippio_render_integration_status_icon(
                is_array($settings) ? $settings : null,
                'ServiceM8',
                [],
                true,
              );
              ?>
            </td>
            <td><?php echo esc_html(date('Y/m/d', strtotime($form->created_at)).' at '.date('h:i a', strtotime($form->created_at))); ?></td>
            <td>
              <a href="<?php echo esc_url(admin_url('admin.php?page=zippio-edit&id='.$form->id)); ?>">Edit</a> |
              <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;">
                <?php wp_nonce_field('zippio_delete_form'); ?>
                <input type="hidden" name="action" value="zippio_delete_form">
                <input type="hidden" name="form_id" value="<?php echo esc_attr($form->id); ?>">
                <button type="submit" class="button-link delete" onclick="return confirm('Are you sure you want to delete form <?php echo esc_js($form->name); ?>?')">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="7">No forms found. <a href="<?php echo esc_url(admin_url('admin.php?page=zippio-new')); ?>">Create your first form</a></td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>