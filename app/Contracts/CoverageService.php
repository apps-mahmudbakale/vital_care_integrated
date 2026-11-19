<?php

namespace App\Contracts;

interface CoverageService
{
    /**
     * Decide whether a service is covered for a patient.
     *
     * @return array<string, mixed>|null Null when the patient has no applicable cover.
     */
    public function checkCoverage(int $patientId, string $serviceCategory, int $serviceId): ?array;
}
