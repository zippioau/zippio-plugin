<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_ServiceM8_OAuth_Tokens;

/**
 * @covers Zippio_CRM_Factory
 * @covers Zippio_ServiceM8_Handler
 */
class CrmFactoryTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_fs_stub();
    zippio_test_reset_options();
  }

  protected function tearDown(): void {
    zippio_test_reset_fs_stub();
    zippio_test_reset_options();
    parent::tearDown();
  }

  public function test_servicem8_handler_implements_crm_handler_interface(): void {
    $handler = new \Zippio_ServiceM8_Handler(new \Zippio_ServiceM8_Api_Client('test-token'));

    $this->assertInstanceOf(\Zippio_CRM_Handler::class, $handler);
    $this->assertInstanceOf(\Zippio_CRM_Metadata_Provider::class, $handler);
  }

  public function test_servicem8_handler_accepts_injected_client(): void {
    $client = new \Zippio_ServiceM8_Api_Client('injected-token');
    $handler = new \Zippio_ServiceM8_Handler($client);

    $this->assertInstanceOf(\Zippio_ServiceM8_Handler::class, $handler);
  }

  public function test_create_servicem8_client_reads_oauth_access_token_when_connected(): void {
    $tokens = new Zippio_ServiceM8_OAuth_Tokens();
    $tokens->store_tokens([
      'access_token' => 'configured-sm8-token',
      'refresh_token' => 'configured-sm8-refresh',
      'expires_at' => time() + 3600,
      'scope' => 'read_staff',
    ]);

    $client = \Zippio_CRM_Factory::create_servicem8_client();

    $this->assertTrue($client->is_authenticated());
  }

  public function test_create_servicem8_client_returns_unauthenticated_client_when_not_connected(): void {
    $client = \Zippio_CRM_Factory::create_servicem8_client();

    $this->assertFalse($client->is_authenticated());
  }

  public function test_create_servicem8_client_uses_oauth_refresher_when_disconnected_but_refresh_token_remains(): void {
    $tokens = new Zippio_ServiceM8_OAuth_Tokens();
    $tokens->store_tokens([
      'access_token' => 'stale-access',
      'refresh_token' => 'stored-refresh',
      'expires_at' => time() + 3600,
      'scope' => 'read_staff',
    ]);
    $tokens->mark_disconnected('refresh_failed');

    $client = \Zippio_CRM_Factory::create_servicem8_client();

    $this->assertTrue($client->is_authenticated());
  }

  public function test_create_for_form_returns_null_when_servicem8_disabled(): void {
    zippio_test_configure_active_license();

    $form = [
      'servicem8' => json_encode(['enabled' => false]),
    ];

    $this->assertNull(\Zippio_CRM_Factory::create_for_form($form));
  }

  public function test_create_for_form_returns_null_when_servicem8_missing(): void {
    zippio_test_configure_active_license();

    $this->assertNull(\Zippio_CRM_Factory::create_for_form([]));
  }

  public function test_create_for_form_returns_null_when_license_inactive(): void {
    $form = [
      'servicem8' => ['enabled' => true],
    ];

    $this->assertNull(\Zippio_CRM_Factory::create_for_form($form));
  }

  public function test_create_for_form_returns_handler_when_servicem8_enabled(): void {
    zippio_test_configure_active_license();

    $form = [
      'servicem8' => ['enabled' => true],
    ];

    $handler = \Zippio_CRM_Factory::create_for_form($form);

    $this->assertInstanceOf(\Zippio_CRM_Handler::class, $handler);
    $this->assertInstanceOf(\Zippio_ServiceM8_Handler::class, $handler);
  }

  public function test_create_for_form_decodes_json_servicem8_config(): void {
    zippio_test_configure_active_license();

    $form = [
      'servicem8' => json_encode(['enabled' => true]),
    ];

    $handler = \Zippio_CRM_Factory::create_for_form($form);

    $this->assertInstanceOf(\Zippio_CRM_Handler::class, $handler);
  }
}
