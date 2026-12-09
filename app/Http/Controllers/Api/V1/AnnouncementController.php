<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AnnouncementRequest;
use App\Models\Announcement;
use App\Services\AnnouncementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function __construct(private readonly AnnouncementService $announcements) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 20), 50);

        return response()->json(['data' => $this->announcements->visibleFor($request->user(), $perPage)]);
    }

    public function store(AnnouncementRequest $request): JsonResponse
    {
        $a = $this->announcements->create($request->user(), $request->validated());

        return response()->json(['data' => $a, 'message' => 'Pengumuman dibuat'], 201);
    }

    public function update(AnnouncementRequest $request, Announcement $announcement): JsonResponse
    {
        $a = $this->announcements->update($announcement, $request->validated());

        return response()->json(['data' => $a, 'message' => 'Pengumuman diperbarui']);
    }

    public function destroy(Announcement $announcement): JsonResponse
    {
        $this->announcements->delete($announcement);

        return response()->json(['message' => 'Pengumuman dihapus']);
    }
}
