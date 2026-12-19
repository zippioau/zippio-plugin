<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Submission delivery failure notices on Zippio admin screens.
 *
 * Plugin-owned pages render the notice inline via zippio_render_submission_delivery_notice().
 */
class Zippio_Submission_Delivery_Admin_Notices {
  public function __construct() {
    add_action('admin_notices', [$this, 'display_submission_delivery_notices']);
  }

  public function display_submission_delivery_notices(): void {
    if (!current_user_can('manage_options')) {
      return;
    }

    $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash((string) $_GET['page'])) : '';
    if ($page === '' || !str_starts_with($page, 'zippio')) {
      return;
    }

    if (in_array($page, zippio_admin_pages_with_inline_submission_delivery_notice(), true)) {
      return;
    }

    zippio_render_submission_delivery_notice();
  }
}