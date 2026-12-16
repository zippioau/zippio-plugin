<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

class Zippio_Email_Handler implements Zippio_Delivery_Channel {
  public function send_data(array $data, array $form): bool {
    $email_settings = get_option('zippio_email_settings', []);
    if (!is_array($email_settings)) {
      $email_settings = [];
    }

    $resolved = zippio_resolve_admin_recipient_emails($form, $email_settings);
    $to = implode(', ', $resolved);
    if ($to === '') {
      $to = (string) get_option('admin_email');
    }

    $mail_sender = new Zippio_Mail_Sender();

    return $mail_sender->send_templated_mail(
      $to,
      (string) ($form['email']['subject'] ?? ''),
      (string) ($form['email']['message'] ?? ''),
      $data,
      !empty($data['files']) ? $data['files'] : [],
      $email_settings
    );
  }
}
