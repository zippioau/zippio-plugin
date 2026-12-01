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
    $this->assertSame('', $mail_calls[0]['subject']);
    $this->assertSame('', $mail_calls[0]['message']);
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
