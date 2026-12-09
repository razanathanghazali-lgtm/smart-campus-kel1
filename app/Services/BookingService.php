<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BookingNotAllowedException;
use App\Exceptions\MaxSessionsExceededException;
use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\TimeSession;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Create a booking (FR-F1/F2/F3/F4, BR-01..BR-04) inside one DB transaction.
     *
     * @param  array{facility_id:int, session_id:int, booking_date:string, purpose:string}  $data
     */
    public function create(User $user, array $data): Booking
    {
        return DB::transaction(function () use ($user, $data): Booking {
            $facility = Facility::whereKey($data['facility_id'])->lockForUpdate()->firstOrFail();
            $session = TimeSession::findOrFail($data['session_id']);
            $date = Carbon::parse($data['booking_date'])->startOfDay();

            if (! $facility->is_active) {
                throw new BookingNotAllowedException('Ruang tidak aktif.');
            }

            if (! $session->is_active) {
                throw new BookingNotAllowedException('Sesi tidak aktif.');
            }

            $this->assertDateWindow($date);
            $this->assertSessionNotStarted($facility, $session, $date);

            $category = $facility->category;
            $activeScope = Booking::where('facility_id', $facility->id)
                ->whereDate('booking_date', $date->toDateString())
                ->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Approved->value]);

            // BR-01: reject a slot already occupied (within the locked transaction).
            if ((clone $activeScope)->where('session_id', $session->id)->exists()) {
                throw new SlotUnavailableException(
                    $session->name.' pada '.$date->format('d-m-Y').' sudah dipesan'
                );
            }

            // BR-02: per-category max active sessions per facility per day.
            $activeCount = (clone $activeScope)->count();
            if ($activeCount + 1 > (int) $category->max_sessions_per_day) {
                throw new MaxSessionsExceededException(
                    'Batas sesi per hari untuk kategori '.$category->name
                    .' adalah '.$category->max_sessions_per_day.'.'
                );
            }

            $requiresApproval = (bool) $category->requires_approval;
            $status = $requiresApproval ? BookingStatus::Pending : BookingStatus::Approved;

            try {
                $booking = Booking::create([
                    'user_id' => $user->id,
                    'facility_id' => $facility->id,
                    'session_id' => $session->id,
                    'booking_date' => $date->toDateString(),
                    'purpose' => $data['purpose'],
                    'status' => $status->value,
                    'slot_key' => $this->slotKey($facility->id, $session->id, $date->toDateString()),
                ]);
            } catch (QueryException $e) {
                // Database-level unique constraint on slot_key rejected a duplicate (BR-01).
                throw new SlotUnavailableException(
                    $session->name.' pada '.$date->format('d-m-Y').' sudah dipesan'
                );
            }

            $this->activityLogger->log('booking.created', $booking, null, $status->value, $user);
            $this->notifications->notify(
                $user,
                'booking',
                'Pemesanan dibuat',
                $facility->name.' '.$session->name.' '.$date->format('d-m-Y')
                    .($requiresApproval ? ' menunggu persetujuan pengelola.' : ' disetujui.'),
                'bookings',
                $booking->id,
            );

            return $booking->refresh();
        });
    }

    /**
     * Cancel a booking (FR-F5, BR-04, BR-05, BR-06). Status change only; row kept.
     */
    public function cancel(User $actor, Booking $booking, ?string $reason, bool $byManager): Booking
    {
        return DB::transaction(function () use ($actor, $booking, $reason, $byManager): Booking {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! in_array($booking->status, [BookingStatus::Pending->value, BookingStatus::Approved->value], true)) {
                throw new BookingNotAllowedException('Pemesanan ini tidak dapat dibatalkan.');
            }

            // BR-04: users cannot cancel once the session has started.
            if (! $byManager && $booking->sessionStarted()) {
                throw new BookingNotAllowedException('Sesi yang waktu mulainya sudah lewat tidak dapat dibatalkan.');
            }

            // BR-06: cancellation by a manager requires a reason.
            if ($byManager && ($reason === null || trim($reason) === '')) {
                throw new BookingNotAllowedException('Alasan pembatalan wajib diisi.');
            }

            $old = $booking->status;
            $booking->forceFill([
                'status' => BookingStatus::Cancelled->value,
                'slot_key' => null,
                'cancelled_at' => now(),
                'cancelled_by' => $actor->id,
                'cancel_reason' => $reason,
            ])->save();

            $this->activityLogger->log('booking.cancelled', $booking, $old, BookingStatus::Cancelled->value, $actor);

            $owner = $booking->user;
            if ($owner !== null) {
                $this->notifications->notify(
                    $owner,
                    'booking',
                    'Pemesanan dibatalkan',
                    ($booking->facility?->name ?? 'Ruang').' '.($booking->session?->name ?? '')
                        .' '.$booking->booking_date->format('d-m-Y').' dibatalkan'
                        .($reason ? ': '.$reason : '.'),
                    'bookings',
                    $booking->id,
                );
            }

            return $booking->refresh();
        });
    }

    /** Approve a pending booking (FR-F4). */
    public function approve(User $actor, Booking $booking): Booking
    {
        return $this->transition($actor, $booking, BookingStatus::Approved, 'booking.approved', 'Pemesanan disetujui');
    }

    /** Reject a pending booking. */
    public function reject(User $actor, Booking $booking, ?string $reason = null): Booking
    {
        return $this->transition($actor, $booking, BookingStatus::Rejected, 'booking.rejected', 'Pemesanan ditolak', $reason);
    }

    /** Mark an approved booking completed. */
    public function complete(User $actor, Booking $booking): Booking
    {
        return $this->transition($actor, $booking, BookingStatus::Completed, 'booking.completed', 'Pemesanan selesai');
    }

    private function transition(
        User $actor,
        Booking $booking,
        BookingStatus $target,
        string $action,
        string $title,
        ?string $reason = null,
    ): Booking {
        return DB::transaction(function () use ($actor, $booking, $target, $action, $title, $reason): Booking {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $old = $booking->status;

            $allowed = match ($target) {
                BookingStatus::Approved, BookingStatus::Rejected => $old === BookingStatus::Pending->value,
                BookingStatus::Completed => $old === BookingStatus::Approved->value,
                default => false,
            };

            if (! $allowed) {
                throw new BookingNotAllowedException('Transisi status tidak diizinkan.');
            }

            $fill = ['status' => $target->value];
            // Rejected/cancelled bookings no longer occupy the slot.
            if (! $target->occupiesSlot()) {
                $fill['slot_key'] = null;
            }

            $booking->forceFill($fill)->save();

            $this->activityLogger->log($action, $booking, $old, $target->value, $actor);

            $owner = $booking->user;
            if ($owner !== null) {
                $this->notifications->notify(
                    $owner,
                    'booking',
                    $title,
                    ($booking->facility?->name ?? 'Ruang').' '.($booking->session?->name ?? '')
                        .' '.$booking->booking_date->format('d-m-Y')
                        .($reason ? ': '.$reason : '.'),
                    'bookings',
                    $booking->id,
                );
            }

            return $booking->refresh();
        });
    }

    private function assertDateWindow(Carbon $date): void
    {
        $today = now()->startOfDay();
        $maxDays = (int) config('campus.booking.max_days_ahead', 30);

        // BR-03: today or later, at most N days ahead (configurable).
        if ($date->lt($today)) {
            throw new BookingNotAllowedException('Tanggal pemesanan tidak boleh lampau.');
        }

        if ($date->gt($today->copy()->addDays($maxDays))) {
            throw new BookingNotAllowedException('Tanggal pemesanan paling jauh '.$maxDays.' hari ke depan.');
        }
    }

    private function assertSessionNotStarted(Facility $facility, TimeSession $session, Carbon $date): void
    {
        // BR-04: cannot book a session whose start time has passed.
        $start = $date->copy()->setTimeFromTimeString(substr($session->start_time, 0, 5));

        if (now()->gte($start)) {
            throw new BookingNotAllowedException('Sesi yang waktu mulainya sudah lewat tidak dapat dipesan.');
        }
    }

    public function slotKey(int $facilityId, int $sessionId, string $date): string
    {
        return $facilityId.'-'.$sessionId.'-'.$date;
    }
}
