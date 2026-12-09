<?php

namespace App\Services\Academic;

/**
 * Read-only academic data pulled from the legacy academic system.
 */
final class AcademicStudent
{
    public function __construct(
        public readonly string $nim,
        public readonly string $name,
        public readonly ?string $faculty,
        public readonly ?string $studyProgram,
        public readonly ?int $semester,
        public readonly string $status,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            nim: (string) ($data['nim'] ?? $data['nim_nip'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            faculty: isset($data['faculty']) ? (string) $data['faculty'] : null,
            studyProgram: isset($data['study_program']) ? (string) $data['study_program'] : null,
            semester: isset($data['semester']) ? (int) $data['semester'] : null,
            status: (string) ($data['status'] ?? 'active'),
        );
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
