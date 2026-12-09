<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ComplaintStatus;
use App\Exceptions\BookingNotAllowedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateComplaintRequest;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ComplaintController extends Controller
{
    public function __construct(private readonly ComplaintService $complaints) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $canSeeAll = $user->hasRole('facility_manager', 'admin');
        $perPage = min((int) $request->query('per_page', 20), 50);

        $query = Complaint::with(['facility', 'user'])->latest();
        if (! $canSeeAll) {
            $query->where('user_id', $user->id);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return response()->json(['data' => $query->paginate($perPage)]);
    }

    public function store(CreateComplaintRequest $request): JsonResponse
    {
        $photoPath = null;
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $name = Str::uuid()->toString().'.'.(strtolower($file->getClientOriginalExtension()) === 'png' ? 'png' : 'jpg');
            $photoPath = $file->storeAs('complaints', $name, 'local');
        }

        $complaint = $this->complaints->report($request->user(), [
            'facility_id' => (int) $request->input('facility_id'),
            'category' => $request->input('category'),
            'description' => $request->input('description'),
            'photo_path' => $photoPath,
        ]);

        return response()->json(['data' => $complaint, 'message' => 'Laporan kerusakan dikirim'], 201);
    }

    public function updateStatus(Request $request, Complaint $complaint): JsonResponse
    {
        $this->authorize('updateStatus', $complaint);
        $request->validate([
            'status' => ['required', 'in:in_progress,resolved,rejected'],
            'resolution_note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $complaint = $this->complaints->updateStatus(
                $request->user(),
                $complaint,
                ComplaintStatus::from($request->input('status')),
                $request->input('resolution_note'),
            );
        } catch (BookingNotAllowedException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $complaint, 'message' => 'Status pengaduan diperbarui']);
    }
}
