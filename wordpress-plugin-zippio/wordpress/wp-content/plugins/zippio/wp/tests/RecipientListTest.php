<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @coversNothing
 */
final class RecipientListTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_options();
  }

  protected function tearDown(): void {
    zippio_test_reset_options();
    parent::tearDown();
  }

  public function test_parse_recipient_list_trims_and_skips_empty_segments(): void {
    $this->assertSame(
      ['a@example.com', 'b@example.com'],
      zippio_parse_recipient_list(' a@example.com , , b@example.com ')
    );
  }

  public function test_parse_recipient_list_drops_invalid_segments_leniently(): void {
    $this->assertSame(
      ['good@example.com'],
      zippio_parse_recipient_list('good@example.com, not-an-email')
    );
  }

  public function test_parse_recipient_list_rejects_header_injection(): void {
    $this->assertSame(
      [],
      zippio_parse_recipient_list("evil@example.com\r\nBcc: other@example.com")
    );
  }

  public function test_normalize_recipient_list_string_dedupes_case_insensitively(): void {
    $this->assertSame(
      'A@example.com, B@example.com',
      zippio_normalize_recipient_list_string('A@example.com, a@example.com, B@example.com')
    );
  }

  public function test_recipient_list_is_strictly_valid_accepts_empty_raw(): void {
    $this->assertTrue(zippio_recipient_list_is_strictly_valid(''));
    $this->assertTrue(zippio_recipient_list_is_strictly_valid('  ,  '));
  }

  public function test_recipient_list_is_strictly_valid_rejects_invalid_non_empty_segment(): void {
    $this->assertFalse(zippio_recipient_list_is_strictly_valid('valid@example.com, bad-token'));
    $this->assertFalse(zippio_recipient_list_is_strictly_valid('only-invalid'));
  }

  public function test_recipient_list_is_strictly_valid_accepts_all_valid_segments(): void {
    $this->assertTrue(zippio_recipient_list_is_strictly_valid('a@example.com, b@example.com'));
  }

  public function test_recipient_list_is_strictly_valid_rejects_sanitized_rewrite(): void {
    $this->assertFalse(zippio_recipient_list_is_strictly_valid('foo bar@example.com'));
  }

  public function test_parse_recipient_list_skips_segments_that_would_be_rewritten(): void {
    $this->assertSame(
      ['good@example.com'],
      zippio_parse_recipient_list('good@example.com, foo bar@example.com')
    );
  }

  public function test_resolve_admin_recipient_emails_uses_form_override(): void {
    $form = ['email' => ['to' => 'form@example.com']];
    $global = ['to' => 'global@example.com'];

    $this->assertSame(['form@example.com'], zippio_resolve_admin_recipient_emails($form, $global));
  }

  public function test_resolve_admin_recipient_emails_falls_back_to_global(): void {
    $form = ['email' => ['to' => '']];
    $global = ['to' => 'global@example.com, other@example.com'];

    $this->assertSame(
      ['global@example.com', 'other@example.com'],
      zippio_resolve_admin_recipient_emails($form, $global)
    );
  }

  public function test_resolve_admin_recipient_emails_falls_back_to_admin_email(): void {
    zippio_test_set_option('admin_email', 'wp-admin@example.com');
    $form = ['email' => []];
    $global = ['to' => ''];

    $this->assertSame(['wp-admin@example.com'], zippio_resolve_admin_recipient_emails($form, $global));
  }

  public function test_resolve_admin_recipient_emails_legacy_form_without_to_key(): void {
    zippio_test_set_option('admin_email', 'wp-admin@example.com');
    $form = ['email' => ['enabled' => true, 'subject' => 'Hi']];
    $global = ['to' => 'global@example.com'];

    $this->assertSame(['global@example.com'], zippio_resolve_admin_recipient_emails($form, $global));
  }
}