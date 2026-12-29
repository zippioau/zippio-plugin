<?php

use App\Models\GoogleApiSetting;
use App\Models\ServiceM8Setting;
use App\Models\SmtpSetting;
use App\Models\ZiaSetting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Laravel\Passport\Passport;
use Tests\TestCase;

pest()->extend(TestCase::class)
  ->use(RefreshDatabase::class)
  ->beforeEach(function () {
    ensurePassportKeysExist();
  })
  ->in('Feature');

pest()->extend(TestCase::class)
  ->in('Unit');

function seedRolesAndPermissions(): void
{
  test()->seed(RolesAndPermissionsSeeder::class);
}

function createApiUser(array $roles = ['operator']): User
{
  $user = User::factory()->create();
  $user->syncRoles($roles);

  return $user;
}

function passportTestKeys(): array
{
  static $cached = null;

  if (is_array($cached)) {
    return $cached;
  }

  $key = openssl_pkey_new([
    'private_key_bits' => 2048,
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
  ]);

  if ($key === false) {
    throw new RuntimeException('Unable to generate Passport encryption keys for tests.');
  }

  openssl_pkey_export($key, $privateKey);
  $details = openssl_pkey_get_details($key);
  $publicKey = $details['key'] ?? null;

  if (! is_string($privateKey) || ! is_string($publicKey)) {
    throw new RuntimeException('Unable to export Passport encryption keys for tests.');
  }

  $cached = [
    'private' => $privateKey,
    'public' => $publicKey,
  ];

  return $cached;
}

function ensurePassportKeysExist(): void
{
  Passport::$validateKeyPermissions = false;

  $keys = passportTestKeys();
  Config::set('passport.private_key', $keys['private']);
  Config::set('passport.public_key', $keys['public']);
}

function actingAsApiUser(User $user): void
{
  ensurePassportKeysExist();
  Passport::actingAs($user);
}

function ensurePersonalAccessClientExists(): void
{
  Artisan::call('passport:client', ['--personal' => true, '--no-interaction' => true]);
}

function proxyGooglePath(string $path): string
{
  $prefix = trim((string) config('external.route_prefix'), '/');

  return '/'.$prefix.'/proxy/google/'.ltrim($path, '/');
}

function proxyZiaPluginChatPath(): string
{
  $prefix = trim((string) config('external.route_prefix'), '/');

  return '/'.$prefix.'/proxy/zia/plugin-chat';
}

function proxyZiaPluginConfigPath(): string
{
  $prefix = trim((string) config('external.route_prefix'), '/');

  return '/'.$prefix.'/proxy/zia/plugin-config';
}

function proxyZiaWebsiteChatPath(): string
{
  $prefix = trim((string) config('external.route_prefix'), '/');

  return '/'.$prefix.'/proxy/zia/website-chat';
}

function proxyZiaWebsiteConfigPath(): string
{
  $prefix = trim((string) config('external.route_prefix'), '/');

  return '/'.$prefix.'/proxy/zia/website-config';
}

function ziaWebsiteVisitorToken(string $visitorId): string
{
  return app(\App\Services\ZiaWebsiteVisitorTokenService::class)->issueToken($visitorId);
}

function proxyZiaWebsiteWaitlistPath(): string
{
  $prefix = trim((string) config('external.route_prefix'), '/');

  return '/'.$prefix.'/proxy/zia/website-waitlist';
}

function proxyZiaPluginWaitlistPath(): string
{
  $prefix = trim((string) config('external.route_prefix'), '/');

  return '/'.$prefix.'/proxy/zia/plugin-waitlist';
}

function proxyZiaWebsiteQuotePath(): string
{
  $prefix = trim((string) config('external.route_prefix'), '/');

  return '/'.$prefix.'/proxy/zia/website-quote';
}

/**
 * @param  array<string, mixed>  $payload
 * @return array<string, string>
 */
function ziaPluginChatAuthHeaders(array $payload): array
{
  return zippioInstallAuthHeaders('POST', 'zia/plugin-chat', $payload);
}

/**
 * @return array<string, string>
 */
function ziaPluginConfigAuthHeaders(): array
{
  return zippioInstallAuthHeaders('GET', 'zia/plugin-config', []);
}

/**
 * @param  array<string, mixed>  $payload
 * @return array<string, string>
 */
function ziaPluginWaitlistAuthHeaders(array $payload): array
{
  return zippioInstallAuthHeaders('POST', 'zia/plugin-waitlist', $payload);
}

function servicem8OAuthPath(string $path): string
{
  $prefix = trim((string) config('external.route_prefix'), '/');

  return '/'.$prefix.'/servicem8/oauth/'.ltrim($path, '/');
}

/**
 * @return array{
 *   return_url: string,
 *   site_url: string,
 *   ts: int,
 *   sig: string,
 *   install_id: int,
 *   install_uid: string,
 * }
 */
function servicem8InstallConnectQuery(
  string $returnUrl,
  string $siteUrl,
  ?int $timestamp = null,
  int $installId = 12345,
  string $installUid = '0123456789abcdef0123456789abcdef',
  string $installSecret = 'sk_install_secret_for_tests',
): array {
  $timestamp ??= time();

  /** @var \App\Services\ZippioInstallAuthService $service */
  $service = app(\App\Services\ZippioInstallAuthService::class);
  $canonical = $service->canonicalString(
    'GET',
    'oauth/connect',
    '',
    $timestamp,
    (string) $installId,
    $siteUrl,
  );
  $signature = $service->signCanonicalString($canonical, $installSecret);

  return [
    'return_url' => $returnUrl,
    'site_url' => $siteUrl,
    'ts' => $timestamp,
    'sig' => $signature,
    'install_id' => $installId,
    'install_uid' => $installUid,
  ];
}

function configureServiceM8Settings(array $attributes = []): ServiceM8Setting
{
  $defaults = [
    'app_id' => 'servicem8-app-id',
    'client_secret' => 'servicem8-client-secret-value',
    'oauth_enabled' => false,
  ];

  $settings = ServiceM8Setting::current();
  $settings->fill(array_merge($defaults, $attributes));
  $settings->save();

  return $settings->fresh();
}

function configureZiaSettings(array $attributes = []): ZiaSetting
{
  $defaults = [
    'llm_api_key' => 'zia-llm-api-key-value',
    'llm_api_url' => ZiaSetting::DEFAULT_ANTHROPIC_MESSAGES_API_URL,
    'llm_api_format' => ZiaSetting::LLM_API_FORMAT_ANTHROPIC_MESSAGES,
    'llm_model_id' => ZiaSetting::DEFAULT_LLM_MODEL_ID,
    'website_daily_cap' => 20,
    'plugin_setup_daily_cap' => 30,
    'plugin_post_setup_daily_cap' => 5,
    'support_email' => 'support@zippio.com.au',
    'install_email' => 'info@zippio.com.au',
    'waitlist_email' => 'info@zippio.com.au',
    'website_quote_recipients' => [
      'info@zippio.com.au',
      'info@tradeseo.com.au',
    ],
    'marketing_cors_origins' => ZiaSetting::DEFAULT_MARKETING_CORS_ORIGINS,
    'price_currency' => 'aud',
    'price_subscription_monthly' => 19,
    'price_subscription_yearly' => 189,
    'price_wordpress_tune_up' => 299,
    'price_professional_install' => 299,
    'price_website_quote_from' => 1500,
  ];

  $settings = ZiaSetting::current();
  $settings->fill(array_merge($defaults, $attributes));
  $settings->save();

  return $settings->fresh();
}

function configureSmtpSettings(array $attributes = []): SmtpSetting
{
  $defaults = [
    'host' => 'smtp.example.com',
    'port' => 465,
    'username' => 'smtp-user',
    'password' => 'smtp-password-value',
    'from_address' => 'noreply@example.com',
    'from_name' => 'Zippio Proxy',
  ];

  $settings = SmtpSetting::current();
  $settings->fill(array_merge($defaults, $attributes));
  $settings->save();

  app(\App\Services\SmtpMailConfigService::class)->applyFromDatabase();

  return $settings->fresh();
}

function configureGoogleApiSettings(array $attributes = []): GoogleApiSetting
{
  $defaults = [
    'google_api_key' => 'google-api-key-value-here',
    'places_enabled' => true,
  ];

  $settings = GoogleApiSetting::current();
  $settings->fill(array_merge($defaults, $attributes));
  $settings->save();

  return $settings->fresh();
}

function googlePlacesAuthHeaders(string $path, array $payload): array
{
  return zippioInstallAuthHeaders('POST', $path, $payload);
}

function configureZippioInstallAuthForFeatureTests(): void
{
  Config::set('cache.default', 'array');
  \Illuminate\Support\Facades\Cache::flush();

  Config::set('freemius.product_id', 9001);
  Config::set('freemius.api.bearer_token', 'bearer-test');
  Config::set('freemius.api.base_url', 'https://api.freemius.com');
  Config::set('zippio.install_auth_replay_cache_seconds', 0);
  Config::set('zippio.install_auth_cache_seconds', 120);
}

/**
 * @return array<string, mixed>
 */
function freemiusInstallPayloadForFeature(
  int $installId = 12345,
  string $siteUrl = 'https://crm.example.com',
  string $installSecret = 'sk_install_secret_for_tests',
): array
{
  return [
    'id' => (string) $installId,
    'url' => $siteUrl,
    'secret_key' => $installSecret,
    'license_id' => '99',
  ];
}

/**
 * @return array<string, mixed>
 */
function freemiusLicensePayloadForFeature(): array
{
  return [
    'is_cancelled' => false,
    'expiration' => null,
  ];
}

/**
 * @return \Closure(\Illuminate\Http\Client\Request): (\GuzzleHttp\Promise\PromiseInterface|\Illuminate\Http\Client\Response|null)
 */
function freemiusHttpFakeHandler(): Closure
{
  return function ($request) {
    $url = $request->url();

    if (preg_match('#/installs/(\d+)/licenses\.json#', $url, $matches) === 1) {
      return \Illuminate\Support\Facades\Http::response([
        'licenses' => [
          array_merge(freemiusLicensePayloadForFeature(), ['id' => '99']),
        ],
      ], 200);
    }

    if (preg_match('#/installs/(\d+)/license#', $url) === 1) {
      return \Illuminate\Support\Facades\Http::response(freemiusLicensePayloadForFeature(), 200);
    }

    if (preg_match('#/installs/(\d+)(?:\.json)(?:\?|$)#', $url, $matches) === 1) {
      $installId = (int) $matches[1];

      return \Illuminate\Support\Facades\Http::response(
        freemiusInstallPayloadForFeature(
          $installId,
          $installId === 67890 ? 'https://other-crm.example.com' : 'https://crm.example.com',
          $installId === 67890 ? 'sk_other_install_secret' : 'sk_install_secret_for_tests',
        ),
        200,
      );
    }

    return \Illuminate\Support\Facades\Http::response('not found', 404);
  };
}

function fakeFreemiusApiForInstall(): void
{
  \Illuminate\Support\Facades\Http::fake([
    'api.freemius.com/*' => freemiusHttpFakeHandler(),
  ]);
}

/**
 * Stub outbound HTTP for proxy feature tests without dropping the Freemius fake.
 *
 * @param  array<string, mixed>  $urlResponses  URL prefix or full URL => response or callback
 */
function fakeHttpWithFreemiusForProxy(array $urlResponses = []): void
{
  $freemius = freemiusHttpFakeHandler();

  \Illuminate\Support\Facades\Http::fake(function ($request) use ($urlResponses, $freemius) {
    $url = $request->url();

    foreach ($urlResponses as $pattern => $response) {
      $pattern = (string) $pattern;
      if ($url === $pattern || str_starts_with($url, $pattern)) {
        return is_callable($response) ? $response($request) : $response;
      }
    }

    if (str_contains($url, 'api.freemius.com')) {
      return $freemius($request);
    }

    return null;
  });
}

/**
 * Raw request body bytes for install-auth signing (matches Laravel postJson encoding).
 *
 * @param  array<string, mixed>  $payload
 */
function zippioInstallAuthRawBodyForPayload(array $payload): string
{
  return (string) json_encode($payload, JSON_THROW_ON_ERROR);
}

/**
 * @param  array<string, mixed>  $payload
 * @return array<string, string>
 */
function zippioInstallAuthHeaders(
  string $method,
  string $canonicalPath,
  array $payload,
  int $installId = 12345,
  string $siteUrl = 'https://crm.example.com',
  string $installSecret = 'sk_install_secret_for_tests',
  string $installUid = '0123456789abcdef0123456789abcdef',
): array {
  $productId = 9001;
  $timestamp = time();
  $rawBody = zippioInstallAuthRawBodyForPayload($payload);

  /** @var \App\Services\ZippioInstallAuthService $service */
  $service = app(\App\Services\ZippioInstallAuthService::class);
  $canonical = $service->canonicalString(
    $method,
    $canonicalPath,
    $rawBody,
    $timestamp,
    (string) $installId,
    $siteUrl,
  );
  $signature = $service->signCanonicalString($canonical, $installSecret);

  return [
    'X-Zippio-Product-Id' => (string) $productId,
    'X-Zippio-Install-Id' => (string) $installId,
    'X-Zippio-Install-Uid' => $installUid,
    'X-Zippio-Site-Url' => $siteUrl,
    'X-Zippio-Timestamp' => (string) $timestamp,
    'X-Zippio-Signature' => $signature,
    'Accept' => 'application/json',
    'Content-Type' => 'application/json',
  ];
}

/**
 * @return array<string, string>
 */
function ziaPluginChatMultipartAuthHeaders(): array
{
  $headers = ziaPluginChatAuthHeadersForRawBody('POST', 'zia/plugin-chat', '', null);
  unset($headers['Content-Type']);

  return $headers;
}

/**
 * @return array<string, string>
 */
function ziaPluginChatAuthHeadersForRawBody(
  string $method,
  string $canonicalPath,
  string $rawBody,
  ?string $multipartBoundary = null,
  int $installId = 12345,
  string $siteUrl = 'https://crm.example.com',
  string $installSecret = 'sk_install_secret_for_tests',
  string $installUid = '0123456789abcdef0123456789abcdef',
): array {
  $productId = 9001;
  $timestamp = time();

  /** @var \App\Services\ZippioInstallAuthService $service */
  $service = app(\App\Services\ZippioInstallAuthService::class);
  $canonical = $service->canonicalString(
    $method,
    $canonicalPath,
    $rawBody,
    $timestamp,
    (string) $installId,
    $siteUrl,
  );
  $signature = $service->signCanonicalString($canonical, $installSecret);

  $headers = [
    'X-Zippio-Product-Id' => (string) $productId,
    'X-Zippio-Install-Id' => (string) $installId,
    'X-Zippio-Install-Uid' => $installUid,
    'X-Zippio-Site-Url' => $siteUrl,
    'X-Zippio-Timestamp' => (string) $timestamp,
    'X-Zippio-Signature' => $signature,
    'Accept' => 'application/json',
  ];

  if ($multipartBoundary !== null && $multipartBoundary !== '') {
    $headers['Content-Type'] = 'multipart/form-data; boundary='.$multipartBoundary;
  } else {
    $headers['Content-Type'] = 'application/json';
  }

  return $headers;
}

function sampleGoogleServiceAccountCredentials(): array
{
  static $cached = null;

  if (is_array($cached)) {
    return $cached;
  }

  $key = openssl_pkey_new([
    'private_key_bits' => 2048,
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
  ]);

  openssl_pkey_export($key, $privateKey);

  $cached = [
    'type' => 'service_account',
    'project_id' => 'sample-project',
    'private_key_id' => 'key-id',
    'private_key' => $privateKey,
    'client_email' => 'billing@sample-project.iam.gserviceaccount.com',
    'client_id' => '123456789',
    'auth_uri' => 'https://accounts.google.com/o/oauth2/auth',
    'token_uri' => 'https://oauth2.googleapis.com/token',
  ];

  return $cached;
}

/**
 * @param  array<string, string|null>  $values
 */
function setDevelopmentEnvForTest(array $values): void
{
  foreach ($values as $key => $value) {
    if ($value === null) {
      putenv($key);
      unset($_ENV[$key], $_SERVER[$key]);

      continue;
    }

    putenv($key.'='.$value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
  }
}
