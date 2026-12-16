<?php

declare(strict_types=1);

namespace Zippio\Tests;

use RuntimeException;

/**
 * Admin form save validation for email templates (Q5).
 *
 * @covers \Zippio_Form_Service::prepare_form_record_from_post
 */
final class AdminFormSaveValidationTest extends TestCase {
  private \Zippio_Form_Service $form_service;

  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    require_once dirname(__DIR__).'/includes/class-form-service.php';

    zippio_test_reset_transients();
    $GLOBALS['zippio_test_current_user_id'] = 1;
    $_POST = [];

    $this->form_service = new \Zippio_Form_Service();
  }

  protected function tearDown(): void {
    zippio_test_reset_transients();
    unset($GLOBALS['zippio_test_current_user_id'], $_POST);

    parent::tearDown();
  }

  private function seed_valid_form_post(): void {
    zippio_test_set_option('admin_email', 'admin@example.com');
    $_POST['name'] = 'Contact Form';
    $_POST['fields'] = wp_json_encode([
      [
        'type' => 'text',
        'label' => 'Name',
        'variable' => 'name',
      ],
    ]) ?? '[]';
    $_POST['servicem8'] = ['enabled' => '0'];
  }

  /**
   * @return array{name: string, fields: string, email: string, customer_email: string, servicem8: string}
   */
  private function invoke_prepare_form_record(string $error_page = 'zippio-new', int $form_id = 0): array {
    /** @var array{name: string, fields: string, email: string, customer_email: string, servicem8: string} */
    return $this->form_service->prepare_form_record_from_post($error_page, $form_id);
  }

  private function expect_validation_redirect(callable $callback, string $expected_message): void {
    try {
      $callback();
      $this->fail('Expected validation redirect.');
    } catch (RuntimeException $exception) {
      $this->assertStringContainsString('wp_redirect called in unit test:', $exception->getMessage());
      $this->assertStringContainsString('error=validation', $exception->getMessage());
    }

    $this->assertSame(
      $expected_message,
      get_transient('zippio_form_validation_error_1'),
    );
  }

  public function test_prepare_form_record_rejects_email_enabled_without_subject(): void {
    $this->seed_valid_form_post();
    $_POST['email'] = [
      'enabled' => '1',
      'message' => 'Hello [name]',
    ];
    $_POST['customer_email'] = ['enabled' => '0'];

    $this->expect_validation_redirect(
      fn (): array => $this->invoke_prepare_form_record(),
      'Email notification requires both subject and message when enabled.',
    );
  }

  public function test_prepare_form_record_rejects_email_enabled_without_message(): void {
    $this->seed_valid_form_post();
    $_POST['email'] = [
      'enabled' => '1',
      'subject' => 'Submission from [name]',
    ];
    $_POST['customer_email'] = ['enabled' => '0'];

    $this->expect_validation_redirect(
      fn (): array => $this->invoke_prepare_form_record(),
      'Email notification requires both subject and message when enabled.',
    );
  }

  public function test_prepare_form_record_rejects_customer_email_enabled_without_subject(): void {
    $this->seed_valid_form_post();
    $_POST['email'] = ['enabled' => '0'];
    $_POST['customer_email'] = [
      'enabled' => '1',
      'message' => 'Thanks [name]',
    ];

    $this->expect_validation_redirect(
      fn (): array => $this->invoke_prepare_form_record(),
      'Customer email requires both subject and message when enabled.',
    );
  }

  public function test_prepare_form_record_rejects_customer_email_enabled_without_message(): void {
    $this->seed_valid_form_post();
    $_POST['email'] = ['enabled' => '0'];
    $_POST['customer_email'] = [
      'enabled' => '1',
      'subject' => 'Thanks [name]',
    ];

    $this->expect_validation_redirect(
      fn (): array => $this->invoke_prepare_form_record(),
      'Customer email requires both subject and message when enabled.',
    );
  }

  public function test_prepare_form_record_accepts_email_enabled_with_subject_and_message(): void {
    $this->seed_valid_form_post();
    $_POST['email'] = [
      'enabled' => '1',
      'subject' => 'Submission from [name]',
      'message' => 'Hello [name]',
    ];
    $_POST['customer_email'] = ['enabled' => '0'];

    $record = $this->invoke_prepare_form_record();

    $email = json_decode($record['email'], true);
    $this->assertIsArray($email);
    $this->assertTrue($email['enabled']);
    $this->assertSame('Submission from [name]', $email['subject']);
    $this->assertSame('Hello [name]', $email['message']);
  }

  public function test_prepare_form_record_rejects_email_enabled_with_invalid_recipient_list(): void {
    $this->seed_valid_form_post();
    $_POST['email'] = [
      'enabled' => '1',
      'subject' => 'Submission',
      'message' => 'Hello',
      'to' => 'valid@example.com, not-an-email',
    ];
    $_POST['customer_email'] = ['enabled' => '0'];

    $this->expect_validation_redirect(
      fn (): array => $this->invoke_prepare_form_record(),
      'Email notification has an invalid recipient address.',
    );
  }

  public function test_prepare_form_record_rejects_email_enabled_without_resolved_recipients(): void {
    $this->seed_valid_form_post();
    zippio_test_set_option('admin_email', 'not-valid');
    zippio_test_set_option('zippio_email_settings', ['to' => '']);
    $_POST['email'] = [
      'enabled' => '1',
      'subject' => 'Submission',
      'message' => 'Hello',
      'to' => '',
    ];
    $_POST['customer_email'] = ['enabled' => '0'];

    $this->expect_validation_redirect(
      fn (): array => $this->invoke_prepare_form_record(),
      'Email notification requires at least one valid recipient when enabled.',
    );
  }

  public function test_prepare_form_record_persists_form_recipient_override(): void {
    $this->seed_valid_form_post();
    $_POST['email'] = [
      'enabled' => '1',
      'subject' => 'Submission',
      'message' => 'Hello',
      'to' => 'override@example.com',
    ];
    $_POST['customer_email'] = ['enabled' => '0'];

    $record = $this->invoke_prepare_form_record();
    $email = json_decode($record['email'], true);
    $this->assertIsArray($email);
    $this->assertSame('override@example.com', $email['to']);
  }

  public function test_prepare_form_record_allows_disabled_email_without_subject_or_message(): void {
    $this->seed_valid_form_post();
    $_POST['email'] = ['enabled' => '0'];
    $_POST['customer_email'] = ['enabled' => '0'];

    $record = $this->invoke_prepare_form_record();

    $email = json_decode($record['email'], true);
    $this->assertIsArray($email);
    $this->assertFalse($email['enabled']);
    $this->assertSame('', $email['subject']);
    $this->assertSame('', $email['message']);
  }
}
