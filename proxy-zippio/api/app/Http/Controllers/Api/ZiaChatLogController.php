<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Zia\IndexZiaChatLogRequest;
use App\Http\Resources\ZiaChatLogResource;
use App\Models\ZiaSetting;
use App\Queries\ZiaChatLogIndexQuery;
use Illuminate\Http\JsonResponse;

class ZiaChatLogController extends Controller
{
  public function index(IndexZiaChatLogRequest $request): JsonResponse
  {
    $this->authorize('viewAny', ZiaSetting::class);

    $perPage = (int) $request->input('per_page', 10);
    $logs = (new ZiaChatLogIndexQuery($request))->build()->paginate($perPage);

    return response()->json([
      'success' => true,
      'data' => ZiaChatLogResource::collection($logs),
      'pagination' => [
        'current_page' => $logs->currentPage(),
        'per_page' => $logs->perPage(),
        'from' => $logs->firstItem(),
        'to' => $logs->lastItem(),
        'total' => $logs->total(),
        'last_page' => $logs->lastPage(),
      ],
    ]);
  }
}