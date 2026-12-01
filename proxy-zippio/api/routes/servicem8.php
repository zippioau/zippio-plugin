<?php

use App\Http\Controllers\Proxy\ServiceM8ExternalOAuthController;
use Illuminate\Support\Facades\Route;

/*
| ServiceM8 OAuth external routes.
|
| GET connect: Freemius install-scoped signature; callback: ServiceM8 browser redirect.
| POST exchange/refresh: Freemius install auth headers.
*/

Route::prefix('servicem8/oauth')->group(function () {
  Route::middleware(['throttle:proxy'])->group(function () {
    Route::get('connect', [ServiceM8ExternalOAuthController::class, 'connect']);
    Route::get('callback', [ServiceM8ExternalOAuthController::class, 'callback']);
  });

  Route::middleware(['proxy.zippio_install', 'throttle:proxy-tenant'])->group(function () {
    Route::post('exchange', [ServiceM8ExternalOAuthController::class, 'exchange']);
    Route::post('refresh', [ServiceM8ExternalOAuthController::class, 'refresh']);
  });
});
