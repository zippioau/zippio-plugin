<?php

use App\Http\Controllers\Proxy\ZiaHandoffController;
use App\Http\Controllers\Proxy\ZiaPluginChatController;
use App\Http\Controllers\Proxy\ZiaPluginConfigController;
use App\Http\Controllers\Proxy\ZiaWebsiteChatController;
use App\Http\Controllers\Proxy\ZiaWebsiteConfigController;
use Illuminate\Support\Facades\Route;

Route::prefix('proxy/zia')
  ->middleware(['proxy.zippio_install', 'throttle:proxy-tenant'])
  ->group(function () {
    Route::get('plugin-config', [ZiaPluginConfigController::class, 'show']);
    Route::post('plugin-chat', [ZiaPluginChatController::class, 'store']);
    Route::post('plugin-waitlist', [ZiaHandoffController::class, 'storePluginWaitlist']);
  });

Route::prefix('proxy/zia')
  ->middleware(['zia.website_cors', 'throttle:proxy-ip'])
  ->group(function () {
    Route::get('website-config', [ZiaWebsiteConfigController::class, 'show']);
    Route::post('website-chat', [ZiaWebsiteChatController::class, 'store']);
    Route::post('website-waitlist', [ZiaHandoffController::class, 'storeWebsiteWaitlist']);
    Route::post('website-quote', [ZiaHandoffController::class, 'storeWebsiteQuote']);
    Route::options('website-config', static fn () => response('', 204));
    Route::options('website-chat', static fn () => response('', 204));
    Route::options('website-waitlist', static fn () => response('', 204));
    Route::options('website-quote', static fn () => response('', 204));
  });