<?php

namespace App\Services;

use App\Enums\LetterStatus;
use App\Exceptions\BookingNotAllowedException;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use App\Services\Academic\AcademicApiClient;
use App\Services\Academic\AcademicApiException;
use App\Services\Academic\AcademicStudent;
use App\Support\Roles;
use Illuminate\Support\Facades\DB;

class LetterService
{
    public function __construct(
        private readonly AcademicApiClient $academic,
        private readonly ActivityLogger $activityLogger,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Submit a letter request (FR-A1, FR-A2, BR-11, PRD 5.5).
     */
    public function submit(User $user, LetterType $type, string $purpose): LetterRequest
    {
        return DB::transaction(function () use ($user, $type, $purpose): LetterRequest {
            $manualVerification = false;
            $autoRejectReason = null;

            if ($type->requires_active_status) {
                [$manualVerification, $autoRejectReason] = $this->verifyActive($user);
            }

            $rejected = $autoRejectReason !== null;
            $status = $rejected ? LetterStatus::Rejected : LetterStatus::Pending;

            $letter = LetterRequest::create([
                'user_id' => $user->id,
                'letter_type_id' => $type->id,
                'purpose' => $purpose,
                'status' => $status->value,
                'manual_verification' => $manualVerification,
                'reject_reason' => $autoRejectReason,
                'processed_at' => $rejected ? now() : null,
            ]);

            $this->activityLogger->log(
                $rejected ? 'letter.rejected' : 'letter.created',
                $letter,
                null,
                $status->value,
                $user,
            );

            $this->notifications->notify(
                $user,
                'letter',
                $rejected ? 'Permohonan surat ditolak' : 'Permohonan surat diajukan',
                $rejected
                    ? ($autoRejectReason ?? 'Permohonan ditolak.')
                    : $type->name.' sedang diproses.'.($manualVerification ? ' Penanda verifikasi manual.' : ''),
                'letter_requests',
                $letter->id,
            );

            return $letter->refresh();
        });
    }

    /** FR-A3: start processing (pending -> processing). */
    public function process(User $actor, LetterRequest $letter, ?string $note = null): LetterRequest
    {
        return $this->transition($actor, $letter->id, LetterStatus::Processing, 'letter.processing', 'Permohonan surat diproses', null, $note);
    }

    /** FR-A3 + BR-11: approve (processing -> approved). */
    public function approve(User $actor, LetterRequest $letter, ?string $note = null): LetterRequest
    {
        return DB::transaction(function () use ($actor, $letter, $note): LetterRequest {
            $letter = LetterRequest::whereKey($letter->id)->lockForUpdate()->firstOrFail();

            if ($letter->status !== LetterStatus::Processing->value) {
                throw new BookingNotAllowedException('Transisi status tidak diizinkan.');
            }

            // BR-11: surat aktif kuliah only issued if academically active at approval.
            if ($letter->letterType?->requires_active_status) {
                [$manual, $rejectReason] = $this->verifyActive($letter->user);
                if ($manual) {
                    $letter->manual_verification = true;
                }

                if ($rejectReason !== null) {
                    return $this->rejectWithin($actor, $letter, $rejectReason, 'letter.rejected', 'Permohonan surat ditolak');
                }
            }

            $old = $letter->status;
            $letter->status = LetterStatus::Approved->value;
            $letter->approved_by = $actor->id;
            $letter->processed_at = now();
            $letter->letter_number = $this->generateLetterNumber($letter);
            $letter->save();

            $this->activityLogger->log('letter.approved', $letter, $old, LetterStatus::Approved->value, $actor);
            $this->notifyOwner($letter, 'Surat disetujui', $note);

            return $letter->refresh();
        });
    }

    /** FR-A3: reject; reject_reason required. */
    public function reject(User $actor, LetterRequest $letter, string $reason): LetterRequest
    {
        if (trim($reason) === '') {
            throw new BookingNotAllowedException('Alasan penolakan wajib diisi.');
        }

        return $this->transition($actor, $letter->id, LetterStatus::Rejected, 'letter.rejected', 'Permohonan surat ditolak', $reason);
    }

    /**
     * @return array{0:bool,1:?string} [manual_verification, auto_reject_reason]
     */
    private function verifyActive(User $user): array
    {
        if (! $user->hasRole(Roles::STUDENT)) {
            return [false, null];
        }

        try {
            $student = $this->academic->fetchStudent((string) $user->nim_nip);
        } catch (AcademicApiException) {
            // API failure/timeout: still submitted, flagged for manual verification (PRD 5.5, I-06).
            return [true, null];
        }

        if ($student instanceof AcademicStudent && ! $student->isActive()) {
            // Known non-active academic status: rejected automatically with reason (FR-A2, I-05, BR-11).
            return [false, 'Status akademik tidak aktif ('.$student->status.'). Surat aktif kuliah ditolak otomatis.'];
        }

        if ($student === null) {
            // Could not verify: manual verification rather than silent rejection.
            return [true, null];
        }

        return [false, null];
    }

    private function transition(
        User $actor,
        int $letterId,
        LetterStatus $target,
        string $action,
        string $title,
        ?string $reason = null,
        ?string $note = null,
    ): LetterRequest {
        return DB::transaction(function () use ($actor, $letterId, $target, $action, $title, $reason, $note): LetterRequest {
            $letter = LetterRequest::whereKey($letterId)->lockForUpdate()->firstOrFail();
            $old = $letter->status;

            $allowed = match ($target) {
                LetterStatus::Processing => $old === LetterStatus::Pending->value,
                LetterStatus::Approved => $old === LetterStatus::Processing->value,
                LetterStatus::Rejected => in_array($old, [LetterStatus::Pending->value, LetterStatus::Processing->value], true),
                default => false,
            };

            if (! $allowed) {
                throw new BookingNotAllowedException('Transisi status tidak diizinkan.');
            }

            $letter->status = $target->value;
            $letter->approved_by = $actor->id;
            $letter->processed_at = now();

            if ($target === LetterStatus::Rejected) {
                $letter->reject_reason = $reason;
            }

            $letter->save();

            $this->activityLogger->log($action, $letter, $old, $target->value, $actor);
            $this->notifyOwner($letter, $title, $reason ?? $note);

            return $letter->refresh();
        });
    }

    private function rejectWithin(User $actor, LetterRequest $letter, string $reason, string $action, string $title): LetterRequest
    {
        $old = $letter->status;
        $letter->status = LetterStatus::Rejected->value;
        $letter->approved_by = $actor->id;
        $letter->processed_at = now();
        $letter->reject_reason = $reason;
        $letter->save();

        $this->activityLogger->log($action, $letter, $old, LetterStatus::Rejected->value, $actor);
        $this->notifyOwner($letter, $title, $reason);

        return $letter->refresh();
    }

    private function notifyOwner(LetterRequest $letter, string $title, ?string $note): void
    {
        $owner = $letter->user;
        if ($owner === null) {
            return;
        }

        $this->notifications->notify(
            $owner,
            'letter',
            $title,
            ($letter->letterType?->name ?? 'Surat')
                .($letter->letter_number ? ' '.$letter->letter_number : '')
                .($note ? ': '.$note : '.'),
            'letter_requests',
            $letter->id,
        );
    }

    private function generateLetterNumber(LetterRequest $letter): string
    {
        $number = 'SK-'.str_pad((string) $letter->id, 4, '0', STR_PAD_LEFT);
        $suffix = 1;
        $candidate = $number;

        while (LetterRequest::where('letter_number', $candidate)->whereKeyNot($letter->id)->exists()) {
            $candidate = $number.'-'.$suffix++;
        }

        return $candidate;
    }
}
