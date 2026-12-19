<?php

use App\Http\Controllers\Api\ZiaServiceM8ConnectionController;
use Illuminate\Support\Facades\Route;

Route::prefix('zia-servicem8/oauth')->group(function () {
  Route::middleware(['throttle:proxy'])->group(function () {
    Route::get('callback', [ZiaServiceM8ConnectionController::class, 'callback']);
  });
});