<?php

defined('ABSPATH') || exit;

/**
 * License-related admin notices on Zippio admin screens.
 *
 * Notice content and severity come from Zippio_License::get_admin_notice();
 * account/renew links use Zippio_License::get_account_url().
 *
 * Plugin-owned pages render the notice inline via zippio_render_license_notice().
 */
class Zippio_Admin_Notices {
  public function __construct() {
    add_action('admin_notices', [$this, 'display_license_notices']);
  }

  public function display_license_notices(): void {
    if (!current_user_can('manage_options')) {
      return;
    }

    $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash((string) $_GET['page'])) : '';
    if ($page === '' || !str_starts_with($page, 'zippio')) {
      return;
    }

    if (in_array($page, zippio_admin_pages_with_inline_license_notice(), true)) {
      return;
    }

    zippio_render_license_notice();
  }
}
