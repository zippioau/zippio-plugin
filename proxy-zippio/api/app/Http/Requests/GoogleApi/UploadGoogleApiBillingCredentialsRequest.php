<?php

namespace App\Http\Requests\GoogleApi;

use App\Http\Requests\ApiFormRequest;
use App\Models\GoogleApiSetting;
use App\Services\GoogleBillingCredentialsStorageService;

class UploadGoogleApiBillingCredentialsRequest extends ApiFormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('update', GoogleApiSetting::current()) ?? false;
  }

  public function rules(): array
  {
    return [
      'credentials' => ['required', 'file', 'mimes:json', 'max:64'],
    ];
  }

  public function withValidator($validator): void
  {
    $validator->after(function ($validator) {
      if ($validator->errors()->isNotEmpty()) {
        return;
      }

      $file = $this->file('credentials');

      if ($file === null) {
        return;
      }

      $storage = app(GoogleBillingCredentialsStorageService::class);
      $parsed = $storage->parseUploadedCredentials($file);

      if ($parsed === null) {
        $validator->errors()->add('credentials', 'The credentials file must be a valid GCP service account JSON.');
      }
    });
  }
}
