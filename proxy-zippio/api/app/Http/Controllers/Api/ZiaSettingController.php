<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Zia\UpdateZiaSettingsRequest;
use App\Http\Resources\ZiaSettingResource;
use App\Services\ZiaSettingsService;
use Illuminate\Http\JsonResponse;

class ZiaSettingController extends Controller
{
  public function show(ZiaSettingsService $settingsService): JsonResponse
  {
    $settings = $settingsService->current();
    $this->authorize('view', $settings);

    return response()->json([
      'success' => true,
      'data' => new ZiaSettingResource($settings),
    ]);
  }

  public function update(UpdateZiaSettingsRequest $request, ZiaSettingsService $settingsService): JsonResponse
  {
    $settings = $settingsService->current();
    $this->authorize('update', $settings);

    $settings = $settingsService->update($request->validated());

    return response()->json([
      'success' => true,
      'message' => 'Zia settings updated successfully',
      'data' => new ZiaSettingResource($settings),
    ]);
  }
}