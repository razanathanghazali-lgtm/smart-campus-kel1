<?php

namespace App\Services\Academic;

/**
 * Single interface to the legacy academic system (PRD 5.5).
 *
 * Two implementations exist: MockAcademicClient (dummy data) and
 * HttpAcademicClient (real API). Selection happens via ACADEMIC_API_MODE.
 */
interface AcademicApiClient
{
    /**
     * Fetch a student's academic record.
     *
     * @return AcademicStudent|null null when the student is unknown.
     *
     * @throws AcademicApiException when the API fails or times out.
     */
    public function fetchStudent(string $nim): ?AcademicStudent;

    /**
     * Search a student by email (used during legacy import duplicate checks).
     */
    public function findByEmail(string $email): ?AcademicStudent;
}
