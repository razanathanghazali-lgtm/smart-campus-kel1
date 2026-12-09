<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\LetterStatus;
use App\Exceptions\BookingNotAllowedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitLetterRequest;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Services\LetterService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LetterController extends Controller
{
    public function __construct(private readonly LetterService $letters) {}

    public function types(): JsonResponse
    {
        return response()->json(['data' => LetterType::where('is_active', true)->orderBy('name')->get()]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $canSeeAll = $user->hasRole('admin_office', 'admin');
        $perPage = min((int) $request->query('per_page', 20), 50);

        $query = LetterRequest::with(['letterType', 'user'])->latest();
        if (! $canSeeAll) {
            $query->where('user_id', $user->id);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return response()->json(['data' => $query->paginate($perPage)]);
    }

    public function store(SubmitLetterRequest $request): JsonResponse
    {
        $type = LetterType::findOrFail($request->input('letter_type_id'));
        $letter = $this->letters->submit($request->user(), $type, $request->input('purpose'));

        return response()->json(['data' => $letter, 'message' => 'Permohonan surat diajukan'], 201);
    }

    public function process(Request $request, LetterRequest $letter): JsonResponse
    {
        $this->authorize('process', $letter);
        try {
            $letter = $this->letters->process($request->user(), $letter, $request->input('note'));
        } catch (BookingNotAllowedException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $letter, 'message' => 'Permohonan diproses']);
    }

    public function approve(Request $request, LetterRequest $letter): JsonResponse
    {
        $this->authorize('process', $letter);
        try {
            $letter = $this->letters->approve($request->user(), $letter, $request->input('note'));
        } catch (BookingNotAllowedException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $letter, 'message' => 'Surat disetujui']);
    }

    public function reject(Request $request, LetterRequest $letter): JsonResponse
    {
        $this->authorize('process', $letter);
        $request->validate(['reject_reason' => ['required', 'string', 'max:500']]);
        try {
            $letter = $this->letters->reject($request->user(), $letter, $request->input('reject_reason'));
        } catch (BookingNotAllowedException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $letter, 'message' => 'Permohonan ditolak']);
    }

    public function download(Request $request, LetterRequest $letter)
    {
        $this->authorize('download', $letter);
        abort_unless($letter->status === LetterStatus::Approved->value, 403);

        $letter->load(['letterType', 'user.faculty', 'user.studyProgram', 'approvedBy']);
        $pdf = Pdf::loadView('pdf.letter', ['letter' => $letter]);

        return $pdf->download(($letter->letter_number ?? 'surat').'.pdf');
    }
}
