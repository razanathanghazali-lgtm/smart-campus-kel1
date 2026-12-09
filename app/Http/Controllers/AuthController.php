<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\Faculty;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function showRegister(): View
    {
        return view('auth.register', [
            'faculties' => Faculty::where('is_active', true)->orderBy('name')->get(),
            'studyPrograms' => StudyProgram::where('is_active', true)->orderBy('name')->get(),
            'roles' => Role::whereIn('code', Roles::serviceUsers())->get(),
        ]);
    }

    /** FR-U1. */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $roleCode = $request->input('role', Roles::STUDENT);
        if (! in_array($roleCode, Roles::serviceUsers(), true)) {
            $roleCode = Roles::STUDENT;
        }

        $role = Role::where('code', $roleCode)->firstOrFail();

        // Uniqueness on normalized NIM (BR-08/BR-09).
        $nim = $request->normalizedNim();
        if ($nim !== null && User::where('nim_nip', $nim)->exists()) {
            throw ValidationException::withMessages(['nim_nip' => 'NIM/NIP sudah terdaftar.']);
        }

        $user = User::create([
            'role_id' => $role->id,
            'faculty_id' => $request->input('faculty_id'),
            'study_program_id' => $request->input('study_program_id'),
            'name' => $request->input('name'),
            'email' => mb_strtolower(trim($request->input('email'))),
            'password' => $request->input('password'),
            'nim_nip' => $nim,
            'nim_legacy' => trim($request->input('nim_nip')) ?: null,
            'is_active' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Akun berhasil dibuat.');
    }

    /** FR-U2 with throttle: 5 failed attempts lock out for 1 minute. */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $key = Str::lower($request->input('email')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan. Coba lagi dalam '.$seconds.' detik.',
            ])->status(429);
        }

        $credentials = [
            'email' => mb_strtolower(trim($request->input('email'))),
            'password' => $request->input('password'),
        ];

        $user = User::where('email', $credentials['email'])->first();

        if ($user === null || ! $user->is_active || ! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            // Generic message; don't reveal which field was wrong (UI principle 12.4).
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
