<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Facility;
use App\Models\LetterRequest;
use App\Models\Notification;
use App\Models\TimeSession;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Per-role summary (FR-D1..D4).
     *
     * @return array<string, mixed>
     */
    public function summaryFor(User $user): array
    {
        $role = $user->roleCode();

        $base = [
            'role' => $role,
            'unread_notifications' => Notification::where('user_id', $user->id)->where('is_read', false)->count(),
        ];

        if (in_array($role, Roles::letterProcessors(), true)) {
            $base['letters'] = $this->letterQueueStats();
        }

        if (in_array($role, Roles::facilityManagers(), true)) {
            $base['facility'] = $this->facilityStats();
        }

        if ($user->isAdmin()) {
            $base['admin'] = $this->adminStats();
        }

        if ($user->isServiceUser()) {
            $base['mine'] = $this->personalStats($user);
        }

        return $base;
    }

    /** FR-D1: counts per status + queue oldest-first. @return array<string, mixed> */
    public function letterQueueStats(): array
    {
        $counts = LetterRequest::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')->pluck('total', 'status')->toArray();

        $today = Carbon::now()->startOfDay();

        return [
            'per_status' => [
                'pending' => $counts['pending'] ?? 0,
                'processing' => $counts['processing'] ?? 0,
                'approved' => $counts['approved'] ?? 0,
                'rejected' => $counts['rejected'] ?? 0,
            ],
            'done_this_week' => LetterRequest::whereIn('status', ['approved', 'rejected'])
                ->where('processed_at', '>=', Carbon::now()->startOfWeek())->count(),
            'older_than_3_days' => LetterRequest::whereIn('status', ['pending', 'processing'])
                ->where('created_at', '<', Carbon::now()->subDays(3))->count(),
            'queue' => LetterRequest::with(['user', 'letterType'])
                ->whereIn('status', ['pending', 'processing'])
                ->orderBy('created_at')->limit(20)->get(),
            'today' => $today->toDateString(),
        ];
    }

    /** FR-D2: bookings today, usage rate, active complaints. @return array<string, mixed> */
    public function facilityStats(): array
    {
        $today = Carbon::today();
        $activeFacilities = Facility::where('is_active', true)->count();
        $activeSessions = TimeSession::where('is_active', true)->count();

        $bookingsToday = Booking::whereDate('booking_date', $today)
            ->whereIn('status', ['pending', 'approved', 'completed'])->count();

        $usedToday = Booking::whereDate('booking_date', $today)
            ->whereIn('status', ['approved', 'completed'])->count(); // FR-D2 counts approved+completed

        $capacitySlots = max(1, $activeFacilities * $activeSessions);
        $usageRate = round($usedToday / $capacitySlots * 100, 1);

        $activeComplaints = Complaint::whereIn('status', ['reported', 'in_progress'])->count();

        return [
            'bookings_today' => $bookingsToday,
            'usage_rate' => $usageRate,
            'active_complaints' => $activeComplaints,
            'pending_bookings' => Booking::where('status', 'pending')->count(),
        ];
    }

    /** FR-D3: summary across modules + users per role. @return array<string, mixed> */
    public function adminStats(): array
    {
        return [
            'users_per_role' => User::select('role_id', DB::raw('COUNT(*) as total'))
                ->groupBy('role_id')->with('role')->get()
                ->map(fn ($u) => ['role' => $u->role?->code, 'total' => $u->total])->toArray(),
            'total_users' => User::count(),
            'total_letters' => LetterRequest::count(),
            'total_bookings' => Booking::count(),
            'total_complaints' => Complaint::count(),
            'total_announcements' => Announcement::count(),
        ];
    }

    /** FR-D4: own active letters + upcoming bookings. @return array<string, mixed> */
    public function personalStats(User $user): array
    {
        return [
            'active_letters' => LetterRequest::where('user_id', $user->id)
                ->whereIn('status', ['pending', 'processing'])->count(),
            'upcoming_bookings' => Booking::where('user_id', $user->id)
                ->whereIn('status', ['pending', 'approved'])
                ->whereDate('booking_date', '>=', Carbon::today())->count(),
            'active_reports' => Complaint::where('user_id', $user->id)
                ->whereIn('status', ['reported', 'in_progress'])->count(),
        ];
    }

    /**
     * FR-D5: facility usage report rows (approved+completed counts + cancellations per facility).
     *
     * @return list<array<string, mixed>>
     */
    public function facilityUsageReport(?Carbon $from = null, ?Carbon $to = null): array
    {
        $from = $from ?? Carbon::today()->subDays(30);
        $to = $to ?? Carbon::today();

        return Facility::with('category')->where('is_active', true)->get()->map(function (Facility $f) use ($from, $to) {
            $scope = Booking::where('facility_id', $f->id)
                ->whereDate('booking_date', '>=', $from->toDateString())
                ->whereDate('booking_date', '<=', $to->toDateString());

            $used = (clone $scope)->whereIn('status', ['approved', 'completed'])->count();
            $cancelled = (clone $scope)->where('status', 'cancelled')->count();
            $pending = (clone $scope)->where('status', 'pending')->count();

            return [
                'facility_id' => $f->id,
                'facility' => $f->name,
                'category' => $f->category?->name,
                'used' => $used,
                'pending' => $pending,
                'cancelled' => $cancelled,
                'total' => $used + $cancelled + $pending,
            ];
        })->toArray();
    }
}
