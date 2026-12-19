<?php

use App\Http\Controllers\Proxy\ZiaPluginChatController;
use Illuminate\Support\Facades\Route;

Route::prefix('proxy/zia')
  ->middleware(['proxy.zippio_install', 'throttle:proxy-tenant'])
  ->group(function () {
    Route::post('plugin-chat', [ZiaPluginChatController::class, 'store']);
  });