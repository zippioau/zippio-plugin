<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Rate_Limiter;

/**
 * @covers \Zippio_Rate_Limiter
 */
class RateLimiterTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_transients();
    zippio_test_reset_filters();
  }

  protected function tearDown(): void {
    zippio_test_reset_transients();
    zippio_test_reset_filters();
    unset($_SERVER['REMOTE_ADDR']);
    parent::tearDown();
  }

  public function test_check_allows_attempts_within_limit(): void {
    $action = 'submit';
    $form_id = 42;
    $ip = '127.0.0.1';

    for ($attempt = 1; $attempt <= 5; $attempt++) {
      $result = Zippio_Rate_Limiter::check($action, $form_id, $ip);
      $this->assertTrue($result['allowed'], "Attempt {$attempt} should be allowed");
    }
  }

  public function test_check_blocks_after_max_attempts(): void {
    $action = 'submit';
    $form_id = 7;
    $ip = '10.0.0.1';

    for ($attempt = 1; $attempt <= 5; $attempt++) {
      Zippio_Rate_Limiter::check($action, $form_id, $ip);
    }

    $blocked = Zippio_Rate_Limiter::check($action, $form_id, $ip);

    $this->assertFalse($blocked['allowed']);
    $this->assertSame('Too many submissions. Please try again later.', $blocked['message']);
  }

  public function test_check_allows_when_filter_disables_limiting(): void {
    add_filter('zippio_rate_limit', static function () {
      return false;
    });

    for ($attempt = 1; $attempt <= 10; $attempt++) {
      $result = Zippio_Rate_Limiter::check('submit', 1, '192.168.0.1');
      $this->assertTrue($result['allowed'], "Attempt {$attempt} should be allowed when limiting is disabled");
    }
  }

  public function test_check_uses_separate_counters_per_ip(): void {
    $action = 'submit';
    $form_id = 3;

    for ($attempt = 1; $attempt <= 5; $attempt++) {
      Zippio_Rate_Limiter::check($action, $form_id, '1.1.1.1');
    }

    $blocked_first_ip = Zippio_Rate_Limiter::check($action, $form_id, '1.1.1.1');
    $allowed_second_ip = Zippio_Rate_Limiter::check($action, $form_id, '2.2.2.2');

    $this->assertFalse($blocked_first_ip['allowed']);
    $this->assertTrue($allowed_second_ip['allowed']);
  }

  public function test_get_client_ip_returns_sanitized_remote_addr(): void {
    $_SERVER['REMOTE_ADDR'] = " 203.0.113.5\n";

    $this->assertSame('203.0.113.5', Zippio_Rate_Limiter::get_client_ip());
  }

  public function test_get_client_ip_returns_empty_when_missing(): void {
    unset($_SERVER['REMOTE_ADDR']);

    $this->assertSame('', Zippio_Rate_Limiter::get_client_ip());
  }

  public function test_check_preserves_fixed_window_expiry(): void {
    $action = 'submit';
    $form_id = 1;
    $ip = '192.168.0.1';
    $transient_key = 'zippio_rl_'.md5($action.'_'.$form_id.'_'.$ip);

    Zippio_Rate_Limiter::check($action, $form_id, $ip);

    $first_entry = $GLOBALS['zippio_test_transients'][$transient_key];
    $this->assertIsArray($first_entry['value']);
    $initial_window_end = $first_entry['value']['window_end'];
    $initial_expires = $first_entry['expires'];

    for ($attempt = 0; $attempt < 3; $attempt++) {
      Zippio_Rate_Limiter::check($action, $form_id, $ip);
    }

    $later_entry = $GLOBALS['zippio_test_transients'][$transient_key];
    $this->assertSame($initial_window_end, $later_entry['value']['window_end']);
    $this->assertSame($initial_expires, $later_entry['expires']);
    $this->assertSame(4, $later_entry['value']['count']);
  }
}
