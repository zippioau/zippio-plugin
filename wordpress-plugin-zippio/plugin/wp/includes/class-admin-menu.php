<?php

class Zippio_Admin_Menu {
  private static ?self $instance = null;

  private Zippio_Admin_Settings $settings;

  public function __construct(?Zippio_Admin_Settings $settings = null) {
    $this->settings = $settings ?? new Zippio_Admin_Settings();
    self::$instance = $this;

    add_action('admin_menu', [$this, 'register_menus']);
    add_action('admin_head', [$this, 'print_admin_menu_icon_styles']);
    add_action('admin_head', [$this, 'hide_edit_form_submenu_item']);
    add_action('admin_head', [$this, 'hide_setup_wizard_submenu_item']);
  }

  /**
   * Re-register Zippio admin menu after Freemius activation-mode override.
   *
   * Freemius override_menu_item() clears global $submenu entries and replaces the
   * top-level callback with the connect screen. Re-add submenus and restore callbacks.
   */
  public static function restore_admin_menu_after_freemius_override(): void {
    $menu = self::$instance;
    if ($menu === null) {
      return;
    }

    $menu->register_submenus();

    $parent_slug = Zippio_Admin_Access::PAGE_FORMS;
    $pages = [
      Zippio_Admin_Access::PAGE_FORMS => 'render_forms_page',
      Zippio_Admin_Access::PAGE_NEW_FORM => 'render_new_form_page',
      Zippio_Admin_Access::PAGE_EDIT_FORM => 'render_edit_form_page',
      Zippio_Admin_Access::PAGE_SETTINGS => 'render_settings_page',
      Zippio_Admin_Access::PAGE_DELIVERY_FAILURES => 'render_delivery_failures_page',
      Zippio_Admin_Access::PAGE_SETUP_WIZARD => 'render_setup_wizard_page',
    ];

    foreach ($pages as $page_slug => $method) {
      $hook = get_plugin_page_hookname($page_slug, $parent_slug);
      if (!is_string($hook) || $hook === '') {
        continue;
      }

      remove_all_actions($hook);
      add_action($hook, [$menu, $method]);
    }
  }

  public function register_menus(): void {
    add_menu_page(
      'Zippio',
      'Zippio',
      'manage_options',
      Zippio_Admin_Access::PAGE_FORMS,
      [$this, 'render_forms_page'],
      'none',
      30,
    );

    $this->register_submenus();
  }

  public function register_submenus(): void {
    add_submenu_page(
      Zippio_Admin_Access::PAGE_FORMS,
      'All Forms',
      'All Forms',
      'manage_options',
      Zippio_Admin_Access::PAGE_FORMS,
      [$this, 'render_forms_page'],
    );

    add_submenu_page(
      Zippio_Admin_Access::PAGE_FORMS,
      'Add Form',
      'Add Form',
      'manage_options',
      Zippio_Admin_Access::PAGE_NEW_FORM,
      [$this, 'render_new_form_page'],
    );

    add_submenu_page(
      Zippio_Admin_Access::PAGE_FORMS,
      'Edit Form',
      'Edit Form',
      'manage_options',
      Zippio_Admin_Access::PAGE_EDIT_FORM,
      [$this, 'render_edit_form_page'],
    );

    add_submenu_page(
      Zippio_Admin_Access::PAGE_FORMS,
      'Settings',
      'Settings',
      'manage_options',
      Zippio_Admin_Access::PAGE_SETTINGS,
      [$this, 'render_settings_page'],
    );

    add_submenu_page(
      Zippio_Admin_Access::PAGE_FORMS,
      __('Failed deliveries', 'zippio'),
      __('Failed deliveries', 'zippio'),
      'manage_options',
      Zippio_Admin_Access::PAGE_DELIVERY_FAILURES,
      [$this, 'render_delivery_failures_page'],
    );

    add_submenu_page(
      Zippio_Admin_Access::PAGE_FORMS,
      __('Setup', 'zippio'),
      __('Setup', 'zippio'),
      'manage_options',
      Zippio_Admin_Access::PAGE_SETUP_WIZARD,
      [$this, 'render_setup_wizard_page'],
    );
  }

  /**
   * Paint the top-level menu icon via CSS mask so it follows admin menu link colors (like dashicons).
   */
  public function print_admin_menu_icon_styles(): void {
    if (!current_user_can('manage_options')) {
      return;
    }

    $menu_id = '#adminmenu #toplevel_page_'.Zippio_Admin_Access::PAGE_FORMS;
    $mask = esc_attr(zippio_admin_menu_icon_mask_data_uri());

    echo '<style id="zippio-admin-menu-icon">';
    echo $menu_id.' .wp-menu-image{background:none!important;}';
    echo $menu_id.' .wp-menu-image br{display:none;}';
    echo $menu_id.' .wp-menu-image::before{';
    echo 'content:"";display:block;width:20px;height:20px;margin:0 auto;';
    echo 'font-size:0;line-height:0;';
    echo 'background:none;';
    echo 'background-color:currentColor;';
    echo '-webkit-mask:url("'.$mask.'") center/contain no-repeat;';
    echo 'mask:url("'.$mask.'") center/contain no-repeat;';
    echo 'color:#fff;';
    echo '}';
    echo $menu_id.'.wp-has-current-submenu .wp-menu-image::before,';
    echo $menu_id.'.current .wp-menu-image::before,';
    echo $menu_id.' a:hover .wp-menu-image::before,';
    echo $menu_id.' a:focus .wp-menu-image::before{';
    echo 'color:#fff;';
    echo '}';
    echo '</style>';
  }

  /**
   * Keep Edit Form registered in $submenu (required for admin.php access checks) but hide
   * the sidebar link — it has no form id and was a blank destination when clicked directly.
   */
  public function hide_edit_form_submenu_item(): void {
    $page = Zippio_Admin_Access::PAGE_EDIT_FORM;

    echo '<style id="zippio-hide-edit-form-submenu">';
    echo '#toplevel_page_'.esc_attr(Zippio_Admin_Access::PAGE_FORMS);
    echo ' .wp-submenu a[href*="page='.esc_attr($page).'"]{display:none!important;}';
    echo '</style>';
  }

  public function hide_setup_wizard_submenu_item(): void {
    $page = Zippio_Admin_Access::PAGE_SETUP_WIZARD;

    echo '<style id="zippio-hide-setup-wizard-submenu">';
    echo '#toplevel_page_'.esc_attr(Zippio_Admin_Access::PAGE_FORMS);
    echo ' .wp-submenu a[href*="page='.esc_attr($page).'"]{display:none!important;}';
    echo '</style>';
  }

  public function render_forms_page(): void {
    Zippio_Admin_Access::enforce_page_access(require_core_access: true);

    $forms = array_map(
      static fn(array $form): object => (object) $form,
      zippio_form_repository()->find_all()
    );

    include ZIPPIO_PLUGIN_DIR.'admin/forms-list.php';
  }

  public function render_new_form_page(): void {
    Zippio_Admin_Access::enforce_page_access(require_core_access: true);

    if (isset($_GET['saved']) && $_GET['saved'] === '1') {
      echo '<div class="notice notice-success"><p>Form saved successfully!</p></div>';
    }

    include ZIPPIO_PLUGIN_DIR.'admin/form-editor.php';
  }

  public function render_edit_form_page(): void {
    Zippio_Admin_Access::enforce_page_access(require_core_access: true);

    $formId = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if (isset($_GET['updated']) && $_GET['updated'] === '1') {
      echo '<div class="notice notice-success"><p>Form updated successfully!</p></div>';
    }

    $form_row = zippio_form_repository()->find_by_id($formId);

    if ($form_row === null) {
      wp_die('Form not found');
    }

    $form = (object) $form_row;

    include ZIPPIO_PLUGIN_DIR.'admin/form-editor.php';
  }

  public function render_delivery_failures_page(): void {
    (new Zippio_Submission_Delivery_Admin())->render_page();
  }

  public function render_settings_page(): void {
    Zippio_Admin_Access::enforce_page_access(require_core_access: false);

    if (isset($_GET['settings-updated']) && $_GET['settings-updated'] === 'true') {
      echo '<div class="notice notice-success"><p>Settings saved!</p></div>';
    }

    zippio_render_servicem8_oauth_notice();

    $view_data = $this->settings->get_view_data();
    extract($view_data, EXTR_SKIP);

    include ZIPPIO_PLUGIN_DIR.'admin/settings.php';
  }

  public function render_setup_wizard_page(): void {
    Zippio_Admin_Access::enforce_page_access(require_core_access: true);

    Zippio_Setup_Wizard::sync_wizard_step_from_request();
    Zippio_Setup_Wizard::maybe_redirect_missing_wizard_form();

    zippio_render_servicem8_oauth_notice();

    include ZIPPIO_PLUGIN_DIR.'admin/setup-wizard.php';
  }
}
