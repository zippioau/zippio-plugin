<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @covers \Zippio_Zia_Chat
 */
final class ZiaChatTest extends TestCase {
  private const PROXY_ZIA_BASE = 'https://proxy.example.com/api/external/proxy/zia';

  protected function setUp(): void {
    parent::setUp();

    require_once dirname(__DIR__).'/includes/class-zia-chat.php';

    zippio_test_reset_remote_post();
    zippio_test_reset_json_responses();
    zippio_test_reset_options();
    zippio_test_reset_filters();
    \Zippio_Proxy_Install_Auth::reset_test_state();
    zippio_test_reset_fs_stub();
    zippio_test_reset_user_capabilities();

    $GLOBALS['zippio_test_current_user_can'] = true;
    $GLOBALS['zippio_test_verify_nonce'] = true;
    $GLOBALS['zippio_test_home_url'] = 'https://crm.example.com';
    $_POST = [
      'nonce' => wp_create_nonce(\Zippio_Zia_Chat::NONCE_ACTION),
      'message' => 'How do I finish setup?',
    ];
  }

  protected function tearDown(): void {
    zippio_test_reset_remote_post();
    zippio_test_reset_json_responses();
    \Zippio_Proxy_Install_Auth::reset_test_state();
    zippio_test_reset_fs_stub();
    zippio_test_reset_user_capabilities();
    unset(
      $GLOBALS['zippio_test_current_user_can'],
      $GLOBALS['zippio_test_verify_nonce'],
      $GLOBALS['zippio_test_home_url'],
    );
    $_POST = [];
    parent::tearDown();
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_resolve_proxy_base_url_prefers_servicem8_oauth_constant(): void {
    if (!defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
      define('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL', 'https://proxy.example.com/api/external/servicem8');
    }

    $this->assertSame(
      self::PROXY_ZIA_BASE,
      \Zippio_Zia_Chat::resolve_proxy_base_url(),
    );
  }

  public function test_handle_chat_returns_403_when_user_cannot_manage(): void {
    zippio_test_set_user_capability('manage_options', false);

    $chat = new \Zippio_Zia_Chat();

    try {
      $chat->handle_chat();
      $this->fail('Expected wp_send_json_error');
    } catch (\RuntimeException) {
      // Expected from stub.
    }

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertFalse($response['success']);
    $this->assertSame(403, $response['status_code']);
    $this->assertSame('forbidden', $response['data']['code']);
  }

  public function test_handle_chat_returns_403_when_nonce_is_invalid(): void {
    $GLOBALS['zippio_test_verify_nonce'] = false;

    $chat = new \Zippio_Zia_Chat();

    try {
      $chat->handle_chat();
      $this->fail('Expected wp_send_json_error');
    } catch (\RuntimeException) {
      // Expected from stub.
    }

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertFalse($response['success']);
    $this->assertSame(403, $response['status_code']);
    $this->assertSame('forbidden', $response['data']['code']);
  }

  public function test_handle_chat_returns_403_when_license_is_inactive(): void {
    if (!defined('ZIPPIO_FS_ID')) {
      define('ZIPPIO_FS_ID', 9001);
    }
    zippio_test_configure_expired_license();

    $chat = new \Zippio_Zia_Chat();

    try {
      $chat->handle_chat();
      $this->fail('Expected wp_send_json_error');
    } catch (\RuntimeException) {
      // Expected from stub.
    }

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertFalse($response['success']);
    $this->assertSame(403, $response['status_code']);
    $this->assertSame('license_required', $response['data']['code']);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_send_forwards_live_context_and_returns_reply(): void {
    if (!defined('ZIPPIO_VERSION')) {
      define('ZIPPIO_VERSION', '1.0.8');
    }
    if (!defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
      define('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL', 'https://proxy.example.com/api/external/servicem8');
    }

    zippio_test_configure_proxy_install_auth('https://crm.example.com');
    zippio_test_set_option(\Zippio_Setup_Wizard_Constants::OPTION_KEY, [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
      'current_step' => 5,
    ]);

    zippio_test_set_remote_post_response([
      'reply' => 'Start with email delivery settings.',
      'model_id' => 'claude-3-5-haiku-20241022',
    ]);

    $_POST['error_text'] = 'SMTP failed';

    $result = \Zippio_Zia_Chat::send(
      'Help me with email',
      \Zippio_Zia_Chat::build_live_context('SMTP failed'),
    );

    $this->assertIsArray($result);
    $this->assertSame('Start with email delivery settings.', $result['reply']);
    $this->assertArrayNotHasKey('claude_api_key', $result);

    $request = zippio_test_get_last_remote_post();
    $this->assertNotNull($request);
    $this->assertSame(self::PROXY_ZIA_BASE.'/plugin-chat', $request['url']);

    $payload = json_decode($request['args']['body'], true);
    $this->assertIsArray($payload);
    $this->assertSame('1.0.8', $payload['plugin_version']);
    $this->assertSame('setup', $payload['cap_mode']);
    $this->assertSame(5, $payload['context']['wizard_step']);
    $this->assertSame('6.7.2', $payload['context']['wordpress_version']);
    $this->assertSame(PHP_VERSION, $payload['context']['php_version']);
    $this->assertSame('SMTP failed', $payload['context']['error_text']);
    $this->assertArrayNotHasKey('claude_api_key', $payload);
  }
}