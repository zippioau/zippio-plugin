<?php

use App\Models\GoogleApiSetting;
use App\Models\ProxyAlertSetting;
use App\Models\ServiceM8Setting;
use App\Models\SmtpSetting;
use App\Models\ZiaSetting;
use App\Services\DevelopmentSettingsFromEnvService;
use Database\Seeders\DevelopmentSettingsFromEnvSeeder;

describe('DevelopmentSettingsFromEnvSeeder', function () {
  /** @var list<string> */
  $envKeys = [
    'GOOGLE_API_KEY',
    'GOOGLE_API_PLACES_ENABLED',
    'GOOGLE_API_MIN_BALANCE_THRESHOLD',
    'GOOGLE_API_BALANCE_NOTIFICATION_EMAIL',
    'GOOGLE_API_BALANCE_NOTIFICATIONS_ENABLED',
    'SERVICEM8_APP_ID',
    'SERVICEM8_CLIENT_SECRET',
    'SERVICEM8_OAUTH_ENABLED',
    'MAIL_HOST',
    'MAIL_PORT',
    'MAIL_USERNAME',
    'MAIL_PASSWORD',
    'MAIL_FROM_ADDRESS',
    'MAIL_FROM_NAME',
    'PROXY_ALERT_RECIPIENTS',
    'PROXY_ALERT_THROTTLE_MINUTES',
    'ZIA_LLM_API_KEY',
    'ZIA_LLM_API_URL',
    'ZIA_LLM_API_FORMAT',
    'ZIA_LLM_MODEL_ID',
    'ZIA_SUPPORT_EMAIL',
    'ZIA_INSTALL_EMAIL',
    'ZIA_INSTALL_CHECKOUT_URL',
    'ZIA_WEBSITES_SEO_URL',
    'ZIA_CONTACT_URL',
    'ZIA_WAITLIST_EMAIL',
    'ZIA_WEBSITE_QUOTE_RECIPIENTS',
    'ZIA_MARKETING_CORS_ORIGINS',
    'ZIA_PRICE_CURRENCY',
    'ZIA_PRICE_SUBSCRIPTION_MONTHLY',
    'ZIA_PRICE_SUBSCRIPTION_YEARLY',
    'ZIA_PRICE_INSTALL',
    'ZIA_PRICE_WEBSITE_QUOTE_FROM',
  ];

  afterEach(function () use ($envKeys) {
    setDevelopmentEnvForTest(array_fill_keys($envKeys, null));
  });

  it('does not apply settings while the automated test suite is running', function () {
    setDevelopmentEnvForTest(['MAIL_HOST' => 'seeded-smtp.example.com']);

    $this->seed(DevelopmentSettingsFromEnvSeeder::class);

    expect(SmtpSetting::current()->host)->toBeNull();
  });

  it('populates admin settings from env in local development', function () {
    setDevelopmentEnvForTest([
      'GOOGLE_API_KEY' => 'dev-google-key',
      'GOOGLE_API_PLACES_ENABLED' => 'true',
      'GOOGLE_API_MIN_BALANCE_THRESHOLD' => '25.50',
      'GOOGLE_API_BALANCE_NOTIFICATION_EMAIL' => 'balance@example.com',
      'GOOGLE_API_BALANCE_NOTIFICATIONS_ENABLED' => 'true',
      'SERVICEM8_APP_ID' => 'servicem8-app',
      'SERVICEM8_CLIENT_SECRET' => 'servicem8-secret',
      'SERVICEM8_OAUTH_ENABLED' => 'true',
      'MAIL_HOST' => 'smtp.dev.example.com',
      'MAIL_PORT' => '587',
      'MAIL_USERNAME' => 'smtp-user',
      'MAIL_PASSWORD' => 'smtp-pass',
      'MAIL_FROM_ADDRESS' => 'noreply@dev.example.com',
      'MAIL_FROM_NAME' => 'Dev Proxy',
      'PROXY_ALERT_RECIPIENTS' => 'ops@example.com, alerts@example.com',
      'PROXY_ALERT_THROTTLE_MINUTES' => '30',
      'ZIA_LLM_API_KEY' => 'zia-llm-key',
      'ZIA_LLM_API_URL' => 'https://api.anthropic.com/v1/messages',
      'ZIA_LLM_API_FORMAT' => 'anthropic_messages',
      'ZIA_LLM_MODEL_ID' => 'claude-test-model',
      'ZIA_SUPPORT_EMAIL' => 'support@dev.example.com',
      'ZIA_INSTALL_EMAIL' => 'install@dev.example.com',
      'ZIA_INSTALL_CHECKOUT_URL' => 'https://checkout.dev.example.com',
      'ZIA_WEBSITES_SEO_URL' => 'https://zippio.dev.example.com/websites-seo/',
      'ZIA_CONTACT_URL' => 'https://zippio.dev.example.com/contact/',
      'ZIA_WAITLIST_EMAIL' => 'waitlist@dev.example.com',
      'ZIA_WEBSITE_QUOTE_RECIPIENTS' => 'quotes@dev.example.com',
      'ZIA_MARKETING_CORS_ORIGINS' => 'http://localhost:8000,https://zippio.com.au',
      'ZIA_PRICE_CURRENCY' => 'aud',
      'ZIA_PRICE_SUBSCRIPTION_MONTHLY' => '19',
      'ZIA_PRICE_SUBSCRIPTION_YEARLY' => '189',
      'ZIA_PRICE_INSTALL' => '299',
      'ZIA_PRICE_WEBSITE_QUOTE_FROM' => '1500',
    ]);

    app(DevelopmentSettingsFromEnvService::class)->apply();

    $google = GoogleApiSetting::current()->fresh();
    expect($google->google_api_key)->toBe('dev-google-key')
      ->and($google->places_enabled)->toBeTrue()
      ->and((string) $google->min_balance_threshold)->toBe('25.50')
      ->and($google->balance_notification_email)->toBe('balance@example.com')
      ->and($google->balance_notifications_enabled)->toBeTrue();

    $serviceM8 = ServiceM8Setting::current()->fresh();
    expect($serviceM8->app_id)->toBe('servicem8-app')
      ->and($serviceM8->client_secret)->toBe('servicem8-secret')
      ->and($serviceM8->oauth_enabled)->toBeTrue();

    $smtp = SmtpSetting::current()->fresh();
    expect($smtp->host)->toBe('smtp.dev.example.com')
      ->and($smtp->port)->toBe(587)
      ->and($smtp->username)->toBe('smtp-user')
      ->and($smtp->password)->toBe('smtp-pass')
      ->and($smtp->from_address)->toBe('noreply@dev.example.com')
      ->and($smtp->from_name)->toBe('Dev Proxy');

    $alerts = ProxyAlertSetting::current()->fresh();
    expect($alerts->configuredRecipientEmails())->toBe(['ops@example.com', 'alerts@example.com'])
      ->and($alerts->throttle_minutes)->toBe(30);

    $zia = ZiaSetting::current()->fresh();
    expect($zia->llm_api_key)->toBe('zia-llm-key')
      ->and($zia->llm_api_url)->toBe('https://api.anthropic.com/v1/messages')
      ->and($zia->llm_api_format)->toBe('anthropic_messages')
      ->and($zia->llm_model_id)->toBe('claude-test-model')
      ->and($zia->support_email)->toBe('support@dev.example.com')
      ->and($zia->install_email)->toBe('install@dev.example.com')
      ->and($zia->install_checkout_url)->toBe('https://checkout.dev.example.com')
      ->and($zia->websites_seo_url)->toBe('https://zippio.dev.example.com/websites-seo/')
      ->and($zia->contact_url)->toBe('https://zippio.dev.example.com/contact/')
      ->and($zia->waitlist_email)->toBe('waitlist@dev.example.com')
      ->and($zia->website_quote_recipients)->toBe(['quotes@dev.example.com'])
      ->and($zia->marketing_cors_origins)->toBe(['http://localhost:8000', 'https://zippio.com.au'])
      ->and($zia->price_currency)->toBe('aud')
      ->and((float) $zia->price_subscription_monthly)->toBe(19.0)
      ->and((float) $zia->price_subscription_yearly)->toBe(189.0)
      ->and((float) $zia->price_wordpress_tune_up)->toBe(299.0)
      ->and((float) $zia->price_professional_install)->toBe(299.0)
      ->and((float) $zia->price_website_quote_from)->toBe(1500.0);
  });
});