<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Zia\ZiaServiceM8ConnectRequest;
use App\Http\Resources\ZiaServiceM8ConnectionResource;
use App\Models\ZiaServiceM8Connection;
use App\Models\ZiaSetting;
use App\Services\ZiaServiceM8OAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ZiaServiceM8ConnectionController extends Controller
{
  public function show(ZiaServiceM8OAuthService $oauthService): JsonResponse
  {
    $this->authorize('view', ZiaSetting::current());

    $oauthService->refreshConnectionIfNeeded();

    return response()->json([
      'success' => true,
      'data' => new ZiaServiceM8ConnectionResource(ZiaServiceM8Connection::current()),
    ]);
  }

  public function connect(
    ZiaServiceM8ConnectRequest $request,
    ZiaServiceM8OAuthService $oauthService,
  ): JsonResponse {
    $this->authorize('update', ZiaSetting::current());

    $returnUrl = $request->validated('return_url')
      ?? rtrim((string) config('app.frontend_url'), '/').'/settings/zia';

    $result = $oauthService->beginConnect($request->user(), $returnUrl);

    return response()->json([
      'success' => true,
      'data' => $result,
    ]);
  }

  public function destroy(ZiaServiceM8OAuthService $oauthService): JsonResponse
  {
    $this->authorize('update', ZiaSetting::current());

    $oauthService->disconnect();

    return response()->json([
      'success' => true,
      'message' => 'ServiceM8 connection removed',
      'data' => new ZiaServiceM8ConnectionResource(ZiaServiceM8Connection::current()),
    ]);
  }

  public function callback(Request $request, ZiaServiceM8OAuthService $oauthService)
  {
    $oauthError = $request->query('error');
    if (is_string($oauthError) && $oauthError !== '') {
      return $oauthService->handleProviderError(
        $request->query('state'),
        $oauthError,
        $request->query('error_description'),
      );
    }

    $code = $request->query('code');
    $state = $request->query('state');

    if (! is_string($code) || $code === '' || ! is_string($state) || $state === '') {
      abort(400, 'Missing OAuth callback parameters.');
    }

    return $oauthService->handleCallback($code, $state);
  }
}