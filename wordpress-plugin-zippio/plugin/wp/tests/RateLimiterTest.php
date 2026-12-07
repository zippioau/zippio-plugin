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

  public function test_check_allows_sixty_slot_list_attempts_then_blocks(): void {
    $action = 'slot_list';
    $form_id = 9;
    $ip = '198.51.100.2';

    for ($attempt = 1; $attempt <= 60; $attempt++) {
      $result = Zippio_Rate_Limiter::check($action, $form_id, $ip);
      $this->assertTrue($result['allowed'], "Slot list attempt {$attempt} should be allowed");
    }

    $blocked = Zippio_Rate_Limiter::check($action, $form_id, $ip);

    $this->assertFalse($blocked['allowed']);
    $this->assertSame('Too many submissions. Please try again later.', $blocked['message']);
  }

  public function test_slot_list_budget_does_not_consume_submit_budget(): void {
    $form_id = 11;
    $ip = '203.0.113.9';

    for ($attempt = 1; $attempt <= 60; $attempt++) {
      Zippio_Rate_Limiter::check('slot_list', $form_id, $ip);
    }

    $blocked_slot_list = Zippio_Rate_Limiter::check('slot_list', $form_id, $ip);
    $this->assertFalse($blocked_slot_list['allowed']);

    $first_submit = Zippio_Rate_Limiter::check('submit', $form_id, $ip);
    $this->assertTrue($first_submit['allowed']);

    for ($attempt = 2; $attempt <= 5; $attempt++) {
      $result = Zippio_Rate_Limiter::check('submit', $form_id, $ip);
      $this->assertTrue($result['allowed'], "Submit attempt {$attempt} should be allowed");
    }

    $blocked_submit = Zippio_Rate_Limiter::check('submit', $form_id, $ip);
    $this->assertFalse($blocked_submit['allowed']);
  }

  public function test_non_array_filter_falls_back_to_action_default(): void {
    add_filter('zippio_rate_limit', static function () {
      return 'invalid';
    });

    $ip = '198.18.0.4';

    for ($attempt = 1; $attempt <= 60; $attempt++) {
      $result = Zippio_Rate_Limiter::check('slot_list', 1, $ip);
      $this->assertTrue($result['allowed'], "Slot list attempt {$attempt} should use 60/60 default");
    }
    $this->assertFalse(Zippio_Rate_Limiter::check('slot_list', 1, $ip)['allowed']);

    zippio_test_reset_transients();

    for ($attempt = 1; $attempt <= 5; $attempt++) {
      $result = Zippio_Rate_Limiter::check('submit', 1, $ip);
      $this->assertTrue($result['allowed'], "Submit attempt {$attempt} should use 5/900 default");
    }
    $this->assertFalse(Zippio_Rate_Limiter::check('submit', 1, $ip)['allowed']);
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

  public function test_slot_list_default_uses_sixty_second_window(): void {
    $action = 'slot_list';
    $form_id = 4;
    $ip = '198.18.0.10';
    $transient_key = 'zippio_rl_'.md5($action.'_'.$form_id.'_'.$ip);
    $now = time();

    Zippio_Rate_Limiter::check($action, $form_id, $ip);

    $entry = $GLOBALS['zippio_test_transients'][$transient_key];
    $this->assertSame($now + 60, $entry['value']['window_end']);
    $this->assertSame($now + 60, $entry['expires']);
  }

  public function test_submit_default_uses_nine_hundred_second_window(): void {
    $action = 'submit';
    $form_id = 4;
    $ip = '198.18.0.11';
    $transient_key = 'zippio_rl_'.md5($action.'_'.$form_id.'_'.$ip);
    $now = time();

    Zippio_Rate_Limiter::check($action, $form_id, $ip);

    $entry = $GLOBALS['zippio_test_transients'][$transient_key];
    $this->assertSame($now + 900, $entry['value']['window_end']);
    $this->assertSame($now + 900, $entry['expires']);
  }

  public function test_check_allows_when_filter_returns_non_positive_max_attempts(): void {
    add_filter('zippio_rate_limit', static function () {
      return ['max_attempts' => 0, 'window_seconds' => 60];
    });

    for ($attempt = 1; $attempt <= 70; $attempt++) {
      $result = Zippio_Rate_Limiter::check('slot_list', 2, '203.0.113.20');
      $this->assertTrue($result['allowed'], "Attempt {$attempt} should stay unlimited");
    }
  }

  public function test_check_allows_when_filter_returns_non_positive_window_seconds(): void {
    add_filter('zippio_rate_limit', static function () {
      return ['max_attempts' => 60, 'window_seconds' => 0];
    });

    for ($attempt = 1; $attempt <= 70; $attempt++) {
      $result = Zippio_Rate_Limiter::check('slot_list', 2, '203.0.113.21');
      $this->assertTrue($result['allowed'], "Attempt {$attempt} should stay unlimited");
    }
  }
}
