<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class AnnouncementService
{
    /**
     * Announcements visible to a user (FR-N1): currently published, not expired,
     * scope matching campus-wide / their faculty / their program.
     */
    public function visibleFor(User $user, int $perPage = 20): LengthAwarePaginator
    {
        $query = Announcement::query()
            ->whereNull('deleted_at')
            ->where(function ($q) {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->where(function ($q) use ($user) {
                $q->where('scope', 'all')
                    ->orWhere(function ($q) use ($user) {
                        $q->where('scope', 'faculty')->where('faculty_id', $user->faculty_id);
                    })
                    ->orWhere(function ($q) use ($user) {
                        $q->where('scope', 'program')->where('study_program_id', $user->study_program_id);
                    });
            })
            ->latest('published_at')
            ->latest('id');

        return $query->paginate($perPage);
    }

    /** @param array<string, mixed> $data */
    public function create(User $actor, array $data): Announcement
    {
        return Announcement::create($this->normalize($data) + ['created_by' => $actor->id]);
    }

    /** @param array<string, mixed> $data */
    public function update(Announcement $announcement, array $data): Announcement
    {
        $announcement->update($this->normalize($data));

        return $announcement->refresh();
    }

    public function delete(Announcement $announcement): void
    {
        $announcement->delete(); // soft delete (FR-N2, BR-05-style)
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function normalize(array $data): array
    {
        $scope = $data['scope'] ?? 'all';

        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'scope' => $scope,
            'faculty_id' => $scope === 'faculty' ? ($data['faculty_id'] ?? null) : null,
            'study_program_id' => $scope === 'program' ? ($data['study_program_id'] ?? null) : null,
            'published_at' => isset($data['published_at']) && $data['published_at']
                ? Carbon::parse($data['published_at']) : null,
            'expires_at' => isset($data['expires_at']) && $data['expires_at']
                ? Carbon::parse($data['expires_at']) : null,
        ];
    }
}
