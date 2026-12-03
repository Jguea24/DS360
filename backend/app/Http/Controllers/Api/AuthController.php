<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        return response()->json([
            'message' => 'Cuenta creada correctamente. Ya puedes iniciar sesión.',
            'user' => $this->userPayload($request->createUser()),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $isWeb = $request->header('X-Client-Type') === 'web';
        if ($isWeb && ! $request->hasSession()) {
            return response()->json(['message' => 'Este sitio no está autorizado para iniciar sesión. Añade su dominio a SANCTUM_STATEFUL_DOMAINS.'], 403);
        }

        $user = User::where('email', strtolower($credentials['email']))->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['El correo o la contraseña no son correctos.'],
            ]);
        }

        if ($isWeb) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();

            return response()->json(['user' => $this->userPayload($user)]);
        }

        $token = $user->createToken('ds360-app')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->userPayload($user),
        ]);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userPayload($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        } else {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    private function userPayload(User $user): array
    {
        return $user->only(['id', 'name', 'first_name', 'last_name', 'email', 'role']);
    }
}
