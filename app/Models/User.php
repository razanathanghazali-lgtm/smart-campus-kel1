<?php

namespace App\Models;

use App\Enums\AcademicStatus;
use App\Support\Roles;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'faculty_id',
        'study_program_id',
        'name',
        'email',
        'password',
        'nim_nip',
        'nim_legacy',
        'academic_status',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function letterRequests(): HasMany
    {
        return $this->hasMany(LetterRequest::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function roleCode(): string
    {
        return $this->role?->code ?? '';
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->roleCode(), $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Roles::ADMIN);
    }

    /** Service users: student, lecturer, staff. */
    public function isServiceUser(): bool
    {
        return in_array($this->roleCode(), Roles::serviceUsers(), true);
    }

    public function academicStatusEnum(): ?AcademicStatus
    {
        return $this->academic_status ? AcademicStatus::tryFrom($this->academic_status) : null;
    }

    public function isAcademicallyActive(): bool
    {
        return $this->academic_status === AcademicStatus::Active->value;
    }

    public function roleLabel(): string
    {
        return Roles::label($this->roleCode());
    }

    /** Whether this user may see announcements for its faculty/program. */
    public function announcementScopeMatches(Announcement $announcement): bool
    {
        return match ($announcement->scope) {
            'all' => true,
            'faculty' => $announcement->faculty_id !== null && $announcement->faculty_id === $this->faculty_id,
            'program' => $announcement->study_program_id !== null && $announcement->study_program_id === $this->study_program_id,
            default => false,
        };
    }
}
