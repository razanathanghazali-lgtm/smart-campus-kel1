<?php

use App\Http\Controllers\AcademicSyncController;
use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\ComplaintController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\FacilityController;
use App\Http\Controllers\Api\V1\LetterController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\UserController;
use App\Support\Roles;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 (PRD 11) — base /api/v1, JSON, session auth (Sanctum SPA) + CSRF.
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(function () {
    // Auth
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);

        // Facilities
        Route::get('/facilities', [FacilityController::class, 'index']);
        Route::get('/facilities/{facility}/availability', [FacilityController::class, 'availability']);
        Route::get('/facility-categories', [FacilityController::class, 'categories']);

        // Bookings
        Route::get('/bookings', [BookingController::class, 'index']);
        Route::get('/bookings/{booking}', [BookingController::class, 'show']);
        Route::post('/bookings', [BookingController::class, 'store'])
            ->middleware('role:'.Roles::STUDENT.','.Roles::LECTURER.','.Roles::STAFF);
        Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel']);
        Route::patch('/bookings/{booking}/approve', [BookingController::class, 'approve'])
            ->middleware('role:'.Roles::FACILITY_MANAGER.','.Roles::ADMIN);
        Route::patch('/bookings/{booking}/reject', [BookingController::class, 'reject'])
            ->middleware('role:'.Roles::FACILITY_MANAGER.','.Roles::ADMIN);

        // Letters
        Route::get('/letter-types', [LetterController::class, 'types']);
        Route::get('/letter-requests', [LetterController::class, 'index']);
        Route::post('/letter-requests', [LetterController::class, 'store'])
            ->middleware('role:'.Roles::STUDENT.','.Roles::LECTURER.','.Roles::STAFF);
        Route::patch('/letter-requests/{letter}/process', [LetterController::class, 'process'])
            ->middleware('role:'.Roles::ADMIN_OFFICE.','.Roles::ADMIN);
        Route::patch('/letter-requests/{letter}/approve', [LetterController::class, 'approve'])
            ->middleware('role:'.Roles::ADMIN_OFFICE.','.Roles::ADMIN);
        Route::patch('/letter-requests/{letter}/reject', [LetterController::class, 'reject'])
            ->middleware('role:'.Roles::ADMIN_OFFICE.','.Roles::ADMIN);
        Route::get('/letter-requests/{letter}/download', [LetterController::class, 'download']);

        // Complaints
        Route::get('/complaints', [ComplaintController::class, 'index']);
        Route::post('/complaints', [ComplaintController::class, 'store'])
            ->middleware('role:'.Roles::STUDENT.','.Roles::LECTURER.','.Roles::STAFF);
        Route::patch('/complaints/{complaint}/status', [ComplaintController::class, 'updateStatus'])
            ->middleware('role:'.Roles::FACILITY_MANAGER.','.Roles::ADMIN);

        // Announcements
        Route::get('/announcements', [AnnouncementController::class, 'index']);
        Route::post('/announcements', [AnnouncementController::class, 'store'])
            ->middleware('role:'.Roles::ADMIN_OFFICE.','.Roles::ADMIN);
        Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])
            ->middleware('role:'.Roles::ADMIN_OFFICE.','.Roles::ADMIN);
        Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])
            ->middleware('role:'.Roles::ADMIN_OFFICE.','.Roles::ADMIN);

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read']);
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);

        // Dashboard
        Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

        // Admin user management
        Route::get('/users', [UserController::class, 'index'])->middleware('role:'.Roles::ADMIN);
        Route::post('/users', [UserController::class, 'store'])->middleware('role:'.Roles::ADMIN);
        Route::get('/users/{user}', [UserController::class, 'show'])->middleware('role:'.Roles::ADMIN);
        Route::put('/users/{user}', [UserController::class, 'update'])->middleware('role:'.Roles::ADMIN);
        Route::patch('/users/{user}/role', [UserController::class, 'updateRole'])->middleware('role:'.Roles::ADMIN);

        // Academic re-sync
        Route::post('/academic/sync/{nim}', [AcademicSyncController::class, 'sync'])
            ->middleware('role:'.Roles::ADMIN);
    });
});