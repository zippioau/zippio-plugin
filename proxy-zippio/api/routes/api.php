<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GoogleApiDashboardController;
use App\Http\Controllers\Api\GoogleApiSettingController;
use App\Http\Controllers\Api\ServiceM8SettingController;
use App\Http\Controllers\Api\ProxyAlertSettingController;
use App\Http\Controllers\Api\SmtpSettingController;
use App\Http\Controllers\Api\ZiaChatLogController;
use App\Http\Controllers\Api\ZiaKnowledgePackController;
use App\Http\Controllers\Api\ZiaServiceM8ConnectionController;
use App\Http\Controllers\Api\ZiaSettingController;
use App\Http\Controllers\Api\UserController;
use App\Http\Resources\UserResource;
use Illuminate\Support\Facades\Route;

// Authentication
Route::prefix('auth')->group(function () {
  Route::middleware('throttle:auth')->group(function () {
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
    Route::post('login', [AuthController::class, 'login']);
  });

  Route::post('verify-email', [AuthController::class, 'verifyEmail']);

  Route::middleware('auth:api')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('user', [AuthController::class, 'user']);
  });
});

Route::middleware('auth:api')->group(function () {
  // Profile
  Route::get('profile', function () {
    return response()->json([
      'success' => true,
      'data' => new UserResource(auth()->user()),
    ]);
  });
  Route::post('profile', [UserController::class, 'updateProfile']);
  Route::put('profile/password', [UserController::class, 'updatePassword'])->middleware('throttle:6,1');
  Route::post('profile/subscription/cancel', [UserController::class, 'cancelSubscription']);

  // Users
  Route::get('users/list', [UserController::class, 'list']);
  Route::post('users/{user}/restore', [UserController::class, 'restore']);
  Route::apiResource('users', UserController::class);
  Route::post('users/batch-delete', [UserController::class, 'batchDestroy']);
  Route::post('users/batch-restore', [UserController::class, 'batchRestore']);

  Route::get('google-api-dashboard/balance', [GoogleApiDashboardController::class, 'balance']);

  Route::get('google-api-settings', [GoogleApiSettingController::class, 'show']);
  Route::put('google-api-settings', [GoogleApiSettingController::class, 'update']);
  Route::post('google-api-settings/billing-credentials', [GoogleApiSettingController::class, 'uploadBillingCredentials']);

  Route::get('servicem8-settings', [ServiceM8SettingController::class, 'show']);
  Route::put('servicem8-settings', [ServiceM8SettingController::class, 'update']);

  Route::get('smtp-settings', [SmtpSettingController::class, 'show']);
  Route::put('smtp-settings', [SmtpSettingController::class, 'update']);

  Route::get('proxy-alert-settings', [ProxyAlertSettingController::class, 'show']);
  Route::put('proxy-alert-settings', [ProxyAlertSettingController::class, 'update']);
  Route::post('proxy-alert-settings/test', [ProxyAlertSettingController::class, 'testAlert']);

  Route::get('zia-settings', [ZiaSettingController::class, 'show']);
  Route::put('zia-settings', [ZiaSettingController::class, 'update']);
  Route::post('zia-settings/test-llm', [ZiaSettingController::class, 'testLlm']);

  Route::get('zia-chat-logs', [ZiaChatLogController::class, 'index']);

  Route::get('zia-knowledge-packs', [ZiaKnowledgePackController::class, 'index']);
  Route::post('zia-knowledge-packs', [ZiaKnowledgePackController::class, 'store']);
  Route::put('zia-knowledge-packs/{zia_knowledge_pack}', [ZiaKnowledgePackController::class, 'update']);

  Route::get('zia-servicem8-connection', [ZiaServiceM8ConnectionController::class, 'show']);
  Route::post('zia-servicem8-connection/connect', [ZiaServiceM8ConnectionController::class, 'connect']);
  Route::delete('zia-servicem8-connection', [ZiaServiceM8ConnectionController::class, 'destroy']);
});
