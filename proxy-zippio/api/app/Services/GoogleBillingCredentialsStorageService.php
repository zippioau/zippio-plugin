<?php

namespace App\Services;

use App\Models\GoogleApiSetting;
use App\Support\StorageHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

class GoogleBillingCredentialsStorageService
{
  public function validateServiceAccountJson(array $credentials): bool
  {
    $required = ['type', 'project_id', 'private_key', 'client_email'];

    foreach ($required as $field) {
      $value = $credentials[$field] ?? null;

      if (! is_string($value) || $value === '') {
        return false;
      }
    }

    if (($credentials['type'] ?? '') !== 'service_account') {
      return false;
    }

    return true;
  }

  public function parseUploadedCredentials(UploadedFile $file): ?array
  {
    $contents = $file->get();

    if (! is_string($contents) || $contents === '') {
      return null;
    }

    $decoded = json_decode($contents, true);

    if (! is_array($decoded)) {
      return null;
    }

    if (! $this->validateServiceAccountJson($decoded)) {
      return null;
    }

    return $decoded;
  }

  public function store(GoogleApiSetting $settings, array $credentials): GoogleApiSetting
  {
    $path = (string) config('google_billing.credentials_storage_path');
    $encoded = json_encode($credentials, JSON_THROW_ON_ERROR);

    Storage::disk('local')->put($path, Crypt::encryptString($encoded));

    if ($settings->billing_credentials_path) {
      StorageHelper::deleteIfExists($settings->billing_credentials_path, 'local');
    }

    $settings->billing_credentials_path = $path;
    $settings->save();

    return $settings->fresh();
  }

  public function readCredentials(GoogleApiSetting $settings): ?array
  {
    $path = $settings->billing_credentials_path;

    if (! is_string($path) || $path === '') {
      return null;
    }

    if (! Storage::disk('local')->exists($path)) {
      return null;
    }

    $encrypted = Storage::disk('local')->get($path);

    if (! is_string($encrypted) || $encrypted === '') {
      return null;
    }

    try {
      $contents = Crypt::decryptString($encrypted);
    } catch (\Throwable) {
      return null;
    }

    $decoded = json_decode($contents, true);

    return is_array($decoded) ? $decoded : null;
  }
}
