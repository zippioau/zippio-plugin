<?php

namespace App\Http\Controllers\Proxy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Proxy\ZiaWaitlistHandoffRequest;
use App\Http\Requests\Proxy\ZiaWebsiteQuoteHandoffRequest;
use App\Services\ZiaHandoffService;
use Illuminate\Http\JsonResponse;

class ZiaHandoffController extends Controller
{
  public function storeWebsiteWaitlist(ZiaWaitlistHandoffRequest $request, ZiaHandoffService $handoffService): JsonResponse
  {
    return response()->json($handoffService->registerWaitlistInterest($request->validated()));
  }

  public function storePluginWaitlist(ZiaWaitlistHandoffRequest $request, ZiaHandoffService $handoffService): JsonResponse
  {
    return response()->json($handoffService->registerWaitlistInterest($request->validated()));
  }

  public function storeWebsiteQuote(ZiaWebsiteQuoteHandoffRequest $request, ZiaHandoffService $handoffService): JsonResponse
  {
    return response()->json($handoffService->registerWebsiteQuote($request->validated()));
  }
}