<?php

namespace App\Http\Controllers;

use App\Support\NimNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Internal Mock API for the legacy academic system (PRD 11.4).
 * Serves dummy data from a seed file; one special NIM responds slowly (timeout demo).
 */
class MockAkademikController extends Controller
{
    public function show(string $nim): JsonResponse
    {
        $normalized = NimNormalizer::normalize($nim);
        $slowNim = NimNormalizer::normalize((string) config('campus.academic.slow_nim', '9999999999'));

        // Simulate a slow response exceeding the 5s timeout (I-06).
        if ($normalized === $slowNim) {
            usleep(6_000_000);
        }

        $record = collect($this->records())->first(
            fn ($r) => NimNormalizer::normalize((string) ($r['nim'] ?? '')) === $normalized
        );

        if ($record === null) {
            return response()->json(['message' => 'NIM tidak ditemukan'], 404);
        }

        return response()->json($record);
    }

    /** Search by email. */
    public function search(Request $request): JsonResponse
    {
        $email = mb_strtolower(trim((string) $request->query('email', '')));

        if ($email === '') {
            return response()->json(array_values($this->records()));
        }

        $record = collect($this->records())->first(
            fn ($r) => isset($r['email']) && mb_strtolower((string) $r['email']) === $email
        );

        return response()->json($record ? [$record] : []);
    }

    /** @return list<array<string, mixed>> */
    private function records(): array
    {
        $path = database_path('seeds/mock_akademik.json');
        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? array_values($decoded) : [];
    }
}
