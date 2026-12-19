<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Zia\StoreZiaKnowledgePackRequest;
use App\Http\Requests\Zia\UpdateZiaKnowledgePackRequest;
use App\Http\Resources\ZiaKnowledgePackResource;
use App\Models\ZiaKnowledgePack;
use App\Services\ZiaKnowledgePackService;
use Illuminate\Http\JsonResponse;

class ZiaKnowledgePackController extends Controller
{
  public function index(): JsonResponse
  {
    $this->authorize('viewAny', ZiaKnowledgePack::class);

    $packs = ZiaKnowledgePack::query()
      ->orderByDesc('is_fallback')
      ->orderByDesc('plugin_version')
      ->get();

    return response()->json([
      'success' => true,
      'data' => ZiaKnowledgePackResource::collection($packs),
    ]);
  }

  public function store(
    StoreZiaKnowledgePackRequest $request,
    ZiaKnowledgePackService $packService,
  ): JsonResponse {
    $pack = $packService->create($request->validated());

    return response()->json([
      'success' => true,
      'message' => 'Knowledge pack created successfully',
      'data' => new ZiaKnowledgePackResource($pack),
    ], 201);
  }

  public function update(
    UpdateZiaKnowledgePackRequest $request,
    ZiaKnowledgePack $ziaKnowledgePack,
    ZiaKnowledgePackService $packService,
  ): JsonResponse {
    $pack = $packService->update($ziaKnowledgePack, $request->validated());

    return response()->json([
      'success' => true,
      'message' => 'Knowledge pack updated successfully',
      'data' => new ZiaKnowledgePackResource($pack),
    ]);
  }
}