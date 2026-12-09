<?php

namespace App\Models;

use App\Enums\LetterStatus;
use Database\Factories\LetterRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterRequest extends Model
{
    /** @use HasFactory<LetterRequestFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'letter_type_id',
        'purpose',
        'status',
        'manual_verification',
        'approved_by',
        'letter_number',
        'reject_reason',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'manual_verification' => 'boolean',
            'processed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function statusEnum(): LetterStatus
    {
        return LetterStatus::from($this->status);
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }
}
