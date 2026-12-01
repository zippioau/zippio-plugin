<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GoogleApiDashboardBalanceResource;
use App\Services\GoogleApiDashboardService;
use App\Services\GoogleApiSettingsService;
use Illuminate\Http\JsonResponse;

class GoogleApiDashboardController extends Controller
{
  public function balance(
    GoogleApiSettingsService $settingsService,
    GoogleApiDashboardService $dashboardService,
  ): JsonResponse {
    $settings = $settingsService->current();
    $this->authorize('view', $settings);

    $snapshot = $dashboardService->fetchBalanceSnapshot();

    return response()->json([
      'success' => true,
      'data' => new GoogleApiDashboardBalanceResource($snapshot),
    ]);
  }
}
