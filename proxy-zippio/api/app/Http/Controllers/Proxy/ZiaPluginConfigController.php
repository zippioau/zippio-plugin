<?php

namespace App\Http\Controllers\Proxy;

use App\Http\Controllers\Controller;
use App\Services\ZiaPriceService;
use App\Services\ZiaSettingsService;
use Illuminate\Http\JsonResponse;

class ZiaPluginConfigController extends Controller
{
  public function show(ZiaSettingsService $settingsService, ZiaPriceService $priceService): JsonResponse
  {
    $settings = $settingsService->current();

    return response()->json([
      'support_url' => $settings->resolveSupportMailtoUrl(),
      'prices' => $priceService->publicTokens($settings),
    ]);
  }
}