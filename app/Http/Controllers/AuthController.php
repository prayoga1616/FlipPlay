<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    // POST /api/register  (public)
    public function register(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|min:3|max:50|unique:users,username',
            'email'    => 'nullable|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role'     => 'nullable|in:user,creator',
        ]);
        $user = User::create([
            'username' => $data['username'],
            'email'    => $data['email'] ?? null,
            'password' => Hash::make($data['password']),
            'role'     => $data['role'] ?? 'user',
        ]);
        return response()->json([
            'id' => $user->id, 'username' => $user->username, 'role' => $user->role,
        ], 201);
    }

    // POST /api/login  (public) — returns Bearer JWT
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);
        if (! $token = auth('api')->attempt($credentials)) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }
        return $this->respondWithToken($token);
    }

    // GET /api/me  (protected)
    public function me()
    {
        return response()->json(auth('api')->user());
    }

    // POST /api/logout  (protected) — invalidates the presented token
    public function logout()
    {
        auth('api')->logout();
        return response()->json(['message' => 'Logged out']);
    }

    protected function respondWithToken(string $token)
    {
        $u = auth('api')->user();
        return response()->json([
            'token'      => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'user'       => ['id' => $u->id, 'username' => $u->username, 'role' => $u->role],
        ]);
    }
}
