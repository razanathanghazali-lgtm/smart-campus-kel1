<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /** /notifikasi. */
    public function index(Request $request): View
    {
        $filter = $request->query('filter', 'semua');
        $query = Notification::where('user_id', auth()->id())->latest();

        if ($filter === 'belum-dibaca') {
            $query->where('is_read', false);
        }

        return view('notifications.index', [
            'notifications' => $query->paginate(20)->withQueryString(),
            'filter' => $filter,
            'unreadCount' => Notification::where('user_id', auth()->id())->where('is_read', false)->count(),
        ]);
    }

    /** FR-T2 list + unread count; meta.unread_count for polling (12.8). */
    public function list(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 20), 50);
        $notifications = Notification::where('user_id', auth()->id())->latest()->paginate($perPage);

        return response()->json([
            'data' => $notifications->items(),
            'meta' => [
                'unread_count' => Notification::where('user_id', auth()->id())->where('is_read', false)->count(),
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }

    public function read(Notification $notification): JsonResponse|RedirectResponse
    {
        abort_unless($notification->user_id === auth()->id(), 403);

        $notification->forceFill(['is_read' => true])->save();

        if (request()->wantsJson()) {
            return response()->json(['message' => 'Ditandai sudah dibaca', 'meta' => ['unread_count' => $this->unread()]]);
        }

        return back();
    }

    public function readAll(): JsonResponse|RedirectResponse
    {
        Notification::where('user_id', auth()->id())->where('is_read', false)->update(['is_read' => true]);

        if (request()->wantsJson()) {
            return response()->json(['message' => 'Semua ditandai dibaca', 'meta' => ['unread_count' => 0]]);
        }

        return back()->with('success', 'Semua notifikasi ditandai dibaca.');
    }

    public function unreadCount(): JsonResponse
    {
        return response()->json(['meta' => ['unread_count' => $this->unread()]]);
    }

    private function unread(): int
    {
        return Notification::where('user_id', auth()->id())->where('is_read', false)->count();
    }
}
