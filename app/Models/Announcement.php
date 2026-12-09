<?php

namespace App\Models;

use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'body',
        'scope',
        'faculty_id',
        'study_program_id',
        'published_at',
        'expires_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    /** Visible now (published, not expired)? */
    public function isCurrentlyVisible(): bool
    {
        $now = now();

        if ($this->published_at && $this->published_at->gt($now)) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->lte($now)) {
            return false;
        }

        return true;
    }

    public function scopeLabel(): string
    {
        return match ($this->scope) {
            'all' => 'Seluruh kampus',
            'faculty' => 'Fakultas',
            'program' => 'Program studi',
            default => $this->scope,
        };
    }
}
