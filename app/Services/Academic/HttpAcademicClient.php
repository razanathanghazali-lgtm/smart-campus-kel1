<?php

namespace App\Services\Academic;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Calls a real academic API (PRD 5.5). Same contract as MockAcademicClient;
 * only configuration and base URL change. Failures/timeouts are surfaced
 * as AcademicApiException and handled upstream (manual verification).
 */
class HttpAcademicClient implements AcademicApiClient
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly int $timeout,
    ) {}

    public function fetchStudent(string $nim): ?AcademicStudent
    {
        $url = rtrim($this->baseUrl, '/').'/mock/akademik/students/'.rawurlencode($nim);

        try {
            $response = Http::acceptJson()->timeout($this->timeout)->get($url);
        } catch (ConnectionException $e) {
            throw new AcademicApiException('Academic API connection failed: '.$e->getMessage(), 0, $e);
        }

        if ($response->status() === 404) {
            return null;
        }

        if (! $response->successful()) {
            throw new AcademicApiException('Academic API returned HTTP '.$response->status());
        }

        $data = $response->json();

        return is_array($data) ? AcademicStudent::fromArray($data) : null;
    }

    public function findByEmail(string $email): ?AcademicStudent
    {
        $url = rtrim($this->baseUrl, '/').'/mock/akademik/students';

        try {
            $response = Http::acceptJson()->timeout($this->timeout)->get($url, ['email' => $email]);
        } catch (ConnectionException $e) {
            throw new AcademicApiException('Academic API connection failed: '.$e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new AcademicApiException('Academic API returned HTTP '.$response->status());
        }

        $data = $response->json();
        $record = is_array($data) && array_is_list($data) ? ($data[0] ?? null) : $data;

        return is_array($record) ? AcademicStudent::fromArray($record) : null;
    }
}
