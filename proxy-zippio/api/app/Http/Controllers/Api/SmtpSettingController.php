<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Smtp\UpdateSmtpSettingsRequest;
use App\Http\Resources\SmtpSettingResource;
use App\Services\SmtpSettingsService;
use Illuminate\Http\JsonResponse;

class SmtpSettingController extends Controller
{
  public function show(SmtpSettingsService $settingsService): JsonResponse
  {
    $settings = $settingsService->current();
    $this->authorize('view', $settings);

    return response()->json([
      'success' => true,
      'data' => new SmtpSettingResource($settings),
    ]);
  }

  public function update(UpdateSmtpSettingsRequest $request, SmtpSettingsService $settingsService): JsonResponse
  {
    $settings = $settingsService->current();
    $this->authorize('update', $settings);

    $settings = $settingsService->update($request->validated());

    return response()->json([
      'success' => true,
      'message' => 'SMTP settings updated successfully',
      'data' => new SmtpSettingResource($settings),
    ]);
  }
}
