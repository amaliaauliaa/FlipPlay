<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    /** POST /api/auth/register */
    public function register(RegisterRequest $request): JsonResponse
    {
        // Password di-hash otomatis oleh cast "hashed" di model User
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'role' => $request->validated('role', User::ROLE_USER),
        ]);

        return response()->json([
            'message' => 'Registration successful',
            'data' => new UserResource($user),
        ], 201);
    }

    /** POST /api/auth/login */
    public function login(LoginRequest $request): JsonResponse
    {
        // attempt() mencocokkan email + password, lalu mengembalikan token JWT (atau false)
        if (! $token = auth('api')->attempt($request->validated())) {
            return response()->json(['message' => 'Invalid email or password'], 401);
        }

        return response()->json([
            'message' => 'Login successful',
            'data' => [
                'user' => new UserResource(auth('api')->user()),
                'access_token' => $token,
                'token_type' => 'bearer',
                'expires_in' => auth('api')->factory()->getTTL() * 60, // detik
            ],
        ]);
    }

    /** GET /api/auth/me  (alias: GET /api/me) */
    public function me(): UserResource
    {
        return new UserResource(auth('api')->user());
    }

    /** POST /api/auth/logout - token dimasukkan ke blacklist */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json(['message' => 'Successfully logged out']);
    }
}
