<?php

namespace App\Http\Controllers;

use App\Enums\LetterStatus;
use App\Http\Requests\SubmitLetterRequest;
use App\Models\ActivityLog;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Services\Academic\AcademicApiClient;
use App\Services\LetterService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LetterController extends Controller
{
    public function __construct(
        private readonly LetterService $letters,
        private readonly AcademicApiClient $academic,
    ) {}

    /** /surat : own requests + history with status filter + letter types + academic status. */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $status = $request->query('status');

        $query = LetterRequest::with('letterType')->where('user_id', $user->id)->latest();

        if ($status && in_array($status, ['pending', 'processing', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        }

        // Academic status read via adapter; failure shown as "Verifikasi manual", not error (12.8).
        $academic = null;
        $academicError = false;
        try {
            $academic = $user->nim_nip ? $this->academic->fetchStudent($user->nim_nip) : null;
        } catch (\Throwable) {
            $academicError = true;
        }

        return view('letters.index', [
            'letters' => $query->paginate(20)->withQueryString(),
            'letterTypes' => LetterType::where('is_active', true)->orderBy('name')->get(),
            'status' => $status,
            'academic' => $academic,
            'academicError' => $academicError,
        ]);
    }

    /** FR-A1. */
    public function store(SubmitLetterRequest $request): RedirectResponse
    {
        $type = LetterType::findOrFail($request->input('letter_type_id'));

        $letter = $this->letters->submit($request->user(), $type, $request->input('purpose'));

        $message = $letter->status === LetterStatus::Rejected->value
            ? 'Permohonan ditolak: '.$letter->reject_reason
            : 'Permohonan surat diajukan.';

        return redirect()->route('surat.index')->with($letter->status === LetterStatus::Rejected->value ? 'error' : 'success', $message);
    }

    /** /surat/{id}. */
    public function show(LetterRequest $letter): View
    {
        $this->authorize('view', $letter);

        $letter->load(['letterType', 'user', 'approvedBy']);
        $history = ActivityLog::where('reference_table', 'letter_requests')->where('reference_id', $letter->id)->orderBy('id')->get();

        return view('letters.show', ['letter' => $letter, 'history' => $history]);
    }

    /** FR-A4: download approved letter as PDF. */
    public function download(LetterRequest $letter)
    {
        $this->authorize('download', $letter);

        if ($letter->status !== LetterStatus::Approved->value) {
            abort(403, 'Surat belum disetujui.');
        }

        $letter->load(['letterType', 'user.faculty', 'user.studyProgram', 'approvedBy']);

        $pdf = Pdf::loadView('pdf.letter', ['letter' => $letter]);

        return $pdf->download(($letter->letter_number ?? 'surat').'.pdf');
    }

    // ---- Admin office queue (/antrean/surat) ----

    public function queue(Request $request): View
    {
        $status = $request->query('status', 'pending');

        $query = LetterRequest::with(['user', 'letterType'])->orderBy('created_at'); // oldest first (FR-D1)
        if ($status !== 'all' && in_array($status, ['pending', 'processing', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        }

        $counts = LetterRequest::select('status', DB::raw('COUNT(*) as t'))
            ->groupBy('status')->pluck('t', 'status');

        return view('letters.queue', [
            'letters' => $query->paginate(20)->withQueryString(),
            'status' => $status,
            'counts' => $counts,
            'done_this_week' => LetterRequest::whereIn('status', ['approved', 'rejected'])
                ->where('processed_at', '>=', now()->startOfWeek())->count(),
            'older_than_3_days' => LetterRequest::whereIn('status', ['pending', 'processing'])
                ->where('created_at', '<', now()->subDays(3))->count(),
        ]);
    }

    public function process(Request $request, LetterRequest $letter): RedirectResponse
    {
        $this->authorize('process', $letter);
        $this->letters->process($request->user(), $letter, $request->input('note'));

        return back()->with('success', 'Permohonan diproses.');
    }

    public function approve(Request $request, LetterRequest $letter): RedirectResponse
    {
        $this->authorize('process', $letter);
        $this->letters->approve($request->user(), $letter, $request->input('note'));

        return back()->with('success', 'Surat disetujui.');
    }

    public function reject(Request $request, LetterRequest $letter): RedirectResponse
    {
        $this->authorize('process', $letter);
        $request->validate(['reject_reason' => ['required', 'string', 'max:500']]);

        $this->letters->reject($request->user(), $letter, $request->input('reject_reason'));

        return back()->with('success', 'Permohonan ditolak.');
    }
}
