<?php

namespace App\Http\Controllers;

use App\Models\Faculty;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\NimNormalizer;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    /** /admin/pengguna. */
    public function index(Request $request): View
    {
        $search = $request->query('q');
        $role = $request->query('role');

        $users = User::with(['role', 'faculty', 'studyProgram'])
            ->when($search, fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('nim_nip', 'like', "%{$search}%")))
            ->when($role, fn ($q) => $q->whereHas('role', fn ($r) => $r->where('code', $role)))
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => Role::orderBy('name')->get(),
            'search' => $search,
            'role' => $role,
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => new User,
            'roles' => Role::orderBy('name')->get(),
            'faculties' => Faculty::where('is_active', true)->orderBy('name')->get(),
            'studyPrograms' => StudyProgram::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', [
            'user' => $user->load(['role', 'faculty', 'studyProgram']),
            'roles' => Role::orderBy('name')->get(),
            'faculties' => Faculty::where('is_active', true)->orderBy('name')->get(),
            'studyPrograms' => StudyProgram::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateUser($request);

        $user = User::create([
            'role_id' => $data['role_id'],
            'faculty_id' => $data['faculty_id'] ?? null,
            'study_program_id' => $data['study_program_id'] ?? null,
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'password' => Hash::make($data['password'] ?? Str::random(12)),
            'nim_nip' => NimNormalizer::normalize($data['nim_nip'] ?? null),
            'academic_status' => $data['academic_status'] ?? null,
            'is_active' => true,
        ]);

        $this->activityLogger->log('user.created', $user, null, null, $request->user());

        return redirect()->route('admin.pengguna.index')->with('success', 'Pengguna dibuat.');
    }

    /** FR-U4: manage user + role. */
    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validateUser($request, $user);
        $this->assertUniqueNim($data['nim_nip'] ?? null, $user?->id);

        // Can't revoke the last admin's admin role (FR-U4).
        if ($user->isAdmin() && (int) $data['role_id'] !== $user->role_id) {
            $this->ensureNotLastAdmin($user);
        }

        $oldRole = $user->role?->code;
        $newRole = Role::find($data['role_id'])?->code;

        $user->forceFill([
            'role_id' => $data['role_id'],
            'faculty_id' => $data['faculty_id'] ?? null,
            'study_program_id' => $data['study_program_id'] ?? null,
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'nim_nip' => NimNormalizer::normalize($data['nim_nip'] ?? null),
            'academic_status' => $data['academic_status'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ])->save();

        if (! empty($data['password'])) {
            $user->forceFill(['password' => Hash::make($data['password'])])->save();
        }

        if ($oldRole !== $newRole) {
            // Perubahan peran tercatat di activity_logs (FR-U4).
            $this->activityLogger->log('user.role_changed', $user, $oldRole, $newRole, $request->user());
        }

        return back()->with('success', 'Pengguna diperbarui.');
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $request->validate(['role' => ['required', Rule::in(Roles::all())]]);

        $role = Role::where('code', $request->input('role'))->firstOrFail();
        $oldRole = $user->role?->code;

        // Can't revoke the last admin (FR-U4).
        if ($user->isAdmin() && $role->code !== Roles::ADMIN) {
            $this->ensureNotLastAdmin($user);
        }

        $user->forceFill(['role_id' => $role->id])->save();
        $this->activityLogger->log('user.role_changed', $user, $oldRole, $role->code, $request->user());

        return back()->with('success', 'Peran diperbarui.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->isAdmin() && $user->is_active && ! $request->boolean('is_active')) {
            $this->ensureNotLastAdmin($user);
        }

        $user->forceFill(['is_active' => $request->boolean('is_active')])->save();

        return back()->with('success', 'Status pengguna diperbarui.');
    }

    /** @return array<string, mixed> */
    private function validateUser(Request $request, ?User $user = null): array
    {
        $id = $user?->id;

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:filter', 'max:150', Rule::unique('users', 'email')->ignore($id)],
            'nim_nip' => ['nullable', 'string', 'max:40', Rule::unique('users', 'nim_nip')->ignore($id)],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'faculty_id' => ['nullable', 'integer', 'exists:faculties,id'],
            'study_program_id' => ['nullable', 'integer', 'exists:study_programs,id'],
            'academic_status' => ['nullable', 'in:active,leave,graduated'],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    private function assertUniqueNim(?string $nim, ?int $ignoreId): void
    {
        $normalized = NimNormalizer::normalize($nim);
        if ($normalized === null) {
            return;
        }

        $query = User::where('nim_nip', $normalized);
        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages(['nim_nip' => 'NIM/NIP sudah terdaftar.']);
        }
    }

    private function ensureNotLastAdmin(User $user): void
    {
        $adminRoleId = Role::where('code', Roles::ADMIN)->value('id');
        $adminCount = User::where('role_id', $adminRoleId)->where('is_active', true)->count();

        if ($adminCount <= 1) {
            throw ValidationException::withMessages(['role' => 'Tidak dapat mencabut peran admin terakhir.']);
        }
    }
}
