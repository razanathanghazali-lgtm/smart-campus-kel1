<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintStatus;
use App\Http\Requests\CreateComplaintRequest;
use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Models\Facility;
use App\Services\ComplaintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComplaintController extends Controller
{
    public function __construct(private readonly ComplaintService $complaints) {}

    /** /pengaduan. */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $canManage = $user->hasRole('facility_manager', 'admin');

        $query = Complaint::with(['facility', 'user'])->latest();
        if (! $canManage) {
            $query->where('user_id', $user->id);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return view('complaints.index', [
            'complaints' => $query->paginate(20)->withQueryString(),
            'facilities' => Facility::where('is_active', true)->orderBy('name')->get(),
            'canManage' => $canManage,
            'status' => $request->query('status'),
        ]);
    }

    /** FR-C1. */
    public function store(CreateComplaintRequest $request): RedirectResponse
    {
        $photoPath = null;

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            // NFR-3: random name, outside public, not executable.
            $name = Str::uuid()->toString().'.'.strtolower($file->getClientOriginalExtension() === 'png' ? 'png' : 'jpg');
            $photoPath = $file->storeAs('complaints', $name, 'local');
        }

        $this->complaints->report($request->user(), [
            'facility_id' => (int) $request->input('facility_id'),
            'category' => $request->input('category'),
            'description' => $request->input('description'),
            'photo_path' => $photoPath,
        ]);

        return redirect()->route('pengaduan.index')->with('success', 'Laporan kerusakan dikirim.');
    }

    /** /pengaduan/{id}. */
    public function show(Complaint $complaint): View
    {
        $this->authorize('view', $complaint);
        $complaint->load(['facility', 'user', 'handledBy']);
        $history = ActivityLog::where('reference_table', 'complaints')->where('reference_id', $complaint->id)->orderBy('id')->get();

        return view('complaints.show', ['complaint' => $complaint, 'history' => $history]);
    }

    /** FR-C2. */
    public function updateStatus(Request $request, Complaint $complaint): RedirectResponse
    {
        $this->authorize('updateStatus', $complaint);

        $request->validate([
            'status' => ['required', 'in:in_progress,resolved,rejected'],
            'resolution_note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->complaints->updateStatus(
            $request->user(),
            $complaint,
            ComplaintStatus::from($request->input('status')),
            $request->input('resolution_note'),
        );

        return back()->with('success', 'Status pengaduan diperbarui.');
    }

    /** Controlled photo serving (NFR-3): auth + ownership/manager. */
    public function photo(Request $request, Complaint $complaint): StreamedResponse
    {
        $this->authorize('view', $complaint);

        abort_unless($complaint->photo_path, 404);
        abort_unless(Storage::disk('local')->exists($complaint->photo_path), 404);

        return Storage::disk('local')->response($complaint->photo_path);
    }
}
