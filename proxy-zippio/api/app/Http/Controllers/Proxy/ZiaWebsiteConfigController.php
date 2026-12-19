<?php

namespace App\Http\Controllers\Proxy;

use App\Http\Controllers\Controller;
use App\Services\ZiaSettingsService;
use App\Services\ZiaWebsiteVisitorTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ZiaWebsiteConfigController extends Controller
{
  public function show(
    Request $request,
    ZiaSettingsService $settingsService,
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
      'support_url' => $this->mailtoUrl($settings->support_email),
      'install_url' => $this->mailtoUrl($settings->install_email),
    ]);
  }

  private function mailtoUrl(?string $email): string
  {
    $trimmed = is_string($email) ? trim($email) : '';

    if ($trimmed === '') {
      return 'mailto:info@zippio.com.au';
    }

    return 'mailto:'.$trimmed;
  }
}