<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 20), 50);
        $notifications = Notification::where('user_id', $request->user()->id)->latest()->paginate($perPage);

        return response()->json([
            'data' => $notifications->items(),
            'meta' => [
                'unread_count' => Notification::where('user_id', $request->user()->id)->where('is_read', false)->count(),
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }

    public function read(Request $request, Notification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);
        $notification->forceFill(['is_read' => true])->save();

        return response()->json(['message' => 'Ditandai sudah dibaca', 'meta' => ['unread_count' => $this->unread($request)]]);
    }

    public function readAll(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)->where('is_read', false)->update(['is_read' => true]);

        return response()->json(['message' => 'Semua ditandai dibaca', 'meta' => ['unread_count' => 0]]);
    }

    private function unread(Request $request): int
    {
        return Notification::where('user_id', $request->user()->id)->where('is_read', false)->count();
    }
}
