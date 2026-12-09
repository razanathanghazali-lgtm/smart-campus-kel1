<?php

namespace App\Services\Academic;

use App\Support\NimNormalizer;

/**
 * Serves dummy academic data (PRD 5.5, 11.4). Reads a seed file.
 * A single special NIM simulates a slow/failing response so the
 * manual-verification path can be demonstrated (I-06).
 */
class MockAcademicClient implements AcademicApiClient
{
    /** @var list<array<string, mixed>>|null */
    private ?array $records = null;

    public function __construct(
        private readonly string $seedPath,
        private readonly string $slowNim,
    ) {}

    public function fetchStudent(string $nim): ?AcademicStudent
    {
        $normalized = NimNormalizer::normalize($nim);

        // Simulate an API that exceeds the timeout for a special NIM (I-06).
        if ($normalized !== null && $normalized === NimNormalizer::normalize($this->slowNim)) {
            throw new AcademicApiException('Mock API timeout simulated for NIM '.$nim);
        }

        foreach ($this->records() as $record) {
            if (NimNormalizer::normalize((string) ($record['nim'] ?? '')) === $normalized) {
                return AcademicStudent::fromArray($record);
            }
        }

        return null;
    }

    public function findByEmail(string $email): ?AcademicStudent
    {
        $email = mb_strtolower(trim($email));

        // The mock seed has no email field; nothing to match.
        foreach ($this->records() as $record) {
            if (isset($record['email']) && mb_strtolower((string) $record['email']) === $email) {
                return AcademicStudent::fromArray($record);
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    public function records(): array
    {
        if ($this->records !== null) {
            return $this->records;
        }

        if (! is_file($this->seedPath)) {
            return $this->records = [];
        }

        $decoded = json_decode((string) file_get_contents($this->seedPath), true);

        return $this->records = is_array($decoded) ? array_values($decoded) : [];
    }
}
