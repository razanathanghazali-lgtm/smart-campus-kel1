<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\AnnouncementService;
use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboard,
        private readonly AnnouncementService $announcements,
    ) {}

    public function index(): View
    {
        $user = auth()->user();

        $summary = $this->dashboard->summaryFor($user);

        // Recent activity across modules (own + relevant), newest first.
        $recent = ActivityLog::with('user')->latest('id')->limit(8)->get();

        $announcements = $this->announcements->visibleFor($user, 5);

        return view('dashboard', [
            'summary' => $summary,
            'recent' => $recent,
            'announcements' => $announcements,
        ]);
    }
}
