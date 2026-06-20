<?php

namespace App\Http\Controllers\Portal\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Api\Concerns\RespondsWithJson;
use App\Http\Resources\Portal\PortalUserResource;
use App\Portal\Enums\PortalUserStatus;
use App\Portal\Models\PortalUser;
use App\Portal\Services\PortalAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use RespondsWithJson;

    public function register(Request $request, PortalAuthService $auth): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(PortalUser::class, 'email')],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'target_exam' => ['nullable', 'in:jamb,post_utme,both,other'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $auth->register($validated);
        $token = $user->createToken($validated['device_name'] ?? 'portal-api')->plainTextToken;

        return $this->success([
            'user' => new PortalUserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Registration successful.', 201);
    }

    public function login(Request $request, PortalAuthService $auth): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $user = PortalUser::query()->where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        if ($user->status !== PortalUserStatus::Active) {
            return $this->error('Your account is suspended or inactive.', 403);
        }

        $auth->recordLogin($user, $request->ip());
        $token = $user->createToken($validated['device_name'] ?? 'portal-api')->plainTextToken;

        return $this->success([
            'user' => new PortalUserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Login successful.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success(new PortalUserResource($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->success(null, 'Logged out.');
    }
}
