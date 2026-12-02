<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProxyAlerts\UpdateProxyAlertSettingsRequest;
use App\Http\Resources\ProxyAlertSettingResource;
use App\Services\ProxyAlertSettingsService;
use App\Services\ProxyErrorAlertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProxyAlertSettingController extends Controller
{
  private const TEST_ENDPOINT = 'proxy.alerts.test';

  public function show(ProxyAlertSettingsService $settingsService): JsonResponse
  {
    $settings = $settingsService->current();
    $this->authorize('view', $settings);

    return response()->json([
      'success' => true,
      'data' => new ProxyAlertSettingResource($settings),
    ]);
  }

  public function update(
    UpdateProxyAlertSettingsRequest $request,
    ProxyAlertSettingsService $settingsService,
  ): JsonResponse {
    $settings = $settingsService->current();
    $this->authorize('update', $settings);

    $settings = $settingsService->update($request->validated());

    return response()->json([
      'success' => true,
      'message' => 'Proxy alert settings updated successfully',
      'data' => new ProxyAlertSettingResource($settings),
    ]);
  }

  public function testAlert(
    Request $request,
    ProxyErrorAlertService $alertService,
  ): JsonResponse {
    $settings = app(ProxyAlertSettingsService::class)->current();
    $this->authorize('update', $settings);

    if (! $alertService->hasRecipientsConfigured() || ! $alertService->mailIsConfiguredForAlerts()) {
      return response()->json([
        'success' => false,
        'message' => 'Configure at least one recipient email and outbound mail before sending a test alert.',
      ], 422);
    }

    $sent = $alertService->maybeNotify(
      self::TEST_ENDPOINT,
      'test',
      'Force test alert from admin settings.',
    );

    return response()->json([
      'success' => true,
      'sent' => $sent,
    ]);
  }
}