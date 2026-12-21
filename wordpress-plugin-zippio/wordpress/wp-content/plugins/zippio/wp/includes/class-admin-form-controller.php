<?php

class Zippio_Admin_Form_Controller {
  private Zippio_Form_Service $form_service;

  public function __construct(?Zippio_Form_Service $form_service = null) {
    $this->form_service = $form_service ?? new Zippio_Form_Service();

    add_action('admin_post_zippio_save_form', [$this, 'handle_save_form']);
    add_action('admin_post_zippio_update_form', [$this, 'handle_update_form']);
    add_action('admin_post_zippio_delete_form', [$this, 'handle_delete_form']);
  }

  public function handle_save_form(): void {
    $this->require_manage_options();
    $this->require_core_license_access();
    $this->verify_nonce('zippio_save_form');

    $wizard_context = Zippio_Setup_Wizard::is_post_wizard_context();
    $error_page = $wizard_context
      ? Zippio_Admin_Access::PAGE_SETUP_WIZARD
      : 'zippio-new';

    $record = $this->form_service->prepare_form_record_from_post($error_page);
    $result = $this->form_service->persist_form(null, $record);

    if ($result !== false) {
      $saved_form_id = is_int($result) ? $result : (int) $result;
      zippio_maybe_sync_wizard_form_appearance_defaults($record['appearance']);
      $this->redirect_after_form_save(
        success: true,
        form_id: $saved_form_id,
        default_url: admin_url('admin.php?page=zippio&saved=1'),
        wizard_query_args: ['saved' => '1'],
      );

      return;
    }

    $this->redirect_after_form_save(
      success: false,
      form_id: 0,
      default_url: admin_url('admin.php?page=zippio-new&error=1'),
      wizard_query_args: ['error' => '1'],
    );
  }

  public function handle_update_form(): void {
    $this->require_manage_options();
    $this->require_core_license_access();
    $this->verify_nonce('zippio_update_form');

    $formId = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;
    if ($formId <= 0) {
      $this->redirect_after_form_save(
        success: false,
        form_id: 0,
        default_url: admin_url('admin.php?page=zippio&error=1'),
        wizard_query_args: ['error' => '1'],
      );

      return;
    }

    $wizard_context = Zippio_Setup_Wizard::is_post_wizard_context();
    $error_page = $wizard_context
      ? Zippio_Admin_Access::PAGE_SETUP_WIZARD
      : 'zippio-edit';

    $record = $this->form_service->prepare_form_record_from_post($error_page, $formId);
    $result = $this->form_service->persist_form($formId, $record);

    if ($result !== false) {
      zippio_maybe_sync_wizard_form_appearance_defaults($record['appearance']);
      $this->redirect_after_form_save(
        success: true,
        form_id: $formId,
        default_url: admin_url('admin.php?page=zippio&updated=1'),
        wizard_query_args: ['saved' => '1'],
      );

      return;
    }

    $this->redirect_after_form_save(
      success: false,
      form_id: $formId,
      default_url: admin_url('admin.php?page=zippio-edit&id='.$formId.'&error=1'),
      wizard_query_args: ['error' => '1'],
    );
  }

  public function handle_delete_form(): void {
    $this->require_manage_options();
    $this->require_core_license_access();
    $this->verify_nonce('zippio_delete_form');

    $formId = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;
    if ($formId <= 0) {
      wp_redirect(admin_url('admin.php?page=zippio&delete_error=1'));
      exit;
    }

    zippio_form_repository()->delete($formId);

    wp_redirect(admin_url('admin.php?page=zippio&deleted=1'));
    exit;
  }

  private function require_manage_options(): void {
    if (!current_user_can('manage_options')) {
      wp_die('You do not have sufficient permissions to access this page.');
    }
  }

  private function require_core_license_access(): void {
    if (!Zippio_License::can_access_core_features()) {
      wp_die('You must activate your license before managing forms.');
    }
  }

  private function verify_nonce(string $action): void {
    $nonce = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';
    if ($nonce === '' || !wp_verify_nonce($nonce, $action)) {
      wp_die('Security check failed');
    }
  }

  /**
   * @param array<string, string> $wizard_query_args
   */
  private function redirect_after_form_save(
    bool $success,
    int $form_id,
    string $default_url,
    array $wizard_query_args,
  ): void {
    if (!Zippio_Setup_Wizard::is_post_wizard_context()) {
      wp_redirect($default_url);
      exit;
    }

    $wizard_step_on_error = Zippio_Setup_Wizard_Constants::STEP_MIN + 1;

    if ($success && $form_id > 0) {
      if (Zippio_Setup_Wizard::is_platform_blocked()) {
        Zippio_Setup_Wizard::finish_wizard_navigation_from_redirect(
          Zippio_Setup_Wizard::get_admin_url(Zippio_Setup_Wizard::get_current_step()),
        );
      }

      $target_step = Zippio_Setup_Wizard::get_post_wizard_target_step();
      Zippio_Setup_Wizard::record_form_save_and_advance($form_id, $target_step);
      Zippio_Setup_Wizard::finish_wizard_navigation_from_redirect(
        Zippio_Setup_Wizard::get_admin_url_with_args($target_step, $wizard_query_args),
      );
    }

    Zippio_Setup_Wizard::finish_wizard_navigation_from_redirect(
      Zippio_Setup_Wizard::get_admin_url_with_args($wizard_step_on_error, $wizard_query_args),
    );
  }
}
