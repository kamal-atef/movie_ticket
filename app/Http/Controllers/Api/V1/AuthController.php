<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(10)],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);
        $user = User::create([
            'full_name' => $data['full_name'], 'email' => strtolower($data['email']),
            'password_hash' => Hash::make($data['password']), 'phone' => $data['phone'] ?? null,
            'role' => 'customer', 'active' => true,
        ]);

        return $this->issueToken($user, $data['device_name'] ?? 'api', 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'], 'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);
        $user = User::where('email', strtolower($data['email']))->first();
        if (!$user || !$user->active || !Hash::check($data['password'], $user->password_hash)) {
            return response()->json(['message' => 'Email or password is incorrect.', 'error' => ['code' => 'invalid_credentials']], 422);
        }

        return $this->issueToken($user, $data['device_name'] ?? 'api');
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->userData($request->user())]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $data = $request->validate(['full_name' => ['sometimes', 'required', 'string', 'min:2', 'max:120'], 'phone' => ['sometimes', 'nullable', 'string', 'max:30']]);
        $request->user()->fill($data)->save();
        return response()->json(['data' => $this->userData($request->user()->fresh())]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate(['current_password' => ['required', 'string'], 'password' => ['required', 'confirmed', Password::min(10)]]);
        if (!Hash::check($data['current_password'], $request->user()->password_hash)) {
            throw ValidationException::withMessages(['current_password' => 'The current password is incorrect.']);
        }
        $request->user()->update(['password_hash' => Hash::make($data['password'])]);
        $request->user()->apiTokens()->delete();
        return response()->json(['message' => 'Password updated. Sign in again to issue a new API token.']);
    }

    public function tokens(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()->apiTokens()->latest()->get(['id', 'name', 'last_used_at', 'expires_at', 'created_at'])]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->attributes->get('api_token')?->delete();
        return response()->json(['message' => 'Token revoked.']);
    }

    public function revoke(Request $request, int $token): JsonResponse
    {
        $record = $request->user()->apiTokens()->findOrFail($token);
        $record->delete();
        return response()->json(['message' => 'Token revoked.']);
    }

    private function issueToken(User $user, string $name, int $status = 200): JsonResponse
    {
        $plain = Str::random(80);
        $record = $user->apiTokens()->create([
            'name' => $name,
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->addDays(90),
        ]);

        return response()->json([
            'data' => ['token_type' => 'Bearer', 'access_token' => $plain, 'expires_at' => $record->expires_at, 'user' => $this->userData($user)],
        ], $status);
    }

    private function userData(User $user): array
    {
        return [
            'id' => $user->id, 'name' => $user->full_name, 'email' => $user->email,
            'phone' => $user->phone, 'role' => $user->role, 'branch_id' => $user->branch_id,
        ];
    }
}
