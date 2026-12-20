<?php

use App\Models\ZiaSetting;

describe('Zia settings admin API', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
    configureZiaSettings();
  });

  it('requires authentication to view settings', function () {
    $response = $this->getJson('/api/zia-settings');

    $response->assertUnauthorized();
  });

  it('forbids users without show permission', function () {
    $user = createApiUser(['operator']);
    actingAsApiUser($user);

    $response = $this->getJson('/api/zia-settings');

    $response->assertForbidden();
  });

  it('returns settings for users with show permission', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->getJson('/api/zia-settings');

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.has_llm_api_key', true)
      ->assertJsonPath('data.llm_api_key', 'zia-llm-api-key-value')
      ->assertJsonPath('data.llm_api_url', ZiaSetting::DEFAULT_ANTHROPIC_MESSAGES_API_URL)
      ->assertJsonPath('data.llm_api_format', ZiaSetting::LLM_API_FORMAT_ANTHROPIC_MESSAGES)
      ->assertJsonPath('data.llm_model_id', ZiaSetting::DEFAULT_LLM_MODEL_ID)
      ->assertJsonPath('data.website_daily_cap', 20)
      ->assertJsonPath('data.plugin_setup_daily_cap', 30)
      ->assertJsonPath('data.plugin_post_setup_daily_cap', 5)
      ->assertJsonPath('data.support_email', 'info@zippio.com.au')
      ->assertJsonPath('data.waitlist_email', 'info@zippio.com.au')
      ->assertJsonPath('data.website_quote_recipients', [
        'info@zippio.com.au',
        'info@tradeseo.com.au',
      ]);
  });

  it('rejects llm_api_url values that do not use http or https', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/zia-settings', [
      'llm_api_url' => 'file:///etc/passwd',
    ]);

    $response->assertUnprocessable()
      ->assertJsonValidationErrors(['llm_api_url']);
  });

  it('forbids users without update permission', function () {
    $user = createApiUser(['operator']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/zia-settings', [
      'website_daily_cap' => 15,
    ]);

    $response->assertForbidden();
  });

  it('updates settings for users with update permission', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $customApiUrl = 'https://proxy.example.com/v1/messages';

    $response = $this->putJson('/api/zia-settings', [
      'website_daily_cap' => 25,
      'llm_api_format' => ZiaSetting::LLM_API_FORMAT_OPENAI_CHAT_COMPLETIONS,
      'llm_api_url' => $customApiUrl,
      'llm_model_id' => 'claude-test-model',
    ]);

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.website_daily_cap', 25)
      ->assertJsonPath('data.llm_api_url', $customApiUrl)
      ->assertJsonPath('data.llm_api_format', ZiaSetting::LLM_API_FORMAT_OPENAI_CHAT_COMPLETIONS)
      ->assertJsonPath('data.llm_model_id', 'claude-test-model')
      ->assertJsonPath('data.llm_api_key', 'zia-llm-api-key-value');

    $settings = ZiaSetting::current();
    expect($settings->website_daily_cap)->toBe(25)
      ->and($settings->llm_api_url)->toBe($customApiUrl)
      ->and($settings->llm_api_format)->toBe(ZiaSetting::LLM_API_FORMAT_OPENAI_CHAT_COMPLETIONS)
      ->and($settings->llm_model_id)->toBe('claude-test-model');
  });

  it('leaves the stored LLM key unchanged when update sends an empty key', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/zia-settings', [
      'llm_api_key' => '',
      'website_daily_cap' => 18,
    ]);

    $response->assertOk()
      ->assertJsonPath('data.has_llm_api_key', true)
      ->assertJsonPath('data.website_daily_cap', 18);

    expect(ZiaSetting::current()->llm_api_key)->toBe('zia-llm-api-key-value');
  });

  it('stores seeded defaults when settings are first created', function () {
    ZiaSetting::query()->delete();

    $settings = ZiaSetting::current();

    expect($settings->llm_api_url)->toBe(ZiaSetting::DEFAULT_ANTHROPIC_MESSAGES_API_URL)
      ->and($settings->llm_api_format)->toBe(ZiaSetting::LLM_API_FORMAT_ANTHROPIC_MESSAGES)
      ->and($settings->llm_model_id)->toBe(ZiaSetting::DEFAULT_LLM_MODEL_ID)
      ->and($settings->website_daily_cap)->toBe(20)
      ->and($settings->plugin_setup_daily_cap)->toBe(30)
      ->and($settings->plugin_post_setup_daily_cap)->toBe(5)
      ->and($settings->waitlist_email)->toBe('info@zippio.com.au')
      ->and($settings->website_quote_recipients)->toBe([
        'info@zippio.com.au',
        'info@tradeseo.com.au',
      ])
      ->and($settings->marketing_cors_origins)->toBe(ZiaSetting::DEFAULT_MARKETING_CORS_ORIGINS);
  });
});