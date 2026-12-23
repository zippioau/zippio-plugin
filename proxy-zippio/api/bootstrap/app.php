<?php

use App\Http\Middleware\AlertExternalProxyFailures;
use App\Http\Middleware\AuthenticateZippioInstall;
use App\Http\Middleware\ZiaWebsiteCors;
use App\Support\TrustedProxies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
  ->withRouting(
    api: __DIR__.'/../routes/api.php',
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
    then: function () {
      Route::prefix(config('external.route_prefix'))
        ->middleware(AlertExternalProxyFailures::class)
        ->group(base_path('routes/external.php'));
    },
  )
  ->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
      'role' => RoleMiddleware::class,
      'permission' => PermissionMiddleware::class,
      'role_or_permission' => RoleOrPermissionMiddleware::class,
      'proxy.zippio_install' => AuthenticateZippioInstall::class,
      'zia.website_cors' => ZiaWebsiteCors::class,
    ]);

    $middleware->throttleApi();

    $trustedAt = TrustedProxies::resolveAt(env('APP_ENV'), env('TRUSTED_PROXIES'));
    if ($trustedAt !== null) {
      $middleware->trustProxies(
        headers: TrustedProxies::forwardedHeaderBitmask(),
        at: $trustedAt,
      );
    }
  })
  ->withExceptions(function (Exceptions $exceptions) {
    //
  })->create();
