<?php

defined('ABSPATH') || exit;

class Zippio_Mail_Sender {
  private const PHPMAILER_HOOK_PRIORITY = 9999;

  /**
   * Send an email with template placeholders substituted from form data.
   *
   * @param string               $to               Recipient address.
   * @param string               $subject_template Subject template with [variable] placeholders.
   * @param string               $message_template Message template with [variable] placeholders.
   * @param array<string, mixed> $data             Form submission data.
   * @param array<int, array{path: string, name: string}> $attachments File attachments.
   * @param array<string, mixed>|null $settings      Email settings; defaults to plugin option.
   */
  public function send_templated_mail(
    string $to,
    string $subject_template,
    string $message_template,
    array $data,
    array $attachments = [],
    ?array $settings = null
  ): bool {
    $settings = $settings ?? get_option('zippio_email_settings', []);

    $subject_substitutions = Zippio_Template_Sanitizer::build_substitutions($data, 'subject');
    $message_substitutions = Zippio_Template_Sanitizer::build_substitutions($data, 'message');
    $subject = str_replace(
      $subject_substitutions['search'],
      $subject_substitutions['replace'],
      $subject_template
    );
    $message = str_replace(
      $message_substitutions['search'],
      $message_substitutions['replace'],
      $message_template
    );

    $headers = $this->build_from_headers($settings);

    $configure_phpmailer = function ($phpmailer) use ($settings, $attachments): void {
      if (!empty($attachments)) {
        foreach ($attachments as $attachment) {
          $phpmailer->addAttachment($attachment['path'], $attachment['name']);
        }
      }

      if (empty($settings['use_smtp'])) {
        return;
      }

      $smtp_host = (string) ($settings['smtp_host'] ?? '');

      if ($smtp_host === '') {
        return;
      }

      $phpmailer->isSMTP();
      $phpmailer->Host = $smtp_host;
      $phpmailer->SMTPAuth = true;
      $phpmailer->Port = (int) ($settings['smtp_port'] ?? 465);
      $phpmailer->Username = (string) ($settings['smtp_username'] ?? '');
      $phpmailer->Password = Zippio_Secrets::decrypt((string) ($settings['smtp_password'] ?? ''));
      $phpmailer->SMTPSecure = (string) ($settings['smtp_encryption'] ?? 'ssl');
    };

    add_action('phpmailer_init', $configure_phpmailer, self::PHPMAILER_HOOK_PRIORITY);

    try {
      return wp_mail($to, $subject, $message, $headers);
    } finally {
      remove_action('phpmailer_init', $configure_phpmailer, self::PHPMAILER_HOOK_PRIORITY);
    }
  }

  /**
   * @param array<string, mixed> $settings
   * @return string[]
   */
  private function build_from_headers(array $settings): array {
    $from = $settings['from'] ?? null;
    $fromName = $settings['fromName'] ?? null;

    if (!$from) {
      return [];
    }

    if ($fromName) {
      return ['From: '.$fromName.' <'.$from.'>'];
    }

    return ['From: '.$from];
  }
}
