<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\TimeSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class FacilityController extends Controller
{
    /** GET /facilities?category=&capacity=. */
    public function index(Request $request): JsonResponse
    {
        $categoryId = $request->query('category');
        $categoryCode = $request->query('category_id');
        $capacity = $request->query('capacity');

        $perPage = min((int) $request->query('per_page', 20), 50);

        $query = Facility::with('category')->where('is_active', true)
            ->when($categoryId, fn ($q) => $q->where('facility_category_id', (int) $categoryId))
            ->when($categoryCode, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('id', (int) $categoryCode)->orWhere('name', $categoryCode)))
            ->when($capacity, fn ($q) => $q->where('capacity', '>=', (int) $capacity))
            ->orderBy('name');

        return response()->json(['data' => $query->paginate($perPage)]);
    }

    /** GET /facilities/{id}/availability?date=. */
    public function availability(Facility $facility, Request $request): JsonResponse
    {
        $dateStr = $request->query('date');
        try {
            $date = $dateStr ? Carbon::parse($dateStr)->startOfDay() : Carbon::today();
        } catch (\Throwable) {
            $date = Carbon::today();
        }

        $sessions = TimeSession::where('is_active', true)->orderBy('start_time')->get();
        $booked = $facility->bookings()->whereDate('booking_date', $date->toDateString())
            ->whereIn('status', ['pending', 'approved'])->pluck('session_id')->map(fn ($v) => (int) $v)->all();
        $maxPerDay = $facility->category ? (int) $facility->category->max_sessions_per_day : 1;
        $activeCount = count($booked);

        $data = $sessions->map(fn (TimeSession $s) => [
            'session_id' => $s->id,
            'name' => $s->name,
            'start_time' => $s->start_time,
            'end_time' => $s->end_time,
            'taken' => in_array((int) $s->id, $booked, true),
            'available' => ! in_array((int) $s->id, $booked, true)
                && ! $date->copy()->setTimeFromTimeString(substr($s->start_time, 0, 5))->lte(now())
                && $activeCount < $maxPerDay,
        ]);

        return response()->json([
            'data' => [
                'facility' => ['id' => $facility->id, 'name' => $facility->name, 'capacity' => $facility->capacity],
                'category' => $facility->category,
                'date' => $date->toDateString(),
                'sessions' => $data,
            ],
        ]);
    }

    /** Categories list. */
    public function categories(): JsonResponse
    {
        return response()->json(['data' => FacilityCategory::where('is_active', true)->orderBy('name')->get()]);
    }
}
