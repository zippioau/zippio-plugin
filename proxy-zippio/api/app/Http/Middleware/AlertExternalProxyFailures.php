<?php

namespace App\Http\Middleware;

use App\Services\ProxyErrorAlertService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AlertExternalProxyFailures
{
  private const ALLOWED_SAFE_MESSAGES = [
    'Google API is not configured',
    'Address service is temporarily unavailable. Please try again later.',
    'ServiceM8 OAuth is not configured',
    'ServiceM8 is temporarily unavailable.',
    'ServiceM8 token request failed.',
  ];

  public function __construct(
    private readonly ProxyErrorAlertService $alertService,
  ) {}

  public function handle(Request $request, Closure $next): Response
  {
    if (! $request->attributes->has('proxy_alert_request_id')) {
      $request->attributes->set('proxy_alert_request_id', (string) Str::uuid());
    }

    try {
      $response = $next($request);
    } catch (Throwable $exception) {
      $this->alertService->maybeNotify(
        $this->endpointFromRequest($request),
        'unhandled_exception',
        'Unhandled exception ('.$exception::class.')',
      );

      throw $exception;
    }

    if ($response->getStatusCode() >= 500) {
      $this->alertService->maybeNotify(
        $this->endpointFromRequest($request),
        'http_5xx',
        $this->safeMessageForResponse($response),
      );
    }

    return $response;
  }

  private function endpointFromRequest(Request $request): string
  {
    $path = $request->path();
    $prefix = trim((string) config('external.route_prefix'), '/');

    if ($prefix !== '' && str_starts_with($path, $prefix.'/')) {
      return substr($path, strlen($prefix) + 1);
    }

    if ($prefix !== '' && $path === $prefix) {
      return '';
    }

    return $path;
  }

  private function safeMessageForResponse(Response $response): string
  {
    $status = $response->getStatusCode();
    $content = $response->getContent();

    if (is_string($content) && $content !== '') {
      $decoded = json_decode($content, true);

      if (is_array($decoded)) {
        $message = $decoded['message'] ?? null;

        if (is_string($message) && in_array($message, self::ALLOWED_SAFE_MESSAGES, true)) {
          return $message;
        }
      }
    }

    return 'External proxy returned HTTP '.$status;
  }
}