<?php

use App\Models\ZiaSetting;
use Illuminate\Support\Facades\Http;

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
      ->assertJsonPath('data.support_email', 'support@zippio.com.au')
      ->assertJsonPath('data.waitlist_email', 'info@zippio.com.au')
      ->assertJsonPath('data.website_quote_recipients', [
        'info@zippio.com.au',
        'info@tradeseo.com.au',
      ])
      ->assertJsonPath('data.price_wordpress_tune_up', '299.00')
      ->assertJsonPath('data.price_professional_install', '299.00')
      ->assertJsonPath('data.price_subscription_monthly', '19.00');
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

  it('updates catalogue prices for users with update permission', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/zia-settings', [
      'price_wordpress_tune_up' => 310,
      'price_professional_install' => 300,
      'price_website_quote_from' => 2000,
      'price_subscription_monthly' => 18,
    ]);

    $response->assertOk()
      ->assertJsonPath('data.price_wordpress_tune_up', '310.00')
      ->assertJsonPath('data.price_professional_install', '300.00')
      ->assertJsonPath('data.price_website_quote_from', '2000.00')
      ->assertJsonPath('data.price_subscription_monthly', '18.00');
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

  it('requires authentication to test the LLM connection', function () {
    $response = $this->postJson('/api/zia-settings/test-llm', [
      'llm_api_format' => ZiaSetting::LLM_API_FORMAT_ANTHROPIC_MESSAGES,
      'llm_api_url' => ZiaSetting::DEFAULT_ANTHROPIC_MESSAGES_API_URL,
      'llm_model_id' => ZiaSetting::DEFAULT_LLM_MODEL_ID,
    ]);

    $response->assertUnauthorized();
  });

  it('forbids users without update permission from testing the LLM', function () {
    $user = createApiUser(['operator']);
    actingAsApiUser($user);

    $response = $this->postJson('/api/zia-settings/test-llm', [
      'llm_api_format' => ZiaSetting::LLM_API_FORMAT_ANTHROPIC_MESSAGES,
      'llm_api_url' => ZiaSetting::DEFAULT_ANTHROPIC_MESSAGES_API_URL,
      'llm_model_id' => ZiaSetting::DEFAULT_LLM_MODEL_ID,
    ]);

    $response->assertForbidden();
  });

  it('tests the anthropic LLM using stored credentials and unsaved URL values', function () {
    $customApiUrl = 'https://proxy.example.com/v1/messages';

    Http::fake([
      $customApiUrl => Http::response([
        'content' => [
          ['type' => 'text', 'text' => 'OK'],
        ],
      ], 200),
    ]);

    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->postJson('/api/zia-settings/test-llm', [
      'llm_api_format' => ZiaSetting::LLM_API_FORMAT_ANTHROPIC_MESSAGES,
      'llm_api_url' => $customApiUrl,
      'llm_model_id' => 'claude-test-model',
    ]);

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('reply_preview', 'OK');

    Http::assertSent(function ($request) use ($customApiUrl) {
      return $request->url() === $customApiUrl
        && $request->hasHeader('x-api-key', 'zia-llm-api-key-value')
        && ($request->data()['model'] ?? null) === 'claude-test-model';
    });
  });

  it('returns the upstream LLM error body when the openai-compatible test fails', function () {
    $apiUrl = 'https://api-llm.example.com/v1/chat/completions';

    Http::fake([
      $apiUrl => Http::response([
        'error' => [
          'message' => 'Model not found in catalog',
        ],
      ], 404),
    ]);

    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->postJson('/api/zia-settings/test-llm', [
      'llm_api_format' => ZiaSetting::LLM_API_FORMAT_OPENAI_CHAT_COMPLETIONS,
      'llm_api_url' => $apiUrl,
      'llm_model_id' => 'unknown-model',
    ]);

    $response->assertUnprocessable()
      ->assertJsonPath('success', false)
      ->assertJsonPath('message', 'LLM API returned HTTP 404: Model not found in catalog');
  });

  it('returns a validation error when the LLM test request is missing required fields', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->postJson('/api/zia-settings/test-llm', []);

    $response->assertUnprocessable()
      ->assertJsonValidationErrors(['llm_api_url', 'llm_api_format', 'llm_model_id']);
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
      ->and($settings->support_email)->toBe(ZiaSetting::DEFAULT_SUPPORT_EMAIL)
      ->and($settings->marketing_cors_origins)->toBe(ZiaSetting::DEFAULT_MARKETING_CORS_ORIGINS);
  });

  it('rejects install_checkout_url values that do not use http or https', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/zia-settings', [
      'install_checkout_url' => 'file:///etc/passwd',
    ]);

    $response->assertUnprocessable()
      ->assertJsonValidationErrors(['install_checkout_url']);
  });

  it('stores a website install checkout url for users with update permission', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $checkoutUrl = 'https://checkout.freemius.com/zippio/';

    $response = $this->putJson('/api/zia-settings', [
      'install_checkout_url' => $checkoutUrl,
    ]);

    $response->assertOk()
      ->assertJsonPath('data.install_checkout_url', $checkoutUrl);

    expect(ZiaSetting::current()->install_checkout_url)->toBe($checkoutUrl);
  });

  it('clears the install checkout url when update sends an empty value', function () {
    configureZiaSettings(['install_checkout_url' => 'https://checkout.example.com/']);

    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/zia-settings', [
      'install_checkout_url' => '',
    ]);

    $response->assertOk()
      ->assertJsonPath('data.install_checkout_url', null);

    expect(ZiaSetting::current()->install_checkout_url)->toBeNull();
  });

  it('stores a websites seo url for users with update permission', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $websitesUrl = 'https://zippio.com.au/websites-seo/';

    $response = $this->putJson('/api/zia-settings', [
      'websites_seo_url' => $websitesUrl,
    ]);

    $response->assertOk()
      ->assertJsonPath('data.websites_seo_url', $websitesUrl);

    expect(ZiaSetting::current()->websites_seo_url)->toBe($websitesUrl);
  });

  it('rejects contact_url values that do not use http or https', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/zia-settings', [
      'contact_url' => 'javascript:alert(1)',
    ]);

    $response->assertUnprocessable()
      ->assertJsonValidationErrors(['contact_url']);
  });

  it('stores a website contact url for users with update permission', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $contactUrl = 'https://zippio.com.au/contact/';

    $response = $this->putJson('/api/zia-settings', [
      'contact_url' => $contactUrl,
    ]);

    $response->assertOk()
      ->assertJsonPath('data.contact_url', $contactUrl);

    expect(ZiaSetting::current()->contact_url)->toBe($contactUrl);
  });

  it('clears the contact url when update sends an empty value', function () {
    configureZiaSettings(['contact_url' => 'https://zippio.com.au/contact/']);

    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/zia-settings', [
      'contact_url' => '',
    ]);

    $response->assertOk()
      ->assertJsonPath('data.contact_url', null);

    expect(ZiaSetting::current()->contact_url)->toBeNull();
  });
});