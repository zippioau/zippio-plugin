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
    zippio_test_reset_remote_request();
    zippio_test_reset_transients();
    zippio_test_reset_json_responses();
    zippio_test_reset_uploaded_files();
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
    zippio_test_reset_remote_request();
    zippio_test_reset_transients();
    zippio_test_reset_json_responses();
    zippio_test_reset_uploaded_files();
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
  public function test_resolve_support_url_fetches_from_proxy_config(): void {
    if (!defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
      define('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL', 'https://proxy.example.com/api/external/servicem8');
    }

    $GLOBALS['zippio_test_home_url'] = 'https://crm.example.com';
    zippio_test_configure_proxy_install_auth('https://crm.example.com');
    zippio_test_set_remote_request_response([
      'body' => wp_json_encode(['support_url' => 'mailto:support@zippio.com.au']),
      'response' => ['code' => 200],
      'headers' => [],
    ]);

    $this->assertSame('mailto:support@zippio.com.au', \Zippio_Zia_Chat::resolve_support_url());

    $request = zippio_test_get_last_remote_request();
    $this->assertNotNull($request);
    $this->assertSame(
      self::PROXY_ZIA_BASE.'/plugin-config',
      $request['url'],
    );
    $this->assertSame('GET', $request['args']['method'] ?? '');

    $sent = $request['args']['headers'] ?? [];
    $timestamp = (int) ($sent['X-Zippio-Timestamp'] ?? 0);
    $get_signed = \Zippio_Proxy_Install_Auth::build_request_headers(
      'GET',
      'zia/plugin-config',
      '',
      $timestamp,
    );
    $this->assertIsArray($get_signed);
    $this->assertSame($get_signed['X-Zippio-Signature'], $sent['X-Zippio-Signature'] ?? '');

    $post_signed = \Zippio_Proxy_Install_Auth::build_request_headers(
      'POST',
      'zia/plugin-config',
      '',
      $timestamp,
    );
    $this->assertIsArray($post_signed);
    $this->assertNotSame($post_signed['X-Zippio-Signature'], $sent['X-Zippio-Signature'] ?? '');
  }

  public function test_resolve_proxy_base_url_prefers_servicem8_oauth_constant(): void {
    if (!defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
      define('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL', 'https://proxy.example.com/api/external/servicem8');
    }

    $this->assertSame(
      self::PROXY_ZIA_BASE,
      \Zippio_Zia_Chat::resolve_proxy_base_url(),
    );
  }

  public function test_handle_waitlist_returns_403_when_user_cannot_manage(): void {
    $_POST = [
      'nonce' => wp_create_nonce(\Zippio_Zia_Chat::NONCE_ACTION),
      'permission' => '1',
      'name' => 'Alex',
      'business' => 'Alex Co',
      'email' => 'alex@example.test',
      'phone' => '0400 000 000',
      'website' => 'https://example.test',
    ];
    zippio_test_set_user_capability('manage_options', false);

    $chat = new \Zippio_Zia_Chat();

    try {
      $chat->handle_waitlist();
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

  public function test_handle_waitlist_returns_403_when_nonce_is_invalid(): void {
    $_POST = [
      'nonce' => 'bad-nonce',
      'permission' => '1',
      'name' => 'Alex',
      'business' => 'Alex Co',
      'email' => 'alex@example.test',
      'phone' => '0400 000 000',
      'website' => 'https://example.test',
    ];
    $GLOBALS['zippio_test_verify_nonce'] = false;

    $chat = new \Zippio_Zia_Chat();

    try {
      $chat->handle_waitlist();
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

  public function test_handle_waitlist_returns_403_when_license_is_inactive(): void {
    if (!defined('ZIPPIO_FS_ID')) {
      define('ZIPPIO_FS_ID', 9001);
    }
    $_POST = [
      'nonce' => wp_create_nonce(\Zippio_Zia_Chat::NONCE_ACTION),
      'permission' => '1',
      'name' => 'Alex',
      'business' => 'Alex Co',
      'email' => 'alex@example.test',
      'phone' => '0400 000 000',
      'website' => 'https://example.test',
    ];
    zippio_test_configure_expired_license();

    $chat = new \Zippio_Zia_Chat();

    try {
      $chat->handle_waitlist();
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
    $this->assertArrayHasKey('handoff', $result);
    $this->assertNull($result['handoff']);
    $this->assertArrayNotHasKey('llm_api_key', $result);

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
    $this->assertArrayNotHasKey('llm_api_key', $payload);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_send_forwards_handoff_and_preserves_reply_newlines(): void {
    if (!defined('ZIPPIO_VERSION')) {
      define('ZIPPIO_VERSION', '1.0.8');
    }
    if (!defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
      define('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL', 'https://proxy.example.com/api/external/servicem8');
    }

    zippio_test_configure_proxy_install_auth('https://crm.example.com');
    zippio_test_set_remote_post_response([
      'reply' => "Line one\nLine two",
      'handoff' => 'install',
    ]);

    $result = \Zippio_Zia_Chat::send('Help', \Zippio_Zia_Chat::build_live_context());
    $this->assertSame("Line one\nLine two", $result['reply']);
    $this->assertSame('install', $result['handoff']);
  }

  public function test_normalize_proxy_handoff_rejects_unknown_values(): void {
    $this->assertNull(\Zippio_Zia_Chat::normalize_proxy_handoff('nope'));
    $this->assertSame('waitlist', \Zippio_Zia_Chat::normalize_proxy_handoff('waitlist'));
  }

  public function test_parse_history_from_request_returns_empty_when_history_is_missing(): void {
    unset($_POST['history']);

    $this->assertSame([], \Zippio_Zia_Chat::parse_history_from_request());
  }

  public function test_parse_history_from_request_filters_invalid_turns(): void {
    $_POST['history'] = wp_json_encode([
      ['role' => 'user', 'content' => 'Hello'],
      ['role' => 'system', 'content' => 'ignored'],
      ['role' => 'assistant', 'content' => ''],
      'not-an-array',
      ['role' => 'assistant', 'content' => 'Hi'],
    ]);

    $history = \Zippio_Zia_Chat::parse_history_from_request();

    $this->assertSame([
      ['role' => 'user', 'content' => 'Hello'],
      ['role' => 'assistant', 'content' => 'Hi'],
    ], $history);
  }

  public function test_parse_history_from_request_keeps_only_the_last_max_turns(): void {
    $turns = [];
    for ($i = 1; $i <= 15; $i++) {
      $turns[] = [
        'role' => $i % 2 === 1 ? 'user' : 'assistant',
        'content' => 'Turn '.$i,
      ];
    }
    $_POST['history'] = wp_json_encode($turns);

    $history = \Zippio_Zia_Chat::parse_history_from_request();

    $this->assertCount(\Zippio_Zia_Chat::CHAT_HISTORY_MAX_TURNS, $history);
    $this->assertSame('Turn 4', $history[0]['content']);
    $this->assertSame('Turn 15', $history[\Zippio_Zia_Chat::CHAT_HISTORY_MAX_TURNS - 1]['content']);
  }

  public function test_resolve_support_url_falls_back_to_support_mailto_when_proxy_is_unreachable(): void {
    $this->assertSame('mailto:support@zippio.com.au', \Zippio_Zia_Chat::resolve_support_url());
  }

  public function test_support_label_for_mailto_uses_address_from_proxy_config(): void {
    $label = \Zippio_Zia_Chat::support_label_for_mailto('mailto:ops@example.com');

    $this->assertStringContainsString('ops@example.com', $label);
  }

  public function test_validated_screenshot_rejects_file_over_five_mb(): void {
    $path = sys_get_temp_dir().'/zia-chat-oversize-'.uniqid('', true).'.png';
    file_put_contents($path, "\x89PNG\r\n\x1a\n".str_repeat('a', 5_242_880));
    zippio_test_register_uploaded_file($path);

    $result = \Zippio_Zia_Chat::validated_screenshot([
      'error' => UPLOAD_ERR_OK,
      'tmp_name' => $path,
      'size' => strlen(file_get_contents($path)),
    ]);

    $this->assertInstanceOf(\WP_Error::class, $result);
    $this->assertSame('screenshot_invalid', $result->get_error_code());

    @unlink($path);
    zippio_test_reset_uploaded_files();
  }

  public function test_validated_screenshot_rejects_invalid_type(): void {
    $path = sys_get_temp_dir().'/zia-chat-invalid-'.uniqid('', true).'.bin';
    file_put_contents($path, 'not-an-image');
    zippio_test_register_uploaded_file($path);

    $result = \Zippio_Zia_Chat::validated_screenshot([
      'error' => UPLOAD_ERR_OK,
      'tmp_name' => $path,
      'size' => 12,
    ]);

    $this->assertInstanceOf(\WP_Error::class, $result);
    $this->assertSame('screenshot_invalid', $result->get_error_code());

    @unlink($path);
    zippio_test_reset_uploaded_files();
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_send_forwards_valid_png_screenshot_in_proxy_multipart(): void {
    if (!defined('ZIPPIO_VERSION')) {
      define('ZIPPIO_VERSION', '1.0.8');
    }
    if (!defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
      define('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL', 'https://proxy.example.com/api/external/servicem8');
    }

    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', true);
    $this->assertIsString($png);

    $path = sys_get_temp_dir().'/zia-chat-screenshot-'.uniqid('', true).'.png';
    file_put_contents($path, $png);
    zippio_test_register_uploaded_file($path);

    $screenshot = \Zippio_Zia_Chat::validated_screenshot([
      'error' => UPLOAD_ERR_OK,
      'tmp_name' => $path,
      'size' => strlen($png),
    ]);
    $this->assertIsArray($screenshot);

    zippio_test_configure_proxy_install_auth('https://crm.example.com');
    zippio_test_set_remote_post_response(['reply' => 'Thanks for the screenshot.']);

    $result = \Zippio_Zia_Chat::send('See attached', \Zippio_Zia_Chat::build_live_context(), [], [$screenshot]);
    $this->assertSame('Thanks for the screenshot.', $result['reply']);

    $request = zippio_test_get_last_remote_post();
    $body = (string) ($request['args']['body'] ?? '');
    $this->assertStringContainsString('multipart/form-data', (string) ($request['args']['headers']['Content-Type'] ?? ''));
    $this->assertStringContainsString('name="screenshot"', $body);
    $this->assertStringContainsString('filename=', $body);
    $this->assertStringContainsString("\x89PNG\r\n\x1a\n", $body);

    @unlink($path);
    zippio_test_reset_uploaded_files();
  }

  public function test_setup_first_open_instruction_uses_current_wizard_step_label(): void {
    zippio_test_set_option('zippio_setup_wizard', [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
      'current_step' => 2,
    ]);

    $line = \Zippio_Zia_Chat::setup_first_open_instruction();
    $this->assertStringContainsString('Create your first form', $line);
  }

  public function test_website_first_open_instruction_mentions_wordpress_version_and_at_a_glance(): void {
    $line = \Zippio_Zia_Chat::website_first_open_instruction();
    $this->assertStringContainsString('WordPress version', $line);
    $this->assertStringContainsString('At a Glance', $line);
  }
}