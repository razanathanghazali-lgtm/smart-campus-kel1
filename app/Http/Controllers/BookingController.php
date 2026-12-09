<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Exceptions\BookingNotAllowedException;
use App\Exceptions\MaxSessionsExceededException;
use App\Exceptions\SlotUnavailableException;
use App\Http\Requests\CreateBookingRequest;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\TimeSession;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    /** /pemesanan : search + availability + booking form. */
    public function index(Request $request): View
    {
        $data = $this->searchData($request);

        return view('bookings.index', $data + ['sessions' => TimeSession::where('is_active', true)->orderBy('start_time')->get()]);
    }

    /** Fetch endpoint for asynchronous availability (12.8). */
    public function availability(Request $request): JsonResponse
    {
        $facilityId = (int) $request->query('facility_id', 0);
        $date = $this->safeDate($request->query('date'));

        $facility = Facility::with('category')->find($facilityId);
        if ($facility === null) {
            return response()->json(['message' => 'Ruang tidak ditemukan.'], 404);
        }

        return response()->json([
            'facility' => ['id' => $facility->id, 'name' => $facility->name, 'capacity' => $facility->capacity],
            'category' => $facility->category,
            'date' => $date->toDateString(),
            'sessions' => $this->availabilityFor($facility, $date),
        ]);
    }

    /** Simpler per-facility availability used by UI/API. */
    public function facilityAvailability(Facility $facility, Request $request): JsonResponse
    {
        $date = $this->safeDate($request->query('date'));

        return response()->json([
            'facility' => ['id' => $facility->id, 'name' => $facility->name, 'capacity' => $facility->capacity],
            'category' => $facility->category,
            'date' => $date->toDateString(),
            'sessions' => $this->availabilityFor($facility, $date),
        ]);
    }

    /** FR-F2. */
    public function store(CreateBookingRequest $request): RedirectResponse|JsonResponse
    {
        try {
            $booking = $this->bookings->create($request->user(), [
                'facility_id' => (int) $request->input('facility_id'),
                'session_id' => (int) $request->input('session_id'),
                'booking_date' => $request->input('booking_date'),
                'purpose' => $request->input('purpose'),
            ]);
        } catch (SlotUnavailableException $e) {
            return $this->conflict($request, $e->getMessage());
        } catch (MaxSessionsExceededException $e) {
            return $this->unprocessable($request, $e->getMessage(), 422);
        } catch (BookingNotAllowedException $e) {
            return $this->unprocessable($request, $e->getMessage(), 422);
        }

        if ($request->wantsJson()) {
            return response()->json(['data' => $booking, 'message' => 'Pemesanan dibuat'], 201);
        }

        return redirect()->route('pemesanan.riwayat')
            ->with('success', 'Pemesanan dibuat.'.($booking->status === BookingStatus::Pending->value ? ' Menunggu persetujuan pengelola.' : ''));
    }

    /** FR-F5. */
    public function cancel(Request $request, Booking $booking): RedirectResponse|JsonResponse
    {
        $this->authorize('cancel', $booking);

        $byManager = $booking->user_id !== $request->user()->id || $request->user()->hasRole('facility_manager', 'admin');

        $request->validate(['cancel_reason' => [$byManager ? 'required' : 'nullable', 'string', 'max:500']]);

        try {
            $booking = $this->bookings->cancel($request->user(), $booking, $request->input('cancel_reason'), $byManager);
        } catch (BookingNotAllowedException $e) {
            return $this->unprocessable($request, $e->getMessage(), 422);
        }

        if ($request->wantsJson()) {
            return response()->json(['data' => $booking, 'message' => 'Pemesanan dibatalkan']);
        }

        return back()->with('success', 'Pemesanan dibatalkan.');
    }

    /** /pemesanan/riwayat. */
    public function history(Request $request): View
    {
        $filter = $request->query('filter', 'semua');
        $user = auth()->user();

        $query = Booking::with(['facility', 'session'])->where('user_id', $user->id)->latest('booking_date')->latest('id');

        if ($filter === 'mendatang') {
            $query->whereDate('booking_date', '>=', Carbon::today())->whereIn('status', ['pending', 'approved']);
        } elseif ($filter === 'dibatalkan') {
            $query->where('status', 'cancelled');
        }

        return view('bookings.history', ['bookings' => $query->paginate(20)->withQueryString(), 'filter' => $filter]);
    }

    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);
        $history = ActivityLog::where('reference_table', 'bookings')->where('reference_id', $booking->id)->orderBy('id')->get();

        return view('bookings.show', ['booking' => $booking->load(['facility', 'session', 'user']), 'history' => $history]);
    }

    // ---- Facility manager approval queue (/antrean/pemesanan) ----

    public function approvalQueue(Request $request): View
    {
        $bookings = Booking::with(['user', 'facility', 'session'])
            ->where('status', 'pending')->orderBy('created_at')->paginate(20);

        return view('bookings.approval-queue', ['bookings' => $bookings]);
    }

    public function approve(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('manage', $booking);
        try {
            $this->bookings->approve($request->user(), $booking);
        } catch (BookingNotAllowedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pemesanan disetujui.');
    }

    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('manage', $booking);
        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        try {
            $this->bookings->reject($request->user(), $booking, $request->input('reason'));
        } catch (BookingNotAllowedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pemesanan ditolak.');
    }

    public function complete(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('manage', $booking);
        try {
            $this->bookings->complete($request->user(), $booking);
        } catch (BookingNotAllowedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pemesanan ditandai selesai.');
    }

    // ---- internals ----

    /** @return array<string, mixed> */
    private function searchData(Request $request): array
    {
        $categoryId = $request->query('category');
        $capacity = $request->query('capacity');
        $date = $this->safeDate($request->query('date'));

        $facilities = Facility::with('category')->where('is_active', true)
            ->when($categoryId, fn ($q) => $q->where('facility_category_id', (int) $categoryId))
            ->when($capacity, fn ($q) => $q->where('capacity', '>=', (int) $capacity))
            ->orderBy('name')->get();

        // Build availability per facility for the chosen date.
        $facilities->each(function (Facility $f) use ($date) {
            $f->availability = $this->availabilityFor($f, $date);
        });

        return [
            'categories' => FacilityCategory::where('is_active', true)->orderBy('name')->get(),
            'facilities' => $facilities,
            'category' => $categoryId,
            'capacity' => $capacity,
            'date' => $date->toDateString(),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function availabilityFor(Facility $facility, Carbon $date): array
    {
        $sessions = TimeSession::where('is_active', true)->orderBy('start_time')->get();
        $booked = Booking::where('facility_id', $facility->id)
            ->whereDate('booking_date', $date->toDateString())
            ->whereIn('status', ['pending', 'approved'])
            ->pluck('session_id')->map(fn ($v) => (int) $v)->all();

        $category = $facility->category;
        $maxPerDay = $category ? (int) $category->max_sessions_per_day : 1;
        $activeCount = count($booked);

        return $sessions->map(function (TimeSession $s) use ($booked, $maxPerDay, $activeCount, $facility, $date) {
            $taken = in_array((int) $s->id, $booked, true);
            $started = $date->copy()->setTimeFromTimeString(substr($s->start_time, 0, 5))->lte(now());

            return [
                'session_id' => $s->id,
                'name' => $s->name,
                'time' => $s->timeRange(),
                'taken' => $taken,
                'started' => $started,
                'max_reached' => $activeCount >= $maxPerDay,
                'available' => ! $taken && ! $started && $activeCount < $maxPerDay && $facility->is_active,
            ];
        })->all();
    }

    private function safeDate(?string $value): Carbon
    {
        try {
            return $value ? Carbon::parse($value)->startOfDay() : Carbon::today();
        } catch (\Throwable) {
            return Carbon::today();
        }
    }

    private function conflict(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $message, 'errors' => ['session_id' => ['Slot tidak tersedia']]], 409);
        }

        return back()->withInput()->with('error', $message);
    }

    private function unprocessable(Request $request, string $message, int $status): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return back()->withInput()->with('error', $message);
    }
}
