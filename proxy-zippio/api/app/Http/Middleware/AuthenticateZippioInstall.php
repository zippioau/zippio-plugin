<?php

namespace App\Http\Middleware;

use App\Services\ZippioInstallAuthFailure;
use App\Services\ZippioInstallAuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateZippioInstall
{
  public function __construct(
    private readonly ZippioInstallAuthService $installAuth,
  ) {}

  public function handle(Request $request, Closure $next): Response
  {
    $result = $this->installAuth->validate([
      'method' => $request->method(),
      'path' => $this->canonicalPath($request),
      'raw_body' => $this->installAuthRawBody($request),
      'product_id' => $request->header('X-Zippio-Product-Id'),
      'install_id' => $request->header('X-Zippio-Install-Id'),
      'install_uid' => $request->header('X-Zippio-Install-Uid'),
      'site_url' => $request->header('X-Zippio-Site-Url'),
      'timestamp' => $request->header('X-Zippio-Timestamp'),
      'signature' => $request->header('X-Zippio-Signature'),
    ]);

    if (! $result->ok) {
      $payload = [
        'message' => $this->failureMessage($result->failure),
      ];
      if (config('app.debug') && $result->failure instanceof ZippioInstallAuthFailure) {
        $payload['code'] = $result->failure->value;
      }

      return response()->json($payload, $this->failureStatus($result->failure));
    }

    $context = $result->context;
    if ($context === null) {
      return response()->json([
        'message' => 'Unauthorized',
      ], 401);
    }

    $request->attributes->set('zippio_install_id', $context->installId);
    $request->attributes->set('zippio_install_context', $context);

    return $next($request);
  }

  private function installAuthRawBody(Request $request): string
  {
    $contentType = (string) $request->header('Content-Type', '');
    if (str_starts_with($contentType, 'multipart/form-data')) {
      return '';
    }

    return $request->getContent();
  }

  private function canonicalPath(Request $request): string
  {
    $path = ltrim($request->path(), '/');
    $prefix = trim((string) config('external.route_prefix'), '/');

    if ($prefix !== '' && str_starts_with($path, $prefix.'/')) {
      $path = substr($path, strlen($prefix) + 1);
    }

    if (preg_match('#^proxy/google/(.+)$#', $path, $matches) === 1) {
      return $matches[1];
    }

    if (preg_match('#^proxy/zia/(.+)$#', $path, $matches) === 1) {
      return 'zia/'.$matches[1];
    }

    if (preg_match('#^servicem8/oauth/(.+)$#', $path, $matches) === 1) {
      return 'oauth/'.$matches[1];
    }

    return ltrim($path, '/');
  }

  private function failureMessage(?ZippioInstallAuthFailure $failure): string
  {
    return match ($failure) {
      ZippioInstallAuthFailure::Expired => 'Request expired',
      ZippioInstallAuthFailure::LicenseRequired => 'License required',
      ZippioInstallAuthFailure::SiteMismatch => 'Site URL does not match license',
      default => 'Unauthorized',
    };
  }

  private function failureStatus(?ZippioInstallAuthFailure $failure): int
  {
    return match ($failure) {
      ZippioInstallAuthFailure::LicenseRequired,
      ZippioInstallAuthFailure::SiteMismatch => 403,
      default => 401,
    };
  }
}
