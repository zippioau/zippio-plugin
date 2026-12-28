<?php

namespace App\Http\Controllers\Proxy;

use App\Http\Controllers\Controller;
use App\Services\ZiaPriceService;
use App\Services\ZiaSettingsService;
use App\Services\ZiaWebsiteVisitorTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ZiaWebsiteConfigController extends Controller
{
  public function show(
    Request $request,
    ZiaSettingsService $settingsService,
    ZiaPriceService $priceService,
    ZiaWebsiteVisitorTokenService $visitorTokenService,
  ): JsonResponse {
    $settings = $settingsService->current();
    $visitorId = $visitorTokenService->resolveVisitorIdForConfig(
      $request->query('visitor_id'),
      $request->query('visitor_token'),
      (string) $request->ip(),
    );

    return response()->json([
      'visitor_id' => $visitorId,
      'visitor_token' => $visitorTokenService->issueToken($visitorId),
      'support_url' => $settings->resolveSupportMailtoUrl(),
      'install_url' => $settings->resolveWebsiteInstallUrl(),
      'websites_seo_url' => $settings->resolveWebsitesSeoUrl(),
      'contact_url' => $settings->resolveWebsiteContactUrl(),
      'prices' => $priceService->publicTokens($settings),
    ]);
  }
}