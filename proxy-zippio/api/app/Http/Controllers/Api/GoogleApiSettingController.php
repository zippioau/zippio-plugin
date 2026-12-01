<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GoogleApi\UpdateGoogleApiSettingsRequest;
use App\Http\Requests\GoogleApi\UploadGoogleApiBillingCredentialsRequest;
use App\Http\Resources\GoogleApiSettingResource;
use App\Services\GoogleApiSettingsService;
use Illuminate\Http\JsonResponse;

class GoogleApiSettingController extends Controller
{
  public function show(GoogleApiSettingsService $settingsService): JsonResponse
  {
    $settings = $settingsService->current();
    $this->authorize('view', $settings);

    return response()->json([
      'success' => true,
      'data' => new GoogleApiSettingResource($settings),
    ]);
  }

  public function update(UpdateGoogleApiSettingsRequest $request, GoogleApiSettingsService $settingsService): JsonResponse
  {
    $settings = $settingsService->current();
    $this->authorize('update', $settings);

    $settings = $settingsService->update($request->validated());

    return response()->json([
      'success' => true,
      'message' => 'Google API settings updated successfully',
      'data' => new GoogleApiSettingResource($settings),
    ]);
  }

  public function uploadBillingCredentials(
    UploadGoogleApiBillingCredentialsRequest $request,
    GoogleApiSettingsService $settingsService,
  ): JsonResponse {
    $settings = $settingsService->current();
    $this->authorize('update', $settings);

    $settings = $settingsService->uploadBillingCredentials($request->file('credentials'));

    return response()->json([
      'success' => true,
      'message' => 'Billing credentials uploaded successfully',
      'data' => new GoogleApiSettingResource($settings),
    ]);
  }
}
