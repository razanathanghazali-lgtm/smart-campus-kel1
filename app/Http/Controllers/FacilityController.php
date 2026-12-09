<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\TimeSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FacilityController extends Controller
{
    /** /admin/ruang. */
    public function index(): View
    {
        return view('admin.facilities.index', [
            'facilities' => Facility::with('category')->orderBy('name')->paginate(20),
            'categories' => FacilityCategory::orderBy('name')->get(),
            'sessions' => TimeSession::orderBy('start_time')->get(),
        ]);
    }

    /** FR-F6. */
    public function storeFacility(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'facility_category_id' => ['required', 'integer', 'exists:facility_categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:160'],
            'capacity' => ['required', 'integer', 'min:0'],
        ]);

        Facility::create($data + ['is_active' => true]);

        return back()->with('success', 'Ruang ditambahkan.');
    }

    public function updateFacility(Request $request, Facility $facility): RedirectResponse
    {
        $data = $request->validate([
            'facility_category_id' => ['required', 'integer', 'exists:facility_categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:160'],
            'capacity' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $wantsActive = $request->boolean('is_active', $facility->is_active);

        // FR-F6: cannot disable a facility that still has active bookings.
        if (! $wantsActive && $facility->is_active) {
            $activeBookings = $facility->bookings()
                ->whereIn('status', ['pending', 'approved'])->count();

            if ($activeBookings > 0) {
                throw ValidationException::withMessages([
                    'is_active' => 'Ruang masih punya pemesanan aktif; selesaikan atau batalkan pemesanan terlebih dahulu.',
                ]);
            }
        }

        unset($data['is_active']);
        $facility->update($data + ['is_active' => $wantsActive]);

        return back()->with('success', 'Ruang diperbarui.');
    }

    /** Category management; max_sessions_per_day editable without code change (BR-02). */
    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'max_sessions_per_day' => ['required', 'integer', 'min:1'],
            'requires_approval' => ['nullable', 'boolean'],
        ]);

        unset($data['requires_approval']);
        FacilityCategory::create($data + ['requires_approval' => $request->boolean('requires_approval'), 'is_active' => true]);

        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function updateCategory(Request $request, FacilityCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'max_sessions_per_day' => ['required', 'integer', 'min:1'],
            'requires_approval' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        unset($data['requires_approval'], $data['is_active']);
        $category->update($data + [
            'requires_approval' => $request->boolean('requires_approval'),
            'is_active' => $request->boolean('is_active', $category->is_active),
        ]);

        return back()->with('success', 'Kategori diperbarui.');
    }

    /** Time session management. */
    public function storeSession(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        TimeSession::create($data + ['is_active' => true]);

        return back()->with('success', 'Sesi ditambahkan.');
    }

    public function updateSession(Request $request, TimeSession $session): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        unset($data['is_active']);
        $session->update($data + ['is_active' => $request->boolean('is_active', $session->is_active)]);

        return back()->with('success', 'Sesi diperbarui.');
    }
}
