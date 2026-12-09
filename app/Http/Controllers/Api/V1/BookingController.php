<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BookingNotAllowedException;
use App\Exceptions\MaxSessionsExceededException;
use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateBookingRequest;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $canSeeAll = $user->hasRole('facility_manager', 'admin');
        $perPage = min((int) $request->query('per_page', 20), 50);

        $query = Booking::with(['facility', 'session', 'user'])->latest();
        if (! $canSeeAll) {
            $query->where('user_id', $user->id);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return response()->json(['data' => $query->paginate($perPage)]);
    }

    public function show(Request $request, Booking $booking): JsonResponse
    {
        $this->authorize('view', $booking);

        return response()->json(['data' => $booking->load(['facility', 'session', 'user'])]);
    }

    public function store(CreateBookingRequest $request): JsonResponse
    {
        try {
            $booking = $this->bookings->create($request->user(), [
                'facility_id' => (int) $request->input('facility_id'),
                'session_id' => (int) $request->input('session_id'),
                'booking_date' => $request->input('booking_date'),
                'purpose' => $request->input('purpose'),
            ]);
        } catch (SlotUnavailableException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => ['session_id' => ['Slot tidak tersedia']]], 409);
        } catch (MaxSessionsExceededException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (BookingNotAllowedException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $booking, 'message' => 'Pemesanan dibuat'], 201);
    }

    public function cancel(Request $request, Booking $booking): JsonResponse
    {
        $this->authorize('cancel', $booking);

        $byManager = $booking->user_id !== $request->user()->id || $request->user()->hasRole('facility_manager', 'admin');
        $request->validate(['cancel_reason' => [$byManager ? 'required' : 'nullable', 'string', 'max:500']]);

        try {
            $booking = $this->bookings->cancel($request->user(), $booking, $request->input('cancel_reason'), $byManager);
        } catch (BookingNotAllowedException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $booking, 'message' => 'Pemesanan dibatalkan']);
    }

    public function approve(Request $request, Booking $booking): JsonResponse
    {
        $this->authorize('manage', $booking);
        try {
            $booking = $this->bookings->approve($request->user(), $booking);
        } catch (BookingNotAllowedException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $booking, 'message' => 'Pemesanan disetujui']);
    }

    public function reject(Request $request, Booking $booking): JsonResponse
    {
        $this->authorize('manage', $booking);
        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        try {
            $booking = $this->bookings->reject($request->user(), $booking, $request->input('reason'));
        } catch (BookingNotAllowedException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $booking, 'message' => 'Pemesanan ditolak']);
    }
}
