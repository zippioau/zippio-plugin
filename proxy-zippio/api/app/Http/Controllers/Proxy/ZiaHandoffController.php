<?php

namespace App\Http\Controllers\Proxy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Proxy\ZiaWaitlistHandoffRequest;
use App\Http\Requests\Proxy\ZiaWebsiteQuoteHandoffRequest;
use App\Http\Requests\Proxy\ZiaWebsiteWaitlistHandoffRequest;
use App\Services\ZiaHandoffService;
use App\Services\ZiaWebsiteVisitorTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ZiaHandoffController extends Controller
{
  public function storeWebsiteWaitlist(
    ZiaWebsiteWaitlistHandoffRequest $request,
    ZiaHandoffService $handoffService,
    ZiaWebsiteVisitorTokenService $visitorTokenService,
  ): JsonResponse {
    $validated = $request->validated();
    try {
      $visitorTokenService->assertValid($validated['visitor_id'], $validated['visitor_token']);
    } catch (AccessDeniedHttpException $exception) {
      return response()->json(['message' => $exception->getMessage()], 403);
    }

    return response()->json($handoffService->registerWaitlistInterest(
      Arr::only($validated, ['permission', 'name', 'business', 'email', 'phone', 'website']),
    ));
  }

  public function storePluginWaitlist(ZiaWaitlistHandoffRequest $request, ZiaHandoffService $handoffService): JsonResponse
  {
    return response()->json($handoffService->registerWaitlistInterest($request->validated()));
  }

  public function storeWebsiteQuote(
    ZiaWebsiteQuoteHandoffRequest $request,
    ZiaHandoffService $handoffService,
    ZiaWebsiteVisitorTokenService $visitorTokenService,
  ): JsonResponse {
    $validated = $request->validated();
    try {
      $visitorTokenService->assertValid($validated['visitor_id'], $validated['visitor_token']);
    } catch (AccessDeniedHttpException $exception) {
      return response()->json(['message' => $exception->getMessage()], 403);
    }

    return response()->json($handoffService->registerWebsiteQuote(
      Arr::only($validated, ['name', 'business', 'email', 'phone', 'website']),
    ));
  }
}