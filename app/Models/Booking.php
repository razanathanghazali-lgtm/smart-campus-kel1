<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'facility_id',
        'session_id',
        'booking_date',
        'purpose',
        'status',
        'slot_key',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TimeSession::class, 'session_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function statusEnum(): BookingStatus
    {
        return BookingStatus::from($this->status);
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }

    /** Whether the session has already started (BR-04). */
    public function sessionStarted(): bool
    {
        $start = $this->booking_date->copy()->setTimeFromTimeString(
            $this->session?->start_time ? substr($this->session->start_time, 0, 5) : '00:00'
        );

        return now()->gte($start);
    }
}
