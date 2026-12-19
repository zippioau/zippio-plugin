<?php

namespace App\Http\Middleware;

use App\Models\ZiaSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ZiaWebsiteCors
{
  private ?string $allowedRequestOrigin = null;

  public function handle(Request $request, Closure $next): Response
  {
    $origin = $request->headers->get('Origin');
    $allowed = ZiaSetting::current()->marketing_cors_origins ?? [];

    if ($origin !== null && $origin !== '' && ! $this->originIsAllowed($origin, $allowed)) {
      return response()->json(['message' => 'Origin not allowed.'], 403);
    }

    $this->allowedRequestOrigin = ($origin !== null && $origin !== '' && $this->originIsAllowed($origin, $allowed))
      ? $origin
      : null;

    if ($request->isMethod('OPTIONS')) {
      $response = response('', 204);

      return $this->applyCorsHeaders($response, $origin, $allowed);
    }

    $response = $next($request);

    return $this->applyCorsHeaders($response, $origin, $allowed);
  }

  public function terminate(Request $request, Response $response): void
  {
    if ($this->allowedRequestOrigin === null) {
      return;
    }

    $allowed = ZiaSetting::current()->marketing_cors_origins ?? [];
    $this->applyCorsHeaders($response, $this->allowedRequestOrigin, $allowed);
  }

  /**
   * @param  list<string>  $allowed
   */
  private function originIsAllowed(string $origin, array $allowed): bool
  {
    $normalizedOrigin = rtrim($origin, '/');

    foreach ($allowed as $candidate) {
      if (! is_string($candidate) || $candidate === '') {
        continue;
      }

      if (rtrim($candidate, '/') === $normalizedOrigin) {
        return true;
      }
    }

    return false;
  }

  /**
   * @param  list<string>  $allowed
   */
  private function applyCorsHeaders(Response $response, ?string $origin, array $allowed): Response
  {
    if ($origin === null || $origin === '' || ! $this->originIsAllowed($origin, $allowed)) {
      return $response;
    }

    $response->headers->set('Access-Control-Allow-Origin', $origin);
    $response->headers->set('Vary', 'Origin', false);
    $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, OPTIONS', false);
    $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Accept', false);
    $response->headers->set('Access-Control-Max-Age', '600', false);

    return $response;
  }
}