<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Template_Sanitizer;

/**
 * @covers \Zippio_Template_Sanitizer
 */
class TemplateSanitizerTest extends TestCase {
  public function test_substitute_replaces_variables(): void {
    $template = 'Hello [name], your email is [email].';
    $data = [
      'name' => 'Jane',
      'email' => 'jane@example.com',
    ];

    $result = Zippio_Template_Sanitizer::substitute($data, $template, 'subject');

    $this->assertSame('Hello Jane, your email is jane@example.com.', $result);
  }

  public function test_substitute_leaves_missing_variables_unchanged(): void {
    $template = 'Hello [name], ref [missing].';

    $result = Zippio_Template_Sanitizer::substitute(['name' => 'Jane'], $template, 'subject');

    $this->assertSame('Hello Jane, ref [missing].', $result);
  }

  public function test_substitute_escapes_html_in_message_context(): void {
    $template = 'Body: [message]';
    $data = ['message' => '<script>alert(1)</script>'];

    $result = Zippio_Template_Sanitizer::substitute($data, $template, 'message');

    $this->assertSame('Body: alert(1)', $result);
  }

  public function test_substitute_preserves_raw_values_in_servicem8_context(): void {
    $template = 'Note: [note]';
    $data = ['note' => '<b>urgent</b>'];

    $result = Zippio_Template_Sanitizer::substitute($data, $template, 'servicem8');

    $this->assertSame('Note: <b>urgent</b>', $result);
  }

  public function test_substitute_strips_tags_in_subject_context(): void {
    $template = 'Subject: [title]';
    $data = ['title' => '<em>Hello</em>'];

    $result = Zippio_Template_Sanitizer::substitute($data, $template, 'subject');

    $this->assertSame('Subject: Hello', $result);
  }

  public function test_build_substitutions_skips_files_key(): void {
    $data = [
      'name' => 'Jane',
      'files' => [['path' => '/tmp/a.pdf']],
    ];

    $result = Zippio_Template_Sanitizer::build_substitutions($data, 'subject');

    $this->assertSame(['[name]'], $result['search']);
    $this->assertSame(['Jane'], $result['replace']);
  }

  public function test_build_substitutions_skips_submission_upload_dir_key(): void {
    $data = [
      'name' => 'Jane',
      'submission_upload_dir' => '/tmp/zippio-temp/secret-dir/',
    ];

    $result = Zippio_Template_Sanitizer::build_substitutions($data, 'subject');

    $this->assertSame(['[name]'], $result['search']);
    $this->assertSame(['Jane'], $result['replace']);
  }

  public function test_build_substitutions_encodes_array_values(): void {
    $data = ['meta' => ['a' => 1]];

    $result = Zippio_Template_Sanitizer::build_substitutions($data, 'subject');

    $this->assertSame(['[meta]'], $result['search']);
    $this->assertSame('{"a":1}', $result['replace'][0]);
  }

  public function test_sanitize_recipient_accepts_valid_email(): void {
    $this->assertSame('user@example.com', Zippio_Template_Sanitizer::sanitize_recipient('user@example.com'));
  }

  public function test_sanitize_recipient_rejects_invalid_email(): void {
    $this->assertNull(Zippio_Template_Sanitizer::sanitize_recipient('not-an-email'));
  }

  public function test_sanitize_recipient_rejects_header_injection(): void {
    $this->assertNull(Zippio_Template_Sanitizer::sanitize_recipient("user@example.com\r\nBcc: evil@example.com"));
  }
}
