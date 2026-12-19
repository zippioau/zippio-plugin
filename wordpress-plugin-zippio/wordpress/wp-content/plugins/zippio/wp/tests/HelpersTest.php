<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @coversNothing
 */
class HelpersTest extends TestCase {
  /**
   * @return array<string, array{0: array<string, mixed>, 1: bool}>
   */
  public static function settingIsEnabledProvider(): array {
    return [
      'missing enabled key' => [[], false],
      'boolean true' => [['enabled' => true], true],
      'boolean false' => [['enabled' => false], false],
      'integer one' => [['enabled' => 1], true],
      'integer zero' => [['enabled' => 0], false],
      'string one' => [['enabled' => '1'], true],
      'string true' => [['enabled' => 'true'], true],
      'string on' => [['enabled' => 'on'], true],
      'string yes' => [['enabled' => 'yes'], true],
      'string TRUE uppercase' => [['enabled' => 'TRUE'], true],
      'string zero' => [['enabled' => '0'], false],
      'string false' => [['enabled' => 'false'], false],
      'string off' => [['enabled' => 'off'], false],
      'string empty' => [['enabled' => ''], false],
      'string arbitrary' => [['enabled' => 'maybe'], false],
      'array value' => [['enabled' => []], false],
    ];
  }

  /**
   * @dataProvider settingIsEnabledProvider
   */
  public function test_zippio_setting_is_enabled(array $settings, bool $expected): void {
    $this->assertSame($expected, zippio_setting_is_enabled($settings));
  }

  /**
   * @return array<string, array{0: int|string, 1: string}>
   */
  public static function formShortcodeTextProvider(): array {
    return [
      'integer id' => [42, '[zippio-form id="42"]'],
      'string id' => ['7', '[zippio-form id="7"]'],
      'zero id' => [0, '[zippio-form id="0"]'],
    ];
  }

  /**
   * @dataProvider formShortcodeTextProvider
   */
  public function test_zippio_form_shortcode_text_returns_expected_format(int|string $form_id, string $expected): void {
    $this->assertSame($expected, zippio_form_shortcode_text($form_id));
  }

  public function test_zippio_render_form_shortcode_outputs_markup_with_escaped_attributes(): void {
    $html = $this->capture_form_shortcode_output(42);
    $shortcode = zippio_form_shortcode_text(42);

    $this->assertStringContainsString('<span class="zippio-shortcode">', $html);
    $this->assertStringContainsString('class="zippio-shortcode__code"', $html);
    $this->assertStringContainsString('data-copy-text="'.esc_attr($shortcode).'"', $html);
    $this->assertStringContainsString('role="button"', $html);
    $this->assertStringContainsString('tabindex="0"', $html);
    $this->assertStringContainsString('aria-label="Copy shortcode"', $html);
    $this->assertStringContainsString('title="Copy shortcode"', $html);
    $this->assertStringContainsString('>'.esc_html($shortcode).'</code>', $html);
  }

  public function test_zippio_render_form_shortcode_escapes_special_characters_in_form_id(): void {
    $malicious_id = '1"><img src=x onerror=alert(1)>';
    $html = $this->capture_form_shortcode_output($malicious_id);
    $shortcode = zippio_form_shortcode_text($malicious_id);

    $this->assertStringContainsString(esc_html($shortcode), $html);
    $this->assertStringContainsString('data-copy-text="'.esc_attr($shortcode).'"', $html);
    $this->assertStringNotContainsString('<img', $html);
    $this->assertStringContainsString('&lt;img', $html);
  }

  public function test_zippio_escape_odata_string_doubles_single_quotes(): void {
    $this->assertSame("O''Brien", zippio_escape_odata_string("O'Brien"));
  }

  public function test_zippio_escape_odata_string_removes_control_characters(): void {
    $this->assertSame('abc', zippio_escape_odata_string("a\x00b\x1Fc"));
  }

  public function test_zippio_escape_odata_string_preserves_safe_text(): void {
    $this->assertSame('Hello World', zippio_escape_odata_string('Hello World'));
  }

  public function test_zippio_escape_odata_string_handles_multiple_quotes(): void {
    $this->assertSame("it''s John''s", zippio_escape_odata_string("it's John's"));
  }

  public function test_zippio_escape_odata_string_handles_empty_string(): void {
    $this->assertSame('', zippio_escape_odata_string(''));
  }

  public function test_zippio_upload_mime_is_allowed_matches_declared_type(): void {
    $allowed = ['pdf' => 'application/pdf', 'jpg|jpeg' => 'image/jpeg'];

    $this->assertTrue(
      zippio_upload_mime_is_allowed('application/pdf', 'application/pdf', $allowed)
    );
    $this->assertFalse(
      zippio_upload_mime_is_allowed('text/plain', 'application/pdf', $allowed)
    );
  }

  public function test_zippio_normalize_file_entries_single_file(): void {
    $entry = [
      'name' => 'doc.pdf',
      'type' => 'application/pdf',
      'tmp_name' => '/tmp/php123',
      'error' => UPLOAD_ERR_OK,
      'size' => 1024,
    ];

    $normalized = zippio_normalize_file_entries($entry);

    $this->assertCount(1, $normalized);
    $this->assertSame($entry, $normalized[0]);
  }

  public function test_zippio_normalize_file_entries_multi_file(): void {
    $entries = [
      'name' => ['a.pdf', 'b.pdf'],
      'type' => ['application/pdf', 'application/pdf'],
      'tmp_name' => ['/tmp/a', '/tmp/b'],
      'error' => [UPLOAD_ERR_OK, UPLOAD_ERR_OK],
      'size' => [100, 200],
    ];

    $normalized = zippio_normalize_file_entries($entries);

    $this->assertCount(2, $normalized);
    $this->assertSame('a.pdf', $normalized[0]['name']);
    $this->assertSame('b.pdf', $normalized[1]['name']);
  }

  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_password_counter();
    zippio_test_reset_uploaded_files();
    $this->remove_temp_upload_tree();
  }

  protected function tearDown(): void {
    $this->remove_temp_upload_tree();
    zippio_test_reset_remote_post();
    unset($_SERVER['REMOTE_ADDR']);
    parent::tearDown();
  }

  public function test_zippio_get_upload_temp_dir_creates_hardened_base_directory(): void {
    $temp_dir = zippio_get_upload_temp_dir();

    $this->assertNotSame('', $temp_dir);
    $this->assertDirectoryExists($temp_dir);
    $this->assertFileExists(trailingslashit($temp_dir).'index.php');
    $this->assertFileExists(trailingslashit($temp_dir).'.htaccess');
    $this->assertSame("<?php\n// Silence is golden.\n", file_get_contents(trailingslashit($temp_dir).'index.php'));
    $this->assertSame("Require all denied\n", file_get_contents(trailingslashit($temp_dir).'.htaccess'));
  }

  public function test_zippio_harden_upload_directory_is_idempotent(): void {
    $temp_dir = zippio_get_upload_temp_dir();
    $index_file = trailingslashit($temp_dir).'index.php';
    $htaccess_file = trailingslashit($temp_dir).'.htaccess';

    touch($index_file, time() - 3600);
    touch($htaccess_file, time() - 3600);
    $index_mtime = filemtime($index_file);
    $htaccess_mtime = filemtime($htaccess_file);

    zippio_harden_upload_directory($temp_dir);
    zippio_harden_upload_directory($temp_dir);

    $this->assertSame($index_mtime, filemtime($index_file));
    $this->assertSame($htaccess_mtime, filemtime($htaccess_file));
  }

  public function test_zippio_create_submission_upload_dir_returns_hardened_subdirectory(): void {
    $base_dir = zippio_get_upload_temp_dir();
    $submission_dir = zippio_create_submission_upload_dir();

    $this->assertNotSame('', $submission_dir);
    $this->assertStringStartsWith(trailingslashit($base_dir), $submission_dir);
    $this->assertDirectoryExists($submission_dir);

    $relative_dir = substr($submission_dir, strlen(trailingslashit($base_dir)));
    $this->assertSame(32, strlen(rtrim($relative_dir, '/')));

    $this->assertFileExists(trailingslashit($submission_dir).'index.php');
    $this->assertFileExists(trailingslashit($submission_dir).'.htaccess');
  }

  public function test_zippio_store_uploaded_file_uses_opaque_filename(): void {
    $submission_dir = zippio_create_submission_upload_dir();
    $tmp_file = $this->create_test_upload_file('secret-report.pdf', '%PDF-1.4');

    $stored = zippio_store_uploaded_file([
      'name' => 'secret-report.pdf',
      'type' => 'application/pdf',
      'tmp_name' => $tmp_file,
      'error' => UPLOAD_ERR_OK,
      'size' => filesize($tmp_file),
    ], $submission_dir);

    $this->assertTrue($stored['valid']);
    $this->assertSame('secret-report.pdf', $stored['name']);
    $this->assertStringStartsWith($submission_dir, $stored['path']);
    $this->assertStringNotContainsString('secret-report', $stored['path']);
    $this->assertFileExists($stored['path']);
    $this->assertStringEndsWith('.pdf', $stored['path']);
  }

  public function test_zippio_collect_form_files_returns_submission_upload_dir(): void {
    $submission_dir = zippio_create_submission_upload_dir();
    $tmp_file = $this->create_test_upload_file('invoice.pdf', '%PDF-1.4');
    $_FILES['attachment'] = [
      'name' => 'invoice.pdf',
      'type' => 'application/pdf',
      'tmp_name' => $tmp_file,
      'error' => UPLOAD_ERR_OK,
      'size' => filesize($tmp_file),
    ];

    $result = zippio_collect_form_files([
      [
        'type' => 'file',
        'variable' => 'attachment',
        'label' => 'Attachment',
      ],
    ], $submission_dir);

    $this->assertTrue($result['valid']);
    $this->assertSame($submission_dir, $result['submission_upload_dir']);
    $this->assertCount(1, $result['files']);
    $this->assertSame('invoice.pdf', $result['files'][0]['name']);
    $this->assertStringStartsWith($submission_dir, $result['files'][0]['path']);
    $this->assertStringNotContainsString('invoice', $result['files'][0]['path']);

    unset($_FILES['attachment']);
  }

  public function test_zippio_collect_form_files_deletes_submission_dir_on_validation_failure(): void {
    $submission_dir = zippio_create_submission_upload_dir();
    $tmp_file = $this->create_test_upload_file('bad.exe', 'MZ');
    zippio_test_register_uploaded_file($tmp_file);
    $_FILES['attachment'] = [
      'name' => 'bad.exe',
      'type' => 'application/octet-stream',
      'tmp_name' => $tmp_file,
      'error' => UPLOAD_ERR_OK,
      'size' => filesize($tmp_file),
    ];

    $result = zippio_collect_form_files([
      [
        'type' => 'file',
        'variable' => 'attachment',
        'label' => 'Attachment',
      ],
    ], $submission_dir);

    $this->assertFalse($result['valid']);
    $this->assertDirectoryDoesNotExist(rtrim($submission_dir, '/'));

    unset($_FILES['attachment']);
  }

  public function test_zippio_delete_submission_upload_dir_removes_files_and_directory(): void {
    $submission_dir = zippio_create_submission_upload_dir();
    $stored_file = trailingslashit($submission_dir).'stored.pdf';
    file_put_contents($stored_file, '%PDF-1.4');

    zippio_delete_submission_upload_dir($submission_dir);

    $this->assertDirectoryDoesNotExist(rtrim($submission_dir, '/'));
    $this->assertFileDoesNotExist($stored_file);
  }

  public function test_zippio_delete_submission_upload_dir_removes_nested_contents(): void {
    $submission_dir = zippio_create_submission_upload_dir();
    $nested_dir = trailingslashit($submission_dir).'nested';
    mkdir($nested_dir, 0777, true);
    file_put_contents(trailingslashit($nested_dir).'nested.pdf', '%PDF-1.4');
    file_put_contents(trailingslashit($submission_dir).'index.php', "<?php\n");
    file_put_contents(trailingslashit($submission_dir).'.htaccess', "Require all denied\n");

    zippio_delete_submission_upload_dir($submission_dir);

    $this->assertDirectoryDoesNotExist(rtrim($submission_dir, '/'));
  }

  public function test_zippio_delete_submission_upload_dir_rejects_base_directory(): void {
    $base_dir = zippio_get_upload_temp_dir();

    zippio_delete_submission_upload_dir($base_dir);

    $this->assertDirectoryExists($base_dir);
  }

  public function test_zippio_delete_submission_upload_dir_rejects_path_outside_base(): void {
    $upload = wp_upload_dir();
    $outside_dir = trailingslashit($upload['basedir']).'outside-zippio/';
    if (!is_dir($outside_dir)) {
      mkdir($outside_dir, 0777, true);
    }
    $outside_file = $outside_dir.'secret.txt';
    file_put_contents($outside_file, 'secret');

    zippio_delete_submission_upload_dir($outside_dir);

    $this->assertDirectoryExists($outside_dir);
    $this->assertFileExists($outside_file);

    unlink($outside_file);
    rmdir($outside_dir);
  }

  public function test_zippio_schedule_orphan_upload_cleanup_schedules_daily_event_once(): void {
    zippio_test_reset_scheduled_events();

    zippio_schedule_orphan_upload_cleanup();

    $events = zippio_test_get_scheduled_events();
    $this->assertCount(1, $events);
    $this->assertSame('zippio_cleanup_orphan_uploads', $events[0]['hook']);
    $this->assertSame('daily', $events[0]['recurrence']);

    zippio_schedule_orphan_upload_cleanup();

    $this->assertCount(1, zippio_test_get_scheduled_events());
  }

  public function test_zippio_schedule_submission_retry_cron_schedules_hourly_event_once(): void {
    zippio_test_reset_scheduled_events();

    zippio_schedule_submission_retry_cron();

    $events = zippio_test_get_scheduled_events();
    $this->assertCount(1, $events);
    $this->assertSame('zippio_retry_submission_jobs', $events[0]['hook']);
    $this->assertSame('hourly', $events[0]['recurrence']);

    zippio_schedule_submission_retry_cron();

    $this->assertCount(1, zippio_test_get_scheduled_events());
  }

  public function test_zippio_cleanup_orphan_upload_dirs_deletes_old_subdirectories(): void {
    $base_dir = zippio_get_upload_temp_dir();
    $old_dir = trailingslashit($base_dir).'oldsubmissiondirxxxxxxxxxxxxxxxx';
    $recent_dir = trailingslashit($base_dir).'newsubmissiondirxxxxxxxxxxxxxxxx';

    mkdir($old_dir, 0777, true);
    mkdir($recent_dir, 0777, true);
    file_put_contents($old_dir.'/old.pdf', '%PDF-1.4');
    file_put_contents($recent_dir.'/new.pdf', '%PDF-1.4');
    touch($old_dir, time() - (2 * DAY_IN_SECONDS));
    touch($recent_dir, time());

    zippio_cleanup_orphan_upload_dirs();

    $this->assertDirectoryDoesNotExist($old_dir);
    $this->assertDirectoryExists($recent_dir);
  }

  public function test_zippio_cleanup_submission_uploads_deletes_whole_directory(): void {
    $submission_dir = zippio_create_submission_upload_dir();
    $stored_file = trailingslashit($submission_dir).'stored.pdf';
    file_put_contents($stored_file, '%PDF-1.4');

    zippio_cleanup_submission_uploads([
      'submission_upload_dir' => $submission_dir,
      'files' => [
        ['path' => $stored_file, 'name' => 'stored.pdf'],
      ],
    ]);

    $this->assertDirectoryDoesNotExist(rtrim($submission_dir, '/'));
  }

  public function test_zippio_collect_form_files_rejects_submission_byte_cap(): void {
    add_filter('zippio_max_submission_upload_size', static fn (): int => 10);

    $submission_dir = zippio_create_submission_upload_dir();
    $tmp_file = $this->create_test_upload_file('large.pdf', '%PDF-1.4'.str_repeat('A', 20));
    $_FILES['attachment'] = [
      'name' => 'large.pdf',
      'type' => 'application/pdf',
      'tmp_name' => $tmp_file,
      'error' => UPLOAD_ERR_OK,
      'size' => filesize($tmp_file),
    ];

    $result = zippio_collect_form_files([
      [
        'type' => 'file',
        'variable' => 'attachment',
        'label' => 'Attachment',
      ],
    ], $submission_dir);

    $this->assertFalse($result['valid']);
    $this->assertStringContainsString('Total upload size exceeds', $result['message'] ?? '');
    $this->assertDirectoryDoesNotExist(rtrim($submission_dir, '/'));

    zippio_test_reset_filters();
    unset($_FILES['attachment']);
  }

  public function test_zippio_redact_log_secrets_redacts_all_configured_secrets(): void {
    zippio_test_set_option('zippio_email_settings', [
      'smtp_password' => \Zippio_Secrets::encrypt('smtp-secret'),
    ]);
    zippio_test_set_option('zippio_google_recaptcha_settings', [
      'secret_key' => \Zippio_Secrets::encrypt('recaptcha-secret'),
    ]);

    $message = zippio_redact_log_secrets(
      'smtp-secret recaptcha-secret'
    );

    $this->assertStringNotContainsString('smtp-secret', $message);
    $this->assertStringNotContainsString('recaptcha-secret', $message);
    $this->assertSame(
      '[REDACTED] [REDACTED]',
      $message
    );
  }

  private function capture_form_shortcode_output(int|string $form_id): string {
    ob_start();
    zippio_render_form_shortcode($form_id);

    return (string) ob_get_clean();
  }

  private function create_test_upload_file(string $filename, string $contents): string {
    $upload = wp_upload_dir();
    $tmp_dir = trailingslashit($upload['basedir']).'zippio-test-uploads/';
    if (!is_dir($tmp_dir)) {
      mkdir($tmp_dir, 0777, true);
    }

    $path = $tmp_dir.$filename;
    file_put_contents($path, $contents);
    zippio_test_register_uploaded_file($path);

    return $path;
  }

  private function remove_temp_upload_tree(): void {
    $upload = wp_upload_dir();
    $base_dir = trailingslashit($upload['basedir']).'zippio-temp';
    $this->remove_directory_tree($base_dir);

    $test_upload_dir = trailingslashit($upload['basedir']).'zippio-test-uploads';
    $this->remove_directory_tree($test_upload_dir);
  }

  private function remove_directory_tree(string $dir): void {
    if (!is_dir($dir)) {
      return;
    }

    $items = scandir($dir);
    if (!is_array($items)) {
      return;
    }

    foreach ($items as $item) {
      if ($item === '.' || $item === '..') {
        continue;
      }

      $path = $dir.'/'.$item;
      if (is_dir($path)) {
        $this->remove_directory_tree($path);
        continue;
      }

      unlink($path);
    }

    rmdir($dir);
  }

  public function test_zippio_verify_recaptcha_sends_remoteip_and_timeout(): void {
    $_SERVER['REMOTE_ADDR'] = '203.0.113.10';
    zippio_test_set_remote_post_response([
      'success' => true,
      'score' => 0.9,
      'action' => 'zippio_submit',
    ]);

    $result = zippio_verify_recaptcha('test-token', 'secret-key');

    $this->assertTrue($result['success']);
    $request = zippio_test_get_last_remote_post();
    $this->assertNotNull($request);
    $this->assertSame(10, $request['args']['timeout'] ?? null);
    $this->assertSame('203.0.113.10', $request['args']['body']['remoteip'] ?? null);
    $this->assertSame('test-token', $request['args']['body']['response'] ?? null);
    $this->assertSame('secret-key', $request['args']['body']['secret'] ?? null);
  }

  public function test_zippio_verify_recaptcha_fails_when_score_is_missing(): void {
    zippio_test_set_remote_post_response([
      'success' => true,
      'action' => 'zippio_submit',
    ]);

    $result = zippio_verify_recaptcha('test-token', 'secret-key');

    $this->assertFalse($result['success']);
    $this->assertSame('reCAPTCHA verification failed', $result['message'] ?? null);
  }

  public function test_zippio_verify_recaptcha_fails_when_score_is_below_threshold(): void {
    zippio_test_set_remote_post_response([
      'success' => true,
      'score' => 0.2,
      'action' => 'zippio_submit',
    ]);

    $result = zippio_verify_recaptcha('test-token', 'secret-key', 0.5);

    $this->assertFalse($result['success']);
    $this->assertSame('reCAPTCHA verification failed', $result['message'] ?? null);
  }

  public function test_zippio_submission_async_token_is_deterministic(): void {
    $job_id = 'job-abc-123';
    $created_at = 1_700_000_000;

    $token_a = zippio_submission_async_token($job_id, $created_at);
    $token_b = zippio_submission_async_token($job_id, $created_at);

    $this->assertSame($token_a, $token_b);
    $this->assertNotSame('', $token_a);
  }

  public function test_zippio_submission_async_token_uses_wp_hash_with_site_salt(): void {
    $job_id = 'job-abc-123';
    $created_at = 1_700_000_000;

    $token = zippio_submission_async_token($job_id, $created_at);
    $expected = wp_hash($job_id.'|'.$created_at, 'zippio_async');

    $this->assertSame($expected, $token);
  }

  public function test_zippio_submission_verify_async_token_accepts_valid_token(): void {
    $job_id = 'job-abc-123';
    $created_at = 1_700_000_000;
    $token = zippio_submission_async_token($job_id, $created_at);

    $this->assertTrue(zippio_submission_verify_async_token($job_id, $created_at, $token));
  }

  public function test_zippio_submission_verify_async_token_rejects_invalid_token(): void {
    $job_id = 'job-abc-123';
    $created_at = 1_700_000_000;

    $this->assertFalse(zippio_submission_verify_async_token($job_id, $created_at, 'invalid-token'));
    $this->assertFalse(zippio_submission_verify_async_token($job_id, $created_at + 1, zippio_submission_async_token($job_id, $created_at)));
    $this->assertFalse(zippio_submission_verify_async_token('other-job', $created_at, zippio_submission_async_token($job_id, $created_at)));
  }

  /**
   * @return array<string, array{0: string, 1: int, 2: string, 3: int}>
   */
  public static function asyncTokenInputUniquenessProvider(): array {
    return [
      'different job id' => ['job-a', 1_700_000_000, 'job-b', 1_700_000_000],
      'different created_at' => ['job-a', 1_700_000_000, 'job-a', 1_700_000_001],
      'both differ' => ['job-a', 1_700_000_000, 'job-b', 1_700_000_001],
    ];
  }

  /**
   * @dataProvider asyncTokenInputUniquenessProvider
   */
  public function test_zippio_submission_async_token_differs_for_different_inputs(
    string $job_id_a,
    int $created_at_a,
    string $job_id_b,
    int $created_at_b
  ): void {
    $token_a = zippio_submission_async_token($job_id_a, $created_at_a);
    $token_b = zippio_submission_async_token($job_id_b, $created_at_b);

    $this->assertNotSame($token_a, $token_b);
  }

  public function test_zippio_submission_async_token_is_deterministic_for_edge_case_inputs(): void {
    $token_a = zippio_submission_async_token('', 0);
    $token_b = zippio_submission_async_token('', 0);

    $this->assertSame($token_a, $token_b);
    $this->assertSame(32, strlen($token_a));
    $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $token_a);
  }

  public function test_zippio_submission_async_token_job_id_pipe_does_not_collide_with_delimiter(): void {
    $token_with_pipe = zippio_submission_async_token('foo|1700000000', 0);
    $token_split = zippio_submission_async_token('foo', 1_700_000_000);

    $this->assertNotSame($token_with_pipe, $token_split);
  }

  public function test_zippio_mask_secret_display(): void {
    $this->assertSame('', zippio_mask_secret_display(''));
    $this->assertSame('***', zippio_mask_secret_display('abc'));
    $this->assertSame('**********', zippio_mask_secret_display('secret-key'));
  }

  public function test_zippio_submission_verify_async_token_rejects_empty_token(): void {
    $job_id = 'job-abc-123';
    $created_at = 1_700_000_000;

    $this->assertFalse(zippio_submission_verify_async_token($job_id, $created_at, ''));
  }

  public function test_zippio_submission_verify_async_token_rejects_near_miss_token(): void {
    $job_id = 'job-abc-123';
    $created_at = 1_700_000_000;
    $token = zippio_submission_async_token($job_id, $created_at);
    $last_char = $token[-1];
    $replacement = $last_char === 'a' ? 'b' : 'a';
    $near_miss = substr($token, 0, -1).$replacement;

    $this->assertSame(strlen($token), strlen($near_miss));
    $this->assertFalse(zippio_submission_verify_async_token($job_id, $created_at, $near_miss));
  }

  public function test_zippio_submission_verify_async_token_rejects_uppercase_token(): void {
    $job_id = 'job-abc-123';
    $created_at = 1_700_000_000;
    $token = zippio_submission_async_token($job_id, $created_at);

    $this->assertFalse(zippio_submission_verify_async_token($job_id, $created_at, strtoupper($token)));
  }

  public function test_zippio_submission_verify_async_token_uses_hash_equals_for_comparison(): void {
    $reflection = new \ReflectionFunction('zippio_submission_verify_async_token');
    $source = implode('', array_slice(
      file($reflection->getFileName()),
      $reflection->getStartLine() - 1,
      $reflection->getEndLine() - $reflection->getStartLine() + 1
    ));

    $this->assertStringContainsString('hash_equals', $source);
  }

  public function test_zippio_admin_menu_icon_svg_has_no_brand_background(): void {
    $svg = zippio_admin_menu_icon_svg();

    $this->assertStringNotContainsString('<rect', $svg);
    $this->assertStringNotContainsString('#A3E635', $svg);
    $this->assertStringContainsString('stroke="#000"', $svg);
    $this->assertStringContainsString('viewBox="0 0 120 120"', $svg);
  }

  public function test_zippio_normalize_time_option_value_accepts_12_and_24_hour_values(): void {
    $this->assertSame('12:00', zippio_normalize_time_option_value('12:00 PM'));
    $this->assertSame('09:15', zippio_normalize_time_option_value('9:15 am'));
    $this->assertSame('23:45', zippio_normalize_time_option_value('23:45'));
    $this->assertNull(zippio_normalize_time_option_value('not-a-time'));
  }

  public function test_zippio_format_time_option_label_respects_display_format(): void {
    $this->assertSame('12:00 PM', zippio_format_time_option_label('12:00', '12'));
    $this->assertSame('12:00', zippio_format_time_option_label('12:00', '24'));
  }

  public function test_zippio_parse_submission_datetime_accepts_hh_mm_time(): void {
    zippio_test_set_option('timezone_string', 'Australia/Melbourne');

    $parsed = zippio_parse_submission_datetime('09/12/2026', '15:00');

    $this->assertIsArray($parsed);
    $this->assertSame('2026-12-09', $parsed['date']);
    $this->assertSame('15:00:00', $parsed['time']);
  }

  public function test_zippio_admin_menu_icon_mask_data_uri_is_base64_svg(): void {
    $url = zippio_admin_menu_icon_mask_data_uri();

    $this->assertStringStartsWith('data:image/svg+xml;base64,', $url);
    $this->assertSame(
      zippio_admin_menu_icon_svg(),
      base64_decode(substr($url, strlen('data:image/svg+xml;base64,')))
    );
  }
}
