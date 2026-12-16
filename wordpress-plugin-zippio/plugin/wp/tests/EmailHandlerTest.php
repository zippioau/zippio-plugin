<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * Email template access guards (Q5).
 *
 * @covers \Zippio_Email_Handler::send_data
 * @covers \Zippio_Customer_Email_Handler::send_data
 */
final class EmailHandlerTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();

    zippio_test_reset_options();
    zippio_test_reset_wp_mail();

    zippio_test_set_option('zippio_email_settings', [
      'to' => 'admin@example.com',
    ]);
  }

  protected function tearDown(): void {
    zippio_test_reset_options();
    zippio_test_reset_wp_mail();

    parent::tearDown();
  }

  public function test_email_handler_accepts_missing_subject_and_message(): void {
    $handler = new \Zippio_Email_Handler();

    $result = $handler->send_data(
      ['name' => 'Jane Doe'],
      ['email' => ['enabled' => true]],
    );

    $this->assertTrue($result);

    $mail_calls = zippio_test_get_wp_mail_calls();
    $this->assertCount(1, $mail_calls);
    $this->assertSame('admin@example.com', $mail_calls[0]['to']);
    $this->assertSame('', $mail_calls[0]['subject']);
    $this->assertSame('', $mail_calls[0]['message']);
  }

  public function test_email_handler_uses_form_recipient_override(): void {
    $handler = new \Zippio_Email_Handler();

    $handler->send_data(
      ['name' => 'Jane'],
      ['email' => ['enabled' => true, 'to' => 'form@example.com, other@example.com']],
    );

    $this->assertSame(
      'form@example.com, other@example.com',
      zippio_test_get_wp_mail_calls()[0]['to'],
    );
  }

  public function test_email_handler_falls_back_to_global_recipients(): void {
    zippio_test_set_option('zippio_email_settings', [
      'to' => 'global@example.com, second@example.com',
    ]);
    $handler = new \Zippio_Email_Handler();

    $handler->send_data(
      ['name' => 'Jane'],
      ['email' => ['enabled' => true]],
    );

    $this->assertSame(
      'global@example.com, second@example.com',
      zippio_test_get_wp_mail_calls()[0]['to'],
    );
  }

  public function test_email_handler_falls_back_to_admin_email_when_global_empty(): void {
    zippio_test_set_option('zippio_email_settings', ['to' => '']);
    zippio_test_set_option('admin_email', 'wp-admin@example.com');
    $handler = new \Zippio_Email_Handler();

    $handler->send_data(
      ['name' => 'Jane'],
      ['email' => ['enabled' => true, 'subject' => 'Hi']],
    );

    $this->assertSame('wp-admin@example.com', zippio_test_get_wp_mail_calls()[0]['to']);
  }

  public function test_customer_email_handler_accepts_missing_subject_and_message(): void {
    $handler = new \Zippio_Customer_Email_Handler();

    $result = $handler->send_data(
      ['email' => 'customer@example.com'],
      [
        'fields' => wp_json_encode([
          [
            'type' => 'email',
            'variable' => 'email',
            'label' => 'Email',
          ],
        ]) ?? '[]',
        'customer_email' => ['enabled' => true],
      ],
    );

    $this->assertTrue($result);

    $mail_calls = zippio_test_get_wp_mail_calls();
    $this->assertCount(1, $mail_calls);
    $this->assertSame('customer@example.com', $mail_calls[0]['to']);
    $this->assertSame('', $mail_calls[0]['subject']);
    $this->assertSame('', $mail_calls[0]['message']);
  }
}
