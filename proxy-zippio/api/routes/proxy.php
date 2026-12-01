<?php

use App\Http\Controllers\Proxy\GooglePlacesProxyController;
use Illuminate\Support\Facades\Route;

Route::prefix('proxy/google')
  ->middleware(['proxy.zippio_install', 'throttle:proxy-tenant'])
  ->group(function () {
    Route::post('autocomplete', [GooglePlacesProxyController::class, 'autocomplete']);
    Route::post('place-details', [GooglePlacesProxyController::class, 'placeDetails']);
  });
