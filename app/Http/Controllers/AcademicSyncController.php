<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Academic\AcademicApiClient;
use App\Services\ActivityLogger;
use App\Support\NimNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademicSyncController extends Controller
{
    public function __construct(
        private readonly AcademicApiClient $academic,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /** FR-I2: admin re-syncs academic data for one user. */
    public function sync(string $nim, Request $request): JsonResponse
    {
        $normalized = NimNormalizer::normalize($nim);
        $user = User::where('nim_nip', $normalized)->first();

        $status = null;
        $synced = false;
        $message = 'Sinkronisasi gagal; data lokal dipertahankan.';

        try {
            $student = $this->academic->fetchStudent((string) $normalized);
            if ($student !== null) {
                $status = $student->status;
                $synced = true;
                $message = 'Sinkronisasi berhasil.';
            }
        } catch (\Throwable) {
            // API failure doesn't break the app.
        }

        if ($user !== null) {
            if ($status !== null) {
                $user->academic_status = $status;
            }
            $user->save();

            $this->activityLogger->log(
                'academic.sync',
                $user,
                null,
                $status,
                $request->user(),
            );
        }

        return response()->json([
            'data' => [
                'nim' => $normalized,
                'user_id' => $user?->id,
                'academic_status' => $user?->academic_status ?? $status,
                'synced' => $synced,
            ],
            'message' => $message,
        ]);
    }
}
