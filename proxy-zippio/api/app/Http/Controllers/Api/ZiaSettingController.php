<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Exceptions\ZiaChatNotConfiguredException;
use App\Exceptions\ZiaLlmConnectionTestFailedException;
use App\Http\Requests\Zia\TestZiaLlmRequest;
use App\Http\Requests\Zia\UpdateZiaSettingsRequest;
use App\Http\Resources\ZiaSettingResource;
use App\Services\ZiaLlm\ZiaLlmTestService;
use App\Services\ZiaSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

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

  public function testLlm(
    TestZiaLlmRequest $request,
    ZiaSettingsService $settingsService,
    ZiaLlmTestService $testService,
  ): JsonResponse {
    $settings = $settingsService->current();
    $this->authorize('update', $settings);

    try {
      $result = $testService->test($settings, $request->validated());
    } catch (ZiaChatNotConfiguredException|ZiaLlmConnectionTestFailedException $exception) {
      return response()->json([
        'success' => false,
        'message' => $exception->getMessage(),
      ], 422);
    }

    return response()->json([
      'success' => true,
      'message' => 'LLM connection successful.',
      'reply_preview' => Str::limit($result['reply'], 200),
    ]);
  }
}