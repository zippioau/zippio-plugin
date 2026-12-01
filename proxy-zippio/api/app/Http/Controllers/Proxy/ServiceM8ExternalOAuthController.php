<?php

namespace App\Http\Controllers\Proxy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Proxy\ServiceM8OAuthConnectRequest;
use App\Http\Requests\Proxy\ServiceM8OAuthExchangeRequest;
use App\Http\Requests\Proxy\ServiceM8OAuthRefreshRequest;
use App\Services\ServiceM8OAuthExternalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ServiceM8ExternalOAuthController extends Controller
{
  public function connect(
    ServiceM8OAuthConnectRequest $request,
    ServiceM8OAuthExternalService $oauthExternalService,
  ): JsonResponse|RedirectResponse {
    return $oauthExternalService->connect($request->validated());
  }

  public function callback(
    Request $request,
    ServiceM8OAuthExternalService $oauthExternalService,
  ): JsonResponse|RedirectResponse {
    return $oauthExternalService->callback($request);
  }

  public function exchange(
    ServiceM8OAuthExchangeRequest $request,
    ServiceM8OAuthExternalService $oauthExternalService,
  ): JsonResponse {
    return $oauthExternalService->exchange($request->validated('handoff'));
  }

  public function refresh(
    ServiceM8OAuthRefreshRequest $request,
    ServiceM8OAuthExternalService $oauthExternalService,
  ): JsonResponse {
    return $oauthExternalService->refresh($request->validated('refresh_token'));
  }
}
