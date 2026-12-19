<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ZiaChatLogResource;
use App\Models\ZiaChatLog;
use App\Models\ZiaSetting;
use Illuminate\Http\JsonResponse;

class ZiaChatLogController extends Controller
{
  public function index(): JsonResponse
  {
    $this->authorize('viewAny', ZiaSetting::class);

    $logs = ZiaChatLog::query()
      ->orderByDesc('created_at')
      ->limit(50)
      ->get();

    return response()->json([
      'success' => true,
      'data' => ZiaChatLogResource::collection($logs),
    ]);
  }
}