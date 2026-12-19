<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * ServiceM8 OAuth reconnect notices on Zippio admin screens.
 *
 * Plugin-owned pages render the notice inline via zippio_render_servicem8_notice().
 */
class Zippio_ServiceM8_Admin_Notices {
  public function __construct() {
    add_action('admin_notices', [$this, 'display_servicem8_notices']);
  }

  public function display_servicem8_notices(): void {
    if (!current_user_can('manage_options')) {
      return;
    }

    $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash((string) $_GET['page'])) : '';
    if ($page === '' || !str_starts_with($page, 'zippio')) {
      return;
    }

    if (in_array($page, zippio_admin_pages_with_inline_servicem8_notice(), true)) {
      return;
    }

    zippio_render_servicem8_notice();
  }
}
