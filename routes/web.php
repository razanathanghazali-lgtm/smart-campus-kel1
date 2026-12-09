<?php

use App\Http\Controllers\AcademicSyncController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\MockAkademikController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Support\Roles;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ---------- Public ----------
Route::get('/', fn () => redirect()->route(Auth::check() ? 'dashboard' : 'login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

// ---------- Mock academic API (PRD 11.4) ----------
Route::get('/mock/akademik/students', [MockAkademikController::class, 'search'])->name('mock.akademik.search');
Route::get('/mock/akademik/students/{nim}', [MockAkademikController::class, 'show'])->name('mock.akademik.show');

// ---------- Authenticated ----------
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile
    Route::get('/profil', [ProfileController::class, 'show'])->name('profil');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profil.password');

    // Notifications
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi');
    Route::post('/notifikasi/{notification}/read', [NotificationController::class, 'read'])->name('notifikasi.read');
    Route::post('/notifikasi/read-all', [NotificationController::class, 'readAll'])->name('notifikasi.read-all');

    // Announcements (view for all)
    Route::get('/pengumuman', [AnnouncementController::class, 'index'])->name('pengumuman');

    // ---------- Service users ----------
    Route::middleware('role:'.Roles::STUDENT.','.Roles::LECTURER.','.Roles::STAFF)->group(function () {
        // Academic service
        Route::get('/surat', [LetterController::class, 'index'])->name('surat.index');
        Route::post('/surat', [LetterController::class, 'store'])->name('surat.store');

        // Facility booking
        Route::get('/pemesanan', [BookingController::class, 'index'])->name('pemesanan');
        Route::post('/pemesanan', [BookingController::class, 'store'])->name('pemesanan.store');
        Route::get('/pemesanan/riwayat', [BookingController::class, 'history'])->name('pemesanan.riwayat');
        Route::get('/pemesanan/availability', [BookingController::class, 'availability'])->name('pemesanan.availability');
        Route::get('/pemesanan/{booking}', [BookingController::class, 'show'])->name('pemesanan.show');
        Route::post('/pemesanan/{booking}/cancel', [BookingController::class, 'cancel'])->name('pemesanan.cancel');

        // Complaints (reporting is for service users)
        Route::post('/pengaduan', [ComplaintController::class, 'store'])->name('pengaduan.store');
    });

    // Surat detail + PDF (owner + letter processors, policy-checked; PRD FR-A4, 11.2)
    Route::get('/surat/{letter}', [LetterController::class, 'show'])->name('surat.show');
    Route::get('/surat/{letter}/download', [LetterController::class, 'download'])->name('surat.download');

    // Complaints viewing (own + facility managers, policy-checked)
    Route::get('/pengaduan', [ComplaintController::class, 'index'])->name('pengaduan.index');
    Route::get('/pengaduan/{complaint}', [ComplaintController::class, 'show'])->name('pengaduan.show');
    Route::get('/pengaduan/{complaint}/foto', [ComplaintController::class, 'photo'])->name('pengaduan.foto');

    // ---------- Admin office ----------
    Route::middleware('role:'.Roles::ADMIN_OFFICE.','.Roles::ADMIN)->group(function () {
        Route::get('/antrean/surat', [LetterController::class, 'queue'])->name('antrean.surat');
        Route::post('/antrean/surat/{letter}/process', [LetterController::class, 'process'])->name('antrean.surat.process');
        Route::post('/antrean/surat/{letter}/approve', [LetterController::class, 'approve'])->name('antrean.surat.approve');
        Route::post('/antrean/surat/{letter}/reject', [LetterController::class, 'reject'])->name('antrean.surat.reject');

        Route::get('/pengumuman/kelola', [AnnouncementController::class, 'manage'])->name('pengumuman.kelola');
        Route::post('/pengumuman', [AnnouncementController::class, 'store'])->name('pengumuman.store');
        Route::get('/pengumuman/kelola/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('pengumuman.kelola.edit');
        Route::put('/pengumuman/{announcement}', [AnnouncementController::class, 'update'])->name('pengumuman.update');
        Route::delete('/pengumuman/{announcement}', [AnnouncementController::class, 'destroy'])->name('pengumuman.destroy');
    });

    // ---------- Facility manager ----------
    Route::middleware('role:'.Roles::FACILITY_MANAGER.','.Roles::ADMIN)->group(function () {
        // Approvals queue for bookings
        Route::get('/antrean/pemesanan', [BookingController::class, 'approvalQueue'])->name('antrean.pemesanan');
        Route::post('/antrean/pemesanan/{booking}/approve', [BookingController::class, 'approve'])->name('antrean.pemesanan.approve');
        Route::post('/antrean/pemesanan/{booking}/reject', [BookingController::class, 'reject'])->name('antrean.pemesanan.reject');
        Route::post('/antrean/pemesanan/{booking}/complete', [BookingController::class, 'complete'])->name('antrean.pemesanan.complete');
        // Manager cancels on behalf
        Route::post('/antrean/pemesanan/{booking}/cancel', [BookingController::class, 'cancel'])->name('antrean.pemesanan.cancel');

        // Complaints handling
        Route::post('/pengaduan/{complaint}/status', [ComplaintController::class, 'updateStatus'])->name('pengaduan.status');

        // Facilities management
        Route::get('/admin/ruang', [FacilityController::class, 'index'])->name('admin.ruang');
        Route::post('/admin/ruang', [FacilityController::class, 'storeFacility'])->name('admin.ruang.store');
        Route::put('/admin/ruang/{facility}', [FacilityController::class, 'updateFacility'])->name('admin.ruang.update');
        Route::post('/admin/ruang/kategori', [FacilityController::class, 'storeCategory'])->name('admin.kategori.store');
        Route::put('/admin/ruang/kategori/{category}', [FacilityController::class, 'updateCategory'])->name('admin.kategori.update');
        Route::post('/admin/ruang/sesi', [FacilityController::class, 'storeSession'])->name('admin.sesi.store');
        Route::put('/admin/ruang/sesi/{session}', [FacilityController::class, 'updateSession'])->name('admin.sesi.update');
    });

    // ---------- Reports (admin office, facility manager, admin) ----------
    Route::middleware('role:'.Roles::ADMIN_OFFICE.','.Roles::FACILITY_MANAGER.','.Roles::ADMIN)->group(function () {
        Route::get('/admin/laporan', [ReportController::class, 'index'])->name('admin.laporan');
        Route::get('/admin/laporan/export.csv', [ReportController::class, 'exportCsv'])->name('admin.laporan.csv');
    });

    // ---------- Administrator ----------
    Route::middleware('role:'.Roles::ADMIN)->group(function () {
        Route::get('/admin/pengguna', [AdminUserController::class, 'index'])->name('admin.pengguna.index');
        Route::get('/admin/pengguna/create', [AdminUserController::class, 'create'])->name('admin.pengguna.create');
        Route::post('/admin/pengguna', [AdminUserController::class, 'store'])->name('admin.pengguna.store');
        Route::get('/admin/pengguna/{user}/edit', [AdminUserController::class, 'edit'])->name('admin.pengguna.edit');
        Route::put('/admin/pengguna/{user}', [AdminUserController::class, 'update'])->name('admin.pengguna.update');
        Route::patch('/admin/pengguna/{user}/role', [AdminUserController::class, 'updateRole'])->name('admin.pengguna.role');
        Route::patch('/admin/pengguna/{user}/active', [AdminUserController::class, 'toggleActive'])->name('admin.pengguna.active');

        Route::get('/admin/impor', [ImportController::class, 'index'])->name('admin.impor');
        Route::post('/admin/impor', [ImportController::class, 'store'])->name('admin.impor.store');

        Route::post('/admin/academic/sync/{nim}', [AcademicSyncController::class, 'sync'])->name('admin.academic.sync');
    });
});