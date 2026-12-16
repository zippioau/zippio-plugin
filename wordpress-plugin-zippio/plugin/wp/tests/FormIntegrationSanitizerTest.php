<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @covers ::zippio_sanitize_email_integration
 * @covers ::zippio_sanitize_servicem8_integration
 * @covers ::zippio_get_form_editor_data
 * @covers ::zippio_json_encode_for_script
 */
final class FormIntegrationSanitizerTest extends TestCase {
  public function test_sanitize_email_integration_strips_markup(): void {
    $result = zippio_sanitize_email_integration([
      'enabled' => '1',
      'subject' => '<script>alert(1)</script>',
      'message' => '<img src=x onerror=alert(1)>',
    ]);

    $this->assertTrue($result['enabled']);
    $this->assertSame('alert(1)', $result['subject']);
    $this->assertSame('', $result['message']);
    $this->assertSame('', $result['to']);
  }

  public function test_sanitize_email_integration_normalizes_recipient_to_list(): void {
    $result = zippio_sanitize_email_integration([
      'to' => 'b@example.com, a@example.com , b@example.com',
    ]);

    $this->assertSame('b@example.com, a@example.com', $result['to']);
  }

  public function test_wizard_preservation_includes_email_to_when_email_tab_inactive(): void {
    ob_start();
    zippio_render_wizard_form_preservation_fields([
      'name' => 'Form',
      'fields' => [],
      'email' => [
        'enabled' => true,
        'subject' => 'Subject',
        'message' => 'Message',
        'to' => 'form@example.com',
      ],
    ], 'customer_email');
    $html = (string) ob_get_clean();

    $this->assertStringContainsString('name="email[to]"', $html);
    $this->assertStringContainsString('form@example.com', $html);
  }

  public function test_sanitize_servicem8_integration_strips_markup_and_invalid_uuid(): void {
    $result = zippio_sanitize_servicem8_integration([
      'enabled' => true,
      'staff_uuid' => 'not-a-uuid',
      'job_category_uuid' => 'A1B2C3D4-E5F6-7890-ABCD-EF1234567890',
      'job_address' => '<script>alert(1)</script>',
      'job_description' => 'Line one<script>alert(1)</script>',
      'job_contact_email' => ' [email] ',
    ]);

    $this->assertTrue($result['enabled']);
    $this->assertSame('', $result['staff_uuid']);
    $this->assertSame('a1b2c3d4-e5f6-7890-abcd-ef1234567890', $result['job_category_uuid']);
    $this->assertSame('alert(1)', $result['job_address']);
    $this->assertSame('Line onealert(1)', $result['job_description']);
    $this->assertSame('[email]', $result['job_contact_email']);
  }

  public function test_get_form_editor_data_sanitizes_integration_settings(): void {
    $form = (object) [
      'name' => '</script><script>alert(1)</script>',
      'fields' => wp_json_encode([['type' => 'text', 'label' => 'Name', 'variable' => 'name']]),
      'email' => wp_json_encode([
        'enabled' => true,
        'subject' => '<script>x</script>',
        'message' => 'Hello',
      ]),
      'customer_email' => wp_json_encode([]),
      'servicem8' => wp_json_encode([
        'enabled' => true,
        'job_address' => '<img onerror=alert(1)>',
      ]),
    ];

    $data = zippio_get_form_editor_data($form);

    $this->assertSame('alert(1)', $data['name']);
    $this->assertSame('x', $data['email']['subject']);
    $this->assertSame('', $data['servicem8']['job_address']);
  }

  public function test_json_encode_for_script_hex_escapes_script_tags(): void {
    $encoded = zippio_json_encode_for_script(['value' => '</script><script>alert(1)</script>']);

    $this->assertStringNotContainsString('</script>', $encoded);
    $this->assertStringContainsString('\u003C', $encoded);
    $this->assertStringContainsString('script', $encoded);
  }
}
