<?php

use App\Services\ServiceM8OAuthConnectSignatureValidator;
use App\Services\ZippioInstallAuthService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

describe('ServiceM8OAuthConnectSignatureValidator', function () {
  beforeEach(function () {
    Config::set('servicem8.connect_hmac_ttl_seconds', 300);
    Config::set('freemius.product_id', 9001);
    $this->validator = app(ServiceM8OAuthConnectSignatureValidator::class);
  });

  it('validateConnect accepts install-scoped signature', function () {
    $returnUrl = 'https://crm.example/oauth/done';
    $siteUrl = 'https://crm.example';
    $timestamp = time();
    $installId = 12345;
    $installUid = '0123456789abcdef0123456789abcdef';
    $installSecret = 'sk_install_secret_for_tests';

    $installAuth = app(ZippioInstallAuthService::class);
    $canonical = $installAuth->canonicalString(
      'GET',
      'oauth/connect',
      '',
      $timestamp,
      (string) $installId,
      $siteUrl,
    );
    $signature = $installAuth->signCanonicalString($canonical, $installSecret);

    Http::fake([
      'api.freemius.com/*' => Http::sequence()
        ->push([
          'id' => '12345',
          'url' => 'https://crm.example',
          'secret_key' => $installSecret,
        ])
        ->push([
          'is_cancelled' => false,
          'expiration' => null,
        ]),
    ]);

    $result = $this->validator->validateConnect([
      'return_url' => $returnUrl,
      'site_url' => $siteUrl,
      'ts' => $timestamp,
      'sig' => $signature,
      'install_id' => $installId,
      'install_uid' => $installUid,
    ]);

    expect($result->valid)->toBeTrue()
      ->and($result->installId)->toBe(12345);
  });
});
