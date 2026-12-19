<?php

namespace App\Http\Controllers\Proxy;

use App\Http\Controllers\Controller;
use App\Services\ZiaSettingsService;
use Illuminate\Http\JsonResponse;

class ZiaWebsiteConfigController extends Controller
{
  public function show(ZiaSettingsService $settingsService): JsonResponse
  {
    $settings = $settingsService->current();

    return response()->json([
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