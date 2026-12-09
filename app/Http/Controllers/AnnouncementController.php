<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnnouncementRequest;
use App\Models\Announcement;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Services\AnnouncementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function __construct(private readonly AnnouncementService $announcements) {}

    /** /pengumuman. */
    public function index(): View
    {
        return view('announcements.index', [
            'announcements' => $this->announcements->visibleFor(auth()->user(), 20),
        ]);
    }

    /** /pengumuman/kelola. */
    public function manage(): View
    {
        return view('announcements.manage', [
            'announcements' => Announcement::with(['faculty', 'studyProgram'])->latest()->paginate(20),
            'faculties' => Faculty::where('is_active', true)->orderBy('name')->get(),
            'studyPrograms' => StudyProgram::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(AnnouncementRequest $request): RedirectResponse
    {
        $this->announcements->create($request->user(), $request->validated());

        return back()->with('success', 'Pengumuman dibuat.');
    }

    public function edit(Announcement $announcement): View
    {
        return view('announcements.edit', [
            'announcement' => $announcement,
            'faculties' => Faculty::where('is_active', true)->orderBy('name')->get(),
            'studyPrograms' => StudyProgram::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(AnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $this->announcements->update($announcement, $request->validated());

        return back()->with('success', 'Pengumuman diperbarui.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $this->announcements->delete($announcement);

        return back()->with('success', 'Pengumuman dihapus.');
    }
}
