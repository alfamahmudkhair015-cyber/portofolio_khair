<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * POST /api/login
     * Tukar email + password dengan Bearer token Sanctum.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        // Hash::check tetap dijalankan (terhadap hash bcrypt tiruan) walau user tidak ada, agar waktu
        // respons tidak membocorkan apakah email terdaftar. Pesan error sengaja generik (tidak menyebut mana yang salah).
        $hash = $user?->password ?? '$2y$12$GizLJYFey2CiUlRNTqqDVenp6/M3Zve7FZxYjGb.ulFfZFbXlLaz2';
        if (! Hash::check($credentials['password'], $hash) || ! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Email atau password salah.',
                'data' => null,
            ], 401);
        }

        // Token kedaluwarsa otomatis (SANCTUM_TOKEN_EXPIRATION menit; null = tanpa batas).
        $minutes = config('sanctum.expiration');
        $token = $user->createToken('admin-panel', ['*'], $minutes ? now()->addMinutes((int) $minutes) : null)->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Login berhasil.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
            ],
        ]);
    }

    /** GET /api/me: identitas pemilik token (cek sesi aktif). */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'status' => 'success',
            'message' => 'Sesi valid.',
            'data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
        ]);
    }

    /** POST /api/logout: cabut HANYA token yang sedang dipakai. */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Logout berhasil. Token telah dicabut.',
            'data' => null,
        ]);
    }
}
