<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'string'], 'password' => ['required', 'string']]);

        $key = Str::lower($request->input('email')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json(['message' => 'Terlalu banyak percobaan.'], 429);
        }

        $credentials = ['email' => mb_strtolower(trim($request->input('email'))), 'password' => $request->input('password')];
        $user = User::where('email', $credentials['email'])->first();

        if ($user === null || ! $user->is_active || ! Auth::attempt($credentials)) {
            RateLimiter::hit($key, 60);

            return response()->json(['message' => 'Email atau password salah.'], 422);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return response()->json(['data' => $this->userPayload($user), 'message' => 'Login berhasil']);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logout berhasil']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->userPayload($request->user())]);
    }

    /** @return array<string, mixed> */
    private function userPayload(User $user): array
    {
        $user->loadMissing(['role', 'faculty', 'studyProgram']);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'nim_nip' => $user->nim_nip,
            'role' => $user->roleCode(),
            'faculty' => $user->faculty?->name,
            'study_program' => $user->studyProgram?->name,
            'academic_status' => $user->academic_status,
            'is_active' => $user->is_active,
        ];
    }
}
