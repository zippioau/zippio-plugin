<?php

namespace App\Http\Controllers\Proxy;

use App\Exceptions\ZiaChatNotConfiguredException;
use App\Exceptions\ZiaDailyCapExceededException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Proxy\ZiaWebsiteChatRequest;
use App\Services\ZiaChatService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ZiaWebsiteChatController extends Controller
{
  /**
   * @return array<string, mixed>
   */
  private function chatPayload(ZiaWebsiteChatRequest $request): array
  {
    return array_merge($request->validated(), [
      'screenshot' => $request->input('screenshot'),
      'screenshots' => $request->input('screenshots'),
    ]);
  }

  public function store(ZiaWebsiteChatRequest $request, ZiaChatService $chatService): JsonResponse
  {
    try {
      $result = $chatService->websiteChat($this->chatPayload($request), $request->ip() ?? '');
    } catch (ZiaChatNotConfiguredException $exception) {
      return response()->json(['message' => $exception->getMessage()], 503);
    } catch (ZiaDailyCapExceededException $exception) {
      return response()->json(['message' => $exception->getMessage()], 429);
    } catch (AccessDeniedHttpException $exception) {
      return response()->json(['message' => $exception->getMessage()], 403);
    } catch (\RuntimeException $exception) {
      return response()->json(['message' => $exception->getMessage()], 502);
    }

    return response()->json([
      'reply' => $result['reply'],
      'handoff' => $result['handoff'],
      'model_id' => $result['model_id'],
    ]);
  }
}