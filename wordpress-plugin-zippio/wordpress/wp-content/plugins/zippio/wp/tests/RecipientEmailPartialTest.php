<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * Recipient email(s) UI partial contract (SC7).
 *
 * @coversNothing
 */
final class RecipientEmailPartialTest extends TestCase {
  public function test_email_delivery_partial_uses_recipient_emails_label_and_text_input(): void {
    $source = (string) file_get_contents(
      dirname(__DIR__).'/admin/partials/settings/email-delivery.php'
    );

    $this->assertStringContainsString('Recipient email(s)', $source);
    $this->assertStringContainsString('name="zippio_email_settings[to]"', $source);
    $this->assertStringContainsString('type="text"', $source);
    $this->assertStringNotContainsString('type="email" name="zippio_email_settings[to]"', $source);
  }

  public function test_tab_email_partial_uses_recipient_emails_label_and_text_input(): void {
    $source = (string) file_get_contents(
      dirname(__DIR__).'/admin/partials/form-editor/tab-email.php'
    );

    $this->assertStringContainsString('Recipient email(s)', $source);
    $this->assertStringContainsString('name="email[to]"', $source);
    $this->assertStringContainsString('type="text"', $source);
    $this->assertStringNotContainsString('type="email" id="email_to"', $source);
  }
}