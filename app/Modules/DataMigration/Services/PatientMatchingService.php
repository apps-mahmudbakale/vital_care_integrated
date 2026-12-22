<?php

namespace App\Modules\DataMigration\Services;

use App\Models\Patient;
use Illuminate\Support\Facades\DB;

class PatientMatchingService
{
    /**
     * Attempt to match a source patient row to an existing target patient.
     *
     * Returns ['patient_id' => ?int, 'method' => string, 'confidence' => string]
     * confidence: high|medium|low|none
     */
    public function match(array $source, ?string $phone = null): array
    {
        $target = 'fmc_target';

        // Candidate identifiers from the source record.
        $numbers = array_values(array_filter([
            $source['folder_number'] ?? null,
            $source['system_id'] ?? null,
        ]));

        // 1. Exact hospital / folder number match.
        if ($numbers) {
            $byNumber = Patient::on($target)->whereIn('hospital_no', $numbers)->first();
            if ($byNumber) {
                // Corroborate with name or DOB before trusting the match.
                $nameHit = $this->nameMatches($byNumber, $source);
                $dobHit = $this->dobMatches($byNumber, $source['date_of_birth'] ?? null);
                if ($nameHit || $dobHit) {
                    return ['patient_id' => $byNumber->id, 'method' => 'hospital_no+identity', 'confidence' => 'high'];
                }

                return ['patient_id' => null, 'method' => 'hospital_no_conflict', 'confidence' => 'low'];
            }
        }

        // 2. Phone + name/DOB.
        if ($phone) {
            $digits = preg_replace('/\D/', '', $phone);
            $candidates = Patient::on($target)->where('phone', $phone)->orWhere('phone', $digits)->get();
            foreach ($candidates as $candidate) {
                $score = (int) $this->nameMatches($candidate, $source) + (int) $this->dobMatches($candidate, $source['date_of_birth'] ?? null);
                if ($score === 2) {
                    return ['patient_id' => $candidate->id, 'method' => 'phone+name+dob', 'confidence' => 'high'];
                }
                if ($score === 1) {
                    return ['patient_id' => $candidate->id, 'method' => 'phone+partial', 'confidence' => 'medium'];
                }
            }
        }

        // 3. Name + DOB (no phone).
        $name = $this->sourceFullName($source);
        $dob = $source['date_of_birth'] ?? null;
        if ($name && $dob) {
            $candidates = Patient::on($target)->whereDate('date_of_birth', $dob)->get();
            foreach ($candidates as $candidate) {
                if ($this->nameMatches($candidate, $source)) {
                    return ['patient_id' => $candidate->id, 'method' => 'name+dob', 'confidence' => 'medium'];
                }
            }
        }

        return ['patient_id' => null, 'method' => 'none', 'confidence' => 'none'];
    }

    private function nameMatches(Patient $patient, array $source): bool
    {
        $targetName = mb_strtolower(trim($patient->firstname.' '.$patient->lastname.' '.$patient->middlename));
        $sourceName = mb_strtolower($this->sourceFullName($source));
        if ($targetName === '' || $sourceName === '') {
            return false;
        }

        // Compare on surname + first name tokens.
        $targetTokens = array_filter(explode(' ', $targetName));
        $sourceTokens = array_filter(explode(' ', $sourceName));
        $overlap = count(array_intersect($targetTokens, $sourceTokens));

        return $overlap >= 2;
    }

    private function dobMatches(Patient $patient, $dob): bool
    {
        if (! $dob || ! $patient->date_of_birth) {
            return false;
        }

        return \Carbon\Carbon::parse($patient->date_of_birth)->isSameDay(\Carbon\Carbon::parse($dob));
    }

    public function sourceFullName(array $source): string
    {
        return trim(implode(' ', array_filter([
            $source['first_name'] ?? null,
            $source['other_names'] ?? null,
            $source['surname'] ?? null,
        ])));
    }
}
