<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceM8\UpdateServiceM8SettingsRequest;
use App\Http\Resources\ServiceM8SettingResource;
use App\Services\ServiceM8SettingsService;
use Illuminate\Http\JsonResponse;

class ServiceM8SettingController extends Controller
{
  public function show(ServiceM8SettingsService $settingsService): JsonResponse
  {
    $settings = $settingsService->current();
    $this->authorize('view', $settings);

    return response()->json([
      'success' => true,
      'data' => new ServiceM8SettingResource($settings),
    ]);
  }

  public function update(UpdateServiceM8SettingsRequest $request, ServiceM8SettingsService $settingsService): JsonResponse
  {
    $settings = $settingsService->current();
    $this->authorize('update', $settings);

    $settings = $settingsService->update($request->validated());

    return response()->json([
      'success' => true,
      'message' => 'ServiceM8 settings updated successfully',
      'data' => new ServiceM8SettingResource($settings),
    ]);
  }
}
