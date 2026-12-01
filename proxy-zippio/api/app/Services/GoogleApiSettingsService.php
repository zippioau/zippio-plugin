<?php

namespace App\Services;

use App\Models\GoogleApiSetting;
use Illuminate\Http\UploadedFile;

class GoogleApiSettingsService
{
  public function __construct(
    private readonly GoogleBillingCredentialsStorageService $billingCredentialsStorage,
    private readonly GoogleCloudBillingBalanceService $billingBalanceService,
  ) {}
  public function current(): GoogleApiSetting
  {
    return GoogleApiSetting::current();
  }

  public function update(array $validated): GoogleApiSetting
  {
    $settings = $this->current();

    foreach (['google_api_key'] as $keyField) {
      if (
        array_key_exists($keyField, $validated)
        && ($validated[$keyField] === '' || $validated[$keyField] === null)
      ) {
        unset($validated[$keyField]);
      }
    }

    $settings->fill($validated);
    $settings->save();

    return $settings->fresh();
  }

  public function uploadBillingCredentials(UploadedFile $file): GoogleApiSetting
  {
    $credentials = $this->billingCredentialsStorage->parseUploadedCredentials($file);

    if ($credentials === null) {
      throw new \RuntimeException('Invalid service account credentials file');
    }

    $settings = $this->current();
    $settings = $this->billingCredentialsStorage->store($settings, $credentials);

    $billingAccountName = $this->billingBalanceService->resolveBillingAccountNameForProject($credentials);

    if ($billingAccountName !== null) {
      $settings->billing_account_name = $billingAccountName;
      $settings->save();
      $settings = $settings->fresh();
    }

    return $settings;
  }
}
