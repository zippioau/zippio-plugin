<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyEmailRequest;
use App\Http\Resources\UserResource;
use App\Jobs\SendRegistrationMail;
use App\Models\User;
use App\Services\UserProvisioningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
  public function register(RegisterRequest $request, UserProvisioningService $provisioningService): JsonResponse
  {
    $user = $provisioningService->createFromRegistration($request->validated());

    SendRegistrationMail::dispatch($user)->afterCommit();

    return response()->json([
      'success' => true,
      'message' => 'A confirmation link has been sent to your email',
    ], 201);
  }

  public function verifyEmail(VerifyEmailRequest $request): JsonResponse
  {
    $user = User::where('email', $request->email)
      ->where('verification_token', $request->token)
      ->whereNull('email_verified_at')
      ->first();

    if (! $user) {
      return response()->json([
        'success' => false,
        'message' => 'Invalid token or email',
      ], 400);
    }

    if ($user->verification_token_expires_at !== null && $user->verification_token_expires_at->isPast()) {
      $user->verification_token = null;
      $user->verification_token_expires_at = null;
      $user->save();

      return response()->json([
        'success' => false,
        'message' => 'Verification link has expired',
      ], 400);
    }

    $user->email_verified_at = now();
    $user->verification_token = null;
    $user->verification_token_expires_at = null;
    $user->save();

    $user->sendRegistrationLoginLinkNotification();

    $accessToken = $user->createToken('Personal Access Token')->accessToken;
    $user->accessToken = $accessToken;

    return response()->json([
      'success' => true,
      'message' => 'Email verified',
      'data' => new UserResource($user),
    ]);
  }

  public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
  {
    Password::sendResetLink($request->only('email'));

    return response()->json([
      'success' => true,
      'message' => 'Password reset link was sent',
    ]);
  }

  public function resetPassword(ResetPasswordRequest $request): JsonResponse
  {
    $status = Password::reset(
      $request->only('email', 'password', 'password_confirmation', 'token'),
      function (User $user, string $password) {
        $user->forceFill([
          'password' => Hash::make($password),
        ])->setRememberToken(Str::random(60));

        $user->tokens()->delete();

        $user->save();
      }
    );

    if ($status === Password::PASSWORD_RESET) {
      return response()->json([
        'success' => true,
        'message' => 'Password reset successfully',
      ]);
    }

    return response()->json([
      'success' => false,
      'message' => 'Password reset failed',
    ], 400);
  }

  public function login(LoginRequest $request): JsonResponse
  {
    $login = trim($request->login);

    $loginField = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

    $user = User::where($loginField, $login)->first();

    if (!$user || !$user->password || !Hash::check($request->password, $user->password)) {
      return response()->json([
        'success' => false,
        'message' => 'Invalid credentials',
      ], 401);
    }

    $accessToken = $user->createToken('Personal Access Token')->accessToken;
    $user->accessToken = $accessToken;

    return response()->json([
      'success' => true,
      'data' => new UserResource($user),
    ]);
  }

  public function logout(Request $request): JsonResponse
  {
    $request->user()->token()->revoke();

    return response()->json([
      'success' => true,
    ]);
  }

  public function user(Request $request): JsonResponse
  {
    $user = $request->user();
    $user->accessToken = $request->bearerToken();

    return response()->json([
      'success' => true,
      'data' => new UserResource($user),
    ]);
  }
}
