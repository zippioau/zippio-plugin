<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

class Zippio_Customer_Email_Handler implements Zippio_Delivery_Channel {
  public function send_data(array $data, array $form): bool {
    $email_settings = get_option('zippio_email_settings', []);

    $customer_email = null;
    $fields_json = isset($form['fields']) && is_string($form['fields']) ? $form['fields'] : '';
    $fields = json_decode($fields_json, true);
    if (isset($fields) && is_array($fields)) {
      foreach ($fields as $field) {
        if (isset($field['type']) && $field['type'] === 'email' && isset($field['variable'])) {
          $email_variable = $field['variable'];
          $raw_customer_email = isset($data[$email_variable]) ? $data[$email_variable] : null;
          $customer_email = is_string($raw_customer_email)
            ? Zippio_Template_Sanitizer::sanitize_recipient($raw_customer_email)
            : null;
          break;
        }
      }
    }

    if (!$customer_email) {
      zippio_log_error('customer_email_missing', 'customer email field missing');
      return false;
    }

    $mail_sender = new Zippio_Mail_Sender();

    return $mail_sender->send_templated_mail(
      $customer_email,
      (string) ($form['customer_email']['subject'] ?? ''),
      (string) ($form['customer_email']['message'] ?? ''),
      $data,
      !empty($data['files']) ? $data['files'] : [],
      $email_settings
    );
  }
}
