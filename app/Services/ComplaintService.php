<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Exceptions\BookingNotAllowedException;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ComplaintService
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array{facility_id:int, category:string, description:string, photo_path?:?string}  $data
     */
    public function report(User $user, array $data): Complaint
    {
        return DB::transaction(function () use ($user, $data): Complaint {
            $complaint = Complaint::create([
                'user_id' => $user->id,
                'facility_id' => $data['facility_id'],
                'category' => $data['category'],
                'description' => $data['description'],
                'photo_path' => $data['photo_path'] ?? null,
                'status' => ComplaintStatus::Reported->value,
            ]);

            $this->activityLogger->log('complaint.created', $complaint, null, ComplaintStatus::Reported->value, $user);
            $this->notifications->notify(
                $user,
                'complaint',
                'Laporan kerusakan diterima',
                'Laporan Anda sedang ditinjau.',
                'complaints',
                $complaint->id,
            );

            return $complaint->refresh();
        });
    }

    /** FR-C2: change status + handling note. */
    public function updateStatus(User $actor, Complaint $complaint, ComplaintStatus $target, ?string $note): Complaint
    {
        return DB::transaction(function () use ($actor, $complaint, $target, $note): Complaint {
            $complaint = Complaint::whereKey($complaint->id)->lockForUpdate()->firstOrFail();
            $old = $complaint->status;

            $allowed = match ($target) {
                ComplaintStatus::InProgress, ComplaintStatus::Rejected => $old === ComplaintStatus::Reported->value,
                ComplaintStatus::Resolved => $old === ComplaintStatus::InProgress->value,
                default => false,
            };

            if (! $allowed) {
                throw new BookingNotAllowedException('Transisi status tidak diizinkan.');
            }

            $complaint->status = $target->value;
            $complaint->handled_by = $actor->id;
            $complaint->resolution_note = $note;

            if ($target === ComplaintStatus::Resolved || $target === ComplaintStatus::Rejected) {
                $complaint->resolved_at = now();
            }

            $complaint->save();

            $this->activityLogger->log('complaint.'.$target->value, $complaint, $old, $target->value, $actor);

            $owner = $complaint->user;
            if ($owner !== null) {
                $this->notifications->notify(
                    $owner,
                    'complaint',
                    'Status pengaduan diperbarui',
                    'Laporan Anda kini '.$target->label().($note ? ': '.$note : '.'),
                    'complaints',
                    $complaint->id,
                );
            }

            return $complaint->refresh();
        });
    }
}
