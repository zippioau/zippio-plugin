<?php

namespace App\Http\Controllers\Proxy;

use App\Exceptions\ZiaChatNotConfiguredException;
use App\Exceptions\ZiaDailyCapExceededException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Proxy\ZiaPluginChatRequest;
use App\Services\ZiaChatService;
use App\Support\ZippioInstallContext;
use Illuminate\Http\JsonResponse;

class ZiaPluginChatController extends Controller
{
  /**
   * @return array<string, mixed>
   */
  private function chatPayload(ZiaPluginChatRequest $request): array
  {
    return array_merge($request->validated(), [
      'screenshot' => $request->input('screenshot'),
      'screenshots' => $request->input('screenshots'),
    ]);
  }

  public function store(ZiaPluginChatRequest $request, ZiaChatService $chatService): JsonResponse
  {
    $context = $request->attributes->get('zippio_install_context');
    if (! $context instanceof ZippioInstallContext) {
      return response()->json(['message' => 'Unauthorized'], 401);
    }

    try {
      $result = $chatService->pluginChat($context, $this->chatPayload($request));
    } catch (ZiaChatNotConfiguredException $exception) {
      return response()->json(['message' => $exception->getMessage()], 503);
    } catch (ZiaDailyCapExceededException $exception) {
      return response()->json(['message' => $exception->getMessage()], 429);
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