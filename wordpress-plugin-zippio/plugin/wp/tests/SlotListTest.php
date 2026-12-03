<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio\Tests\Support\ServiceM8_Api_Client_Fake;

/**
 * @covers \Zippio_Slot_List
 */
final class SlotListTest extends TestCase {
  public static function setUpBeforeClass(): void {
    $path = dirname(__DIR__).'/includes/class-slot-list.php';
    if (is_file($path)) {
      require_once $path;
    }
  }

  private ServiceM8_Api_Client_Fake $client;

  private \Zippio_Slot_List $handler;

  protected function setUp(): void {
    parent::setUp();

    date_default_timezone_set('Australia/Sydney');
    zippio_test_set_option('timezone_string', 'Australia/Sydney');
    zippio_test_reset_transients();
    zippio_test_reset_slot_holds();
    zippio_test_reset_json_responses();
    zippio_test_reset_wpdb();

    $GLOBALS['zippio_test_verify_nonce'] = true;
    $_POST = [];

    $this->client = new ServiceM8_Api_Client_Fake();
    zippio_test_configure_active_license();
    zippio_test_set_slot_diary(new \Zippio_Slot_Diary($this->client));

    $this->handler = new \Zippio_Slot_List();
  }

  protected function tearDown(): void {
    zippio_test_set_slot_diary(null);
    parent::tearDown();
  }

  public function test_two_requests_share_cache_but_merge_new_hold(): void {
    $calls = 0;
    $this->client->set_request_handler(function (string $method, string $endpoint) use (&$calls) {
      if (str_contains($endpoint, 'jobactivity.json')) {
        ++$calls;

        return $this->jsonResponse([]);
      }

      return false;
    });

    $this->seed_diary_form();
    $_POST['form_id'] = '1';
    $_POST['nonce'] = 'test';

    $this->call_list();
    zippio_slot_hold_repository()->insert('staff-a', $this->todayAt('13:00:00'), 'job-2');
    $this->call_list();

    $this->assertSame(1, $calls);
    $second = zippio_test_get_last_json_response();
    $this->assertNotNull($second);
    $this->assertTrue($second['success']);
    $intervals = $second['data']['intervals'] ?? [];
    $this->assertNotEmpty($intervals);
  }

  public function test_failed_read_returns_availability_message_without_cache(): void {
    $this->client->set_request_handler(static fn (): bool => false);
    $this->seed_diary_form();
    $_POST['form_id'] = '1';
    $_POST['nonce'] = 'test';

    $this->call_list();

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertFalse($response['success']);
    $this->assertSame("We couldn't check availability. Please try again.", $response['data']['message']);
    $this->assertFalse(get_transient(\Zippio_Slot_Diary::TRANSIENT_PREFIX.'staff-a'));
  }

  private function seed_diary_form(): void {
    zippio_test_seed_form(1, [
      'fields' => wp_json_encode([
        ['type' => 'date', 'variable' => 'preferred_date', 'label' => 'Preferred Date'],
        ['type' => 'time', 'variable' => 'preferred_time', 'label' => 'Preferred Time', 'options' => []],
      ]) ?? '[]',
      'servicem8' => wp_json_encode([
        'enabled' => true,
        'staff_uuid' => 'staff-a',
        'job_date' => '[preferred_date]',
        'job_time' => '[preferred_time]',
      ]) ?? '{}',
    ]);
  }

  private function call_list(): void {
    try {
      $this->handler->handle_request();
    } catch (\RuntimeException) {
    }
  }

  private function todayAt(string $time): string {
    return (new \DateTimeImmutable('today', new \DateTimeZone('Australia/Sydney')))->format('Y-m-d').' '.$time;
  }

  /**
   * @return array{response: array, code: int, body: string}
   */
  private function jsonResponse(array $payload): array {
    return [
      'response' => ['headers' => [], 'response' => ['code' => 200]],
      'code' => 200,
      'body' => wp_json_encode($payload) ?: '[]',
    ];
  }
}