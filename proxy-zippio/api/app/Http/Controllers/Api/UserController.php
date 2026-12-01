<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\BatchDestroyUserRequest;
use App\Http\Requests\User\BatchRestoreUserRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdatePasswordRequest;
use App\Http\Requests\User\UpdateProfileRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Queries\UserIndexQuery;
use App\Services\ProfileUpdateService;
use App\Services\UserProvisioningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
  public function index(Request $request): JsonResponse
  {
    $this->authorize('viewAny', User::class);

    $perPage = $request->input('per_page', 25);
    $users = (new UserIndexQuery($request))->build()->paginate($perPage);

    return response()->json([
      'success' => true,
      'data' => UserResource::collection($users),
      'pagination' => [
        'current_page' => $users->currentPage(),
        'per_page' => $users->perPage(),
        'from' => $users->firstItem(),
        'to' => $users->lastItem(),
        'total' => $users->total(),
        'last_page' => $users->lastPage(),
      ],
    ]);
  }

  public function store(StoreUserRequest $request, UserProvisioningService $provisioningService): JsonResponse
  {
    $this->authorize('create', User::class);

    $user = $provisioningService->createFromAdminStore($request->validated());

    return response()->json([
      'success' => true,
      'message' => 'User created successfully',
      'data' => new UserResource($user),
    ], 201);
  }

  public function show(User $user): JsonResponse
  {
    $this->authorize('view', $user);

    $user->load('roles', 'permissions');

    return response()->json([
      'success' => true,
      'data' => new UserResource($user),
    ]);
  }

  public function update(UpdateUserRequest $request, User $user): JsonResponse
  {
    $this->authorize('update', $user);
    $validated = $request->validated();

    if (isset($validated['role']) && $user->id === auth()->id()) {
      return response()->json([
        'success' => false,
        'message' => 'You cannot change your own role',
      ], 403);
    }

    DB::transaction(function () use ($user, $validated) {
      $user->fill([
        'firstname' => $validated['firstname'] ?? $user->firstname,
        'lastname' => $validated['lastname'] ?? $user->lastname,
        'username' => array_key_exists('username', $validated) ? $validated['username'] : $user->username,
        'email' => $validated['email'] ?? $user->email,
      ]);

      if (isset($validated['password'])) {
        $user->password = Hash::make($validated['password']);
      }

      $user->save();

      if (isset($validated['role'])) {
        $user->syncRoles([$validated['role']]);
      }
    });

    $user->load('roles');

    return response()->json([
      'success' => true,
      'message' => 'User updated successfully',
      'data' => new UserResource($user),
    ]);
  }

  public function destroy(User $user): JsonResponse
  {
    $this->authorize('delete', $user);

    if ($user->id === auth()->id()) {
      return response()->json([
        'success' => false,
        'message' => 'You cannot delete your own account',
      ], 403);
    }

    $user->delete();

    return response()->json([
      'success' => true,
      'message' => 'User deleted successfully',
    ]);
  }

  public function batchDestroy(BatchDestroyUserRequest $request): JsonResponse
  {
    $this->authorize('deleteAny', User::class);

    $validated = $request->validated();

    $ids = $validated['ids'];

    if (in_array(auth()->id(), $ids)) {
      return response()->json([
        'success' => false,
        'message' => 'You cannot delete your own account',
      ], 403);
    }

    $users = User::whereIn('id', $ids)->get();

    foreach ($users as $user) {
      $this->authorize('delete', $user);
    }

    $deletedCount = User::whereIn('id', $ids)->delete();

    return response()->json([
      'success' => true,
      'message' => 'Users deleted successfully',
      'deleted_count' => $deletedCount,
    ]);
  }

  public function restore(string $user): JsonResponse
  {
    $userModel = User::withTrashed()->findOrFail($user);

    $this->authorize('restore', $userModel);

    if (! $userModel->trashed()) {
      return response()->json([
        'success' => false,
        'message' => 'User is not deleted',
      ], 422);
    }

    $userModel->restore();

    return response()->json([
      'success' => true,
      'message' => 'User restored successfully',
    ]);
  }

  public function batchRestore(BatchRestoreUserRequest $request): JsonResponse
  {
    $this->authorize('restoreAny', User::class);

    $validated = $request->validated();

    $ids = $validated['ids'];

    $users = User::withTrashed()->whereIn('id', $ids)->get();

    foreach ($users as $user) {
      $this->authorize('restore', $user);
    }

    $restoredCount = 0;
    DB::transaction(function () use ($users, &$restoredCount) {
      foreach ($users as $user) {
        if ($user->trashed()) {
          $user->restore();
          $restoredCount++;
        }
      }
    });

    return response()->json([
      'success' => true,
      'message' => 'Users restored successfully',
      'restored_count' => $restoredCount,
    ]);
  }

  public function list(Request $request): JsonResponse
  {
    $this->authorize('viewAny', User::class);

    $users = User::get();

    return response()->json([
      'success' => true,
      'data' => $users->map(fn ($u) => [
        'id' => $u->id,
        'firstname' => $u->firstname,
        'lastname' => $u->lastname,
      ])->values(),
    ]);
  }

  public function updateProfile(UpdateProfileRequest $request, ProfileUpdateService $profileUpdateService): JsonResponse
  {
    $user = auth()->user();
    $user = $profileUpdateService->update($user, $request->validated(), $request);

    return response()->json([
      'success' => true,
      'message' => 'Profile updated successfully',
      'data' => new UserResource($user),
    ]);
  }

  public function updatePassword(UpdatePasswordRequest $request): JsonResponse
  {
    $user = auth()->user();
    $validated = $request->validated();

    $user->password = Hash::make($validated['password']);
    $user->tokens()->delete();
    $user->save();

    return response()->json([
      'success' => true,
      'message' => 'Password updated successfully',
    ]);
  }
}
