<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(): View
    {
        return view('profile', [
            'user' => auth()->user()->load(['role', 'faculty', 'studyProgram']),
            'faculties' => Faculty::where('is_active', true)->orderBy('name')->get(),
            'studyPrograms' => StudyProgram::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /** FR-U3: update profile; email/NIM uniqueness validated. */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $nim = $request->normalizedNim();

        if ($nim !== null && User::where('nim_nip', $nim)->whereKeyNot($user->id)->exists()) {
            throw ValidationException::withMessages(['nim_nip' => 'NIM/NIP sudah terdaftar.']);
        }

        $user->forceFill([
            'name' => $request->input('name'),
            'email' => mb_strtolower(trim($request->input('email'))),
            'nim_nip' => $nim,
            'faculty_id' => $request->input('faculty_id'),
            'study_program_id' => $request->input('study_program_id'),
        ])->save();

        return back()->with('success', 'Profil diperbarui.');
    }

    /** FR-U3: change password. */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->forceFill([
            'password' => Hash::make($request->input('password')),
        ])->save();

        return back()->with('success', 'Password diperbarui.');
    }
}
