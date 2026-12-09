<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\NimNormalizer;
use App\Support\Roles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 20), 50);
        $users = User::with(['role', 'faculty', 'studyProgram'])->orderBy('name')->paginate($perPage);

        return response()->json(['data' => $users]);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json(['data' => $user->load(['role', 'faculty', 'studyProgram'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateUser($request);
        $user = User::create([
            'role_id' => $data['role_id'],
            'faculty_id' => $data['faculty_id'] ?? null,
            'study_program_id' => $data['study_program_id'] ?? null,
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'password' => $data['password'] ?? Str::random(12),
            'nim_nip' => NimNormalizer::normalize($data['nim_nip'] ?? null),
            'academic_status' => $data['academic_status'] ?? null,
            'is_active' => true,
        ]);

        return response()->json(['data' => $user, 'message' => 'Pengguna dibuat'], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $data = $this->validateUser($request, $user);
        unset($data['password']);
        $user->fill($data)->save();

        return response()->json(['data' => $user->refresh(), 'message' => 'Pengguna diperbarui']);
    }

    /** PATCH /users/{id}/role. */
    public function updateRole(Request $request, User $user): JsonResponse
    {
        $request->validate(['role' => ['required', Rule::in(Roles::all())]]);
        $role = Role::where('code', $request->input('role'))->firstOrFail();

        // Can't revoke last admin (FR-U4).
        if ($user->isAdmin() && $role->code !== Roles::ADMIN) {
            $adminRoleId = Role::where('code', Roles::ADMIN)->value('id');
            if (User::where('role_id', $adminRoleId)->where('is_active', true)->count() <= 1) {
                return response()->json(['message' => 'Tidak dapat mencabut peran admin terakhir.'], 422);
            }
        }

        $user->forceFill(['role_id' => $role->id])->save();

        return response()->json(['data' => $user->refresh(), 'message' => 'Peran diperbarui']);
    }

    /** @return array<string, mixed> */
    private function validateUser(Request $request, ?User $user = null): array
    {
        $id = $user?->id;

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:filter', 'max:150', Rule::unique('users', 'email')->ignore($id)],
            'nim_nip' => ['nullable', 'string', 'max:40'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'faculty_id' => ['nullable', 'integer', 'exists:faculties,id'],
            'study_program_id' => ['nullable', 'integer', 'exists:study_programs,id'],
            'academic_status' => ['nullable', 'in:active,leave,graduated'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);
    }
}
