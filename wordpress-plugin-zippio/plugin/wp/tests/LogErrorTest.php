<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @covers ::zippio_log_error
 */
final class LogErrorTest extends TestCase {
  private const DETAIL_PASSWORD = 'zippio-log-test-password-only-in-detail';
  private const DETAIL_TOKEN = 'zippio-log-test-token-only-in-detail';
  private const DETAIL_MARKER = 'zippio-log-test-payload-marker-only-in-detail';

  protected function setUp(): void {
    parent::setUp();

    $GLOBALS['zippio_test_capture_log_errors'] = true;
    $GLOBALS['zippio_test_captured_logs'] = [];
  }

  protected function tearDown(): void {
    unset($GLOBALS['zippio_test_capture_log_errors'], $GLOBALS['zippio_test_captured_logs']);
    parent::tearDown();
  }

  public function test_production_line_with_http_status_omits_detail(): void {
    $context = 'log_error_test_http';
    $detail = [
      'password' => self::DETAIL_PASSWORD,
      'token' => self::DETAIL_TOKEN,
      'payload' => self::DETAIL_MARKER,
    ];

    zippio_log_error($context, $detail, 502);

    $logs = $GLOBALS['zippio_test_captured_logs'] ?? [];
    $this->assertCount(1, $logs);
    $this->assertSame($context, $logs[0]['context']);
    $this->assertArrayHasKey('line', $logs[0]);

    $line = $logs[0]['line'];
    $this->assertStringContainsString('Zippio ['.$context.']', $line);
    $this->assertStringContainsString('HTTP 502', $line);
    $this->assertStringContainsString('ID:', $line);
    $this->assertStringNotContainsString(self::DETAIL_PASSWORD, $line);
    $this->assertStringNotContainsString(self::DETAIL_TOKEN, $line);
    $this->assertStringNotContainsString(self::DETAIL_MARKER, $line);
  }

  public function test_production_line_without_http_status_omits_detail(): void {
    $context = 'log_error_test_no_http';
    $detail = 'message with '.self::DETAIL_PASSWORD.' and '.self::DETAIL_TOKEN;

    zippio_log_error($context, $detail);

    $logs = $GLOBALS['zippio_test_captured_logs'] ?? [];
    $this->assertCount(1, $logs);
    $line = $logs[0]['line'];
    $this->assertStringContainsString('Zippio ['.$context.']', $line);
    $this->assertStringContainsString('ID:', $line);
    $this->assertStringNotContainsString('HTTP', $line);
    $this->assertStringNotContainsString(self::DETAIL_PASSWORD, $line);
    $this->assertStringNotContainsString(self::DETAIL_TOKEN, $line);
  }

  public function test_production_line_keeps_caller_supplied_correlation_id(): void {
    $context = 'log_error_test_caller_id';
    $caller_id = 'caller-correlation-uuid-0123';
    $detail = self::DETAIL_MARKER;

    zippio_log_error($context, $detail, 418, $caller_id);

    $line = $GLOBALS['zippio_test_captured_logs'][0]['line'] ?? '';
    $this->assertStringContainsString($caller_id, $line);
    $this->assertStringContainsString('HTTP 418', $line);
    $this->assertStringNotContainsString(self::DETAIL_MARKER, $line);
  }
}