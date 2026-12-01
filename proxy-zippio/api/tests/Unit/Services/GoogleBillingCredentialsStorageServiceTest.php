<?php

use App\Models\GoogleApiSetting;
use App\Services\GoogleBillingCredentialsStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

describe('GoogleBillingCredentialsStorageService', function () {
  beforeEach(function () {
    Storage::fake('local');
  });

  it('validates required service account fields', function () {
    $service = app(GoogleBillingCredentialsStorageService::class);

    expect($service->validateServiceAccountJson(sampleGoogleServiceAccountCredentials()))->toBeTrue()
      ->and($service->validateServiceAccountJson(['type' => 'service_account']))->toBeFalse();
  });

  it('stores credentials on the private disk and links the settings row', function () {
    $service = app(GoogleBillingCredentialsStorageService::class);
    $settings = GoogleApiSetting::current();
    $credentials = sampleGoogleServiceAccountCredentials();

    $service->store($settings, $credentials);

    $settings->refresh();

    expect($settings->hasBillingCredentials())->toBeTrue()
      ->and(Storage::disk('local')->exists((string) config('google_billing.credentials_storage_path')))->toBeTrue();

    $read = $service->readCredentials($settings);
    expect($read['client_email'])->toBe($credentials['client_email']);
  });

  it('rejects invalid uploaded credential files', function () {
    $service = app(GoogleBillingCredentialsStorageService::class);
    $file = UploadedFile::fake()->createWithContent('credentials.json', '{"type":"service_account"}');

    expect($service->parseUploadedCredentials($file))->toBeNull();
  });
});
