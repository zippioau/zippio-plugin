<?php

class Zippio_Form_Service {
  /**
   * @return array{name: string, fields: string, email: string, customer_email: string, servicem8: string, appearance: string}
   */
  public function prepare_form_record_from_post(string $error_page, int $form_id = 0): array {
    $fields_result = $this->validate_form_fields();
    if (!$fields_result['valid']) {
      $this->redirect_with_validation_error($fields_result['error'], $error_page, $form_id);
    }

    $integrations = [];
    foreach (['email', 'customer_email', 'servicem8'] as $key) {
      $raw_data = isset($_POST[$key]) && is_array($_POST[$key]) ? $_POST[$key] : [];
      $raw_data = map_deep($raw_data, 'wp_unslash');

      if ($key === 'servicem8') {
        $data = zippio_sanitize_servicem8_integration($raw_data);
      } else {
        $data = zippio_sanitize_email_integration($raw_data);

        if (!empty($data['enabled']) && ($data['subject'] === '' || $data['message'] === '')) {
          $label = $key === 'email' ? 'Email notification' : 'Customer email';
          $this->redirect_with_validation_error(
            $label.' requires both subject and message when enabled.',
            $error_page,
            $form_id
          );
        }

        if ($key === 'email' && !empty($data['enabled'])) {
          $to_raw = (string) ($raw_data['to'] ?? '');
          if ($to_raw !== '' && !zippio_recipient_list_is_strictly_valid($to_raw)) {
            $this->redirect_with_validation_error(
              'Email notification has an invalid recipient address.',
              $error_page,
              $form_id
            );
          }

          $email_settings = get_option('zippio_email_settings', []);
          if (!is_array($email_settings)) {
            $email_settings = [];
          }

          if (zippio_resolve_admin_recipient_emails(['email' => $data], $email_settings) === []) {
            $this->redirect_with_validation_error(
              'Email notification requires at least one valid recipient when enabled.',
              $error_page,
              $form_id
            );
          }
        }
      }

      $integrations[$key] = wp_json_encode($data);
    }

    return [
      'name' => isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '',
      'fields' => $fields_result['fields'],
      'email' => $integrations['email'],
      'customer_email' => $integrations['customer_email'],
      'servicem8' => $integrations['servicem8'],
      'appearance' => $this->prepare_appearance_from_post($form_id),
    ];
  }

  /**
   * @param array{name: string, fields: string, email: string, customer_email: string, servicem8: string, appearance: string} $record
   */
  public function persist_form(?int $form_id, array $record) {
    $repository = zippio_form_repository();

    if ($form_id === null) {
      return $repository->insert($record);
    }

    return $repository->update($form_id, $record);
  }

  private function prepare_appearance_from_post(int $form_id): string {
    $parsed = zippio_parse_form_appearance_from_post($form_id);
    if ($parsed !== null) {
      return wp_json_encode($parsed) ?: '';
    }

    if ($form_id === 0) {
      return wp_json_encode(zippio_get_global_form_appearance_defaults()) ?: '';
    }

    $form = zippio_form_repository()->find_by_id($form_id);
    if ($form !== null && array_key_exists('appearance', $form)) {
      return (string) ($form['appearance'] ?? '');
    }

    return '';
  }

  /**
   * @return array{valid: bool, fields?: string, error?: string}
   */
  private function validate_form_fields(): array {
    $fields_json = isset($_POST['fields']) ? wp_unslash($_POST['fields']) : '[]';
    $validator = new Zippio_Form_Validator();

    return $validator->validate_and_sanitize($fields_json);
  }

  private function redirect_with_validation_error(string $message, string $page, int $formId = 0): void {
    set_transient(
      'zippio_form_validation_error_'.get_current_user_id(),
      $message,
      MINUTE_IN_SECONDS
    );

    $url = admin_url('admin.php?page='.$page);
    if ($formId > 0) {
      $url = add_query_arg('id', $formId, $url);
    }

    if (Zippio_Setup_Wizard::is_post_wizard_context()) {
      wp_redirect(
        add_query_arg(
          'error',
          'validation',
          Zippio_Setup_Wizard::get_admin_url(Zippio_Setup_Wizard::get_current_step()),
        ),
      );
      exit;
    }

    wp_redirect(add_query_arg('error', 'validation', $url));
    exit;
  }
}
