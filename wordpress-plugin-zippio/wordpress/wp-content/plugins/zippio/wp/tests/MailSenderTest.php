<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Mail_Sender;

/**
 * @covers \Zippio_Mail_Sender
 */
final class MailSenderTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_options();
    zippio_test_reset_wp_mail();
  }

  protected function tearDown(): void {
    zippio_test_reset_options();
    zippio_test_reset_wp_mail();
    parent::tearDown();
  }

  public function test_send_templated_mail_passes_comma_separated_to_unchanged(): void {
    $sender = new Zippio_Mail_Sender();
    $to = 'one@example.com, two@example.com';

    $this->assertTrue($sender->send_templated_mail(
      $to,
      'Subject',
      'Body',
      [],
      [],
      [],
    ));

    $this->assertSame($to, zippio_test_get_wp_mail_calls()[0]['to']);
  }

  public function test_send_templated_mail_substitutes_placeholders_and_from_header(): void {
    $sender = new Zippio_Mail_Sender();
    $settings = [
      'from' => 'noreply@example.com',
      'fromName' => 'Zippio',
    ];

    $this->assertTrue($sender->send_templated_mail(
      'recipient@example.com',
      'Hello [first]',
      'Message for [first] [last]',
      ['first' => 'Jane', 'last' => 'Doe'],
      [],
      $settings,
    ));

    $mail_calls = zippio_test_get_wp_mail_calls();
    $this->assertCount(1, $mail_calls);
    $this->assertSame('recipient@example.com', $mail_calls[0]['to']);
    $this->assertSame('Hello Jane', $mail_calls[0]['subject']);
    $this->assertSame('Message for Jane Doe', $mail_calls[0]['message']);
    $this->assertSame(['From: Zippio <noreply@example.com>'], $mail_calls[0]['headers']);
  }

  public function test_send_templated_mail_configures_smtp_via_phpmailer_closure(): void {
    $encrypted_password = \Zippio_Secrets::encrypt('smtp-secret');
    $sender = new Zippio_Mail_Sender();

    $this->assertTrue($sender->send_templated_mail(
      'recipient@example.com',
      'Subject',
      'Body',
      [],
      [],
      [
        'use_smtp' => true,
        'smtp_host' => 'smtp.example.com',
        'smtp_port' => 587,
        'smtp_username' => 'smtp-user',
        'smtp_password' => $encrypted_password,
        'smtp_encryption' => 'tls',
      ],
    ));

    $phpmailer = zippio_test_get_last_phpmailer();
    $this->assertNotNull($phpmailer);
    $this->assertTrue($phpmailer->smtp_enabled);
    $this->assertSame('smtp.example.com', $phpmailer->Host);
    $this->assertTrue($phpmailer->SMTPAuth);
    $this->assertSame(587, $phpmailer->Port);
    $this->assertSame('smtp-user', $phpmailer->Username);
    $this->assertSame('smtp-secret', $phpmailer->Password);
    $this->assertSame('tls', $phpmailer->SMTPSecure);
  }

  public function test_send_templated_mail_adds_attachments_via_phpmailer_closure(): void {
    $path = tempnam(sys_get_temp_dir(), 'zippio_mail_');
    $this->assertNotFalse($path);
    file_put_contents($path, 'attachment body');

    $sender = new Zippio_Mail_Sender();

    $this->assertTrue($sender->send_templated_mail(
      'recipient@example.com',
      'Subject',
      'Body',
      [],
      [['path' => $path, 'name' => 'report.pdf']],
    ));

    $phpmailer = zippio_test_get_last_phpmailer();
    $this->assertNotNull($phpmailer);
    $this->assertSame([['path' => $path, 'name' => 'report.pdf']], $phpmailer->attachments);
  }

  public function test_send_templated_mail_removes_phpmailer_hook_after_send(): void {
    $sender = new Zippio_Mail_Sender();

    $this->assertTrue($sender->send_templated_mail(
      'recipient@example.com',
      'Subject',
      'Body',
      [],
      [],
      ['use_smtp' => true, 'smtp_host' => 'smtp.example.com'],
    ));

    $hooks = $GLOBALS['zippio_test_action_hooks']['phpmailer_init'] ?? [];
    $registered_callbacks = [];
    foreach ($hooks as $priority_callbacks) {
      $registered_callbacks = array_merge($registered_callbacks, array_values($priority_callbacks));
    }

    $this->assertSame([], $registered_callbacks);
  }

  public function test_send_templated_mail_skips_smtp_when_host_empty(): void {
    $sender = new Zippio_Mail_Sender();

    $this->assertTrue($sender->send_templated_mail(
      'recipient@example.com',
      'Subject',
      'Body',
      [],
      [],
      ['use_smtp' => true, 'smtp_host' => ''],
    ));

    $phpmailer = zippio_test_get_last_phpmailer();
    $this->assertNotNull($phpmailer);
    $this->assertFalse($phpmailer->smtp_enabled);
  }
}
