<?php

namespace App\Imports;

use App\Models\Bed;
use App\Models\Ward;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Combined ward + bed import — one file, one pass.
 *
 * Required columns:
 *   ward_name
 *
 * Optional ward columns (only need to be filled on the FIRST row of each ward;
 * subsequent rows for the same ward can leave them blank — the values carry over):
 *   location | description | nursing_charge
 *
 * Optional bed columns (leave blank to skip bed creation for that row):
 *   bed_name | bed_price | bed_status
 *
 * bed_status accepts: available | occupied | maintenance  (defaults to available)
 *
 * ─── Example ────────────────────────────────────────────────────────────────
 * ward_name   | location | description  | nursing_charge | bed_name | bed_price | bed_status
 * Male Ward   | Block A  | Surgical     | 2000           | Bed A1   | 5000      | available
 * Male Ward   |          |              |                | Bed A2   | 5000      | available
 * Male Ward   |          |              |                | Bed A3   | 5000      |
 * Female Ward | Block B  | Maternity    | 1500           | Bed B1   | 4000      |
 * Female Ward |          |              |                | Bed B2   | 4000      |
 * ICU         | Block C  | Intensive    | 5000           |          |           |
 * ────────────────────────────────────────────────────────────────────────────
 */
class WardsImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
{
    private int   $wardsCreated  = 0;
    private int   $wardsUpdated  = 0;
    private int   $bedsCreated   = 0;
    private int   $bedsUpdated   = 0;
    private array $failures      = [];

    private static array $validStatuses = ['available', 'occupied', 'maintenance'];

    /** Ward objects keyed by name so we don't re-query on repeated rows. */
    private array $wardCache = [];

    /** Last seen ward data for carry-over when ward columns are blank on bed-only rows. */
    private array $lastWardData = [];

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            // ── Ward name ──────────────────────────────────────────────────
            $wardName = trim((string) ($row['ward_name'] ?? $row['name'] ?? ''));

            if ($wardName === '') {
                $this->failures[] = ['row' => $rowNumber, 'reason' => 'ward_name is required.'];
                continue;
            }

            // ── Ward fields — carry over from last seen when blank ─────────
            $location       = trim((string) ($row['location'] ?? ''))       ?: ($this->lastWardData['location']       ?? null);
            $description    = trim((string) ($row['description'] ?? ''))    ?: ($this->lastWardData['description']    ?? null);
            $nursingRaw     = $row['nursing_charge'] ?? $row['nursing_fee'] ?? null;
            $nursingCharge  = ($nursingRaw !== null && $nursingRaw !== '')
                ? $this->normalizePrice($nursingRaw)
                : ($this->lastWardData['nursing_charge'] ?? 0.0);

            if ($nursingCharge === null) {
                $this->failures[] = ['row' => $rowNumber, 'reason' => "Invalid nursing_charge for ward '{$wardName}'."];
                continue;
            }

            // ── Upsert the ward (cached) ───────────────────────────────────
            if (!isset($this->wardCache[$wardName])) {
                $ward = Ward::updateOrCreate(
                    ['name' => $wardName],
                    [
                        'location'       => $location,
                        'description'    => $description,
                        'nursing_charge' => $nursingCharge,
                    ]
                );
                $ward->wasRecentlyCreated ? $this->wardsCreated++ : $this->wardsUpdated++;
                $this->wardCache[$wardName] = $ward;
            } else {
                // Update ward attributes only when this row actually provides them
                $ward = $this->wardCache[$wardName];
                $updates = array_filter([
                    'location'       => trim((string) ($row['location'] ?? '')) ?: null,
                    'description'    => trim((string) ($row['description'] ?? '')) ?: null,
                    'nursing_charge' => ($nursingRaw !== null && $nursingRaw !== '') ? $nursingCharge : null,
                ], fn ($v) => $v !== null);

                if ($updates) {
                    $ward->update($updates);
                }
            }

            // Remember for carry-over
            $this->lastWardData = [
                'location'       => $location,
                'description'    => $description,
                'nursing_charge' => $nursingCharge,
            ];

            // ── Bed columns (optional) ─────────────────────────────────────
            $bedName = trim((string) ($row['bed_name'] ?? ''));

            if ($bedName === '') {
                continue; // row is ward-only — no bed to create
            }

            $bedPrice = $this->normalizePrice($row['bed_price'] ?? $row['price'] ?? 0);

            if ($bedPrice === null) {
                $this->failures[] = ['row' => $rowNumber, 'reason' => "Invalid bed_price for bed '{$bedName}'."];
                continue;
            }

            $status = strtolower(trim((string) ($row['bed_status'] ?? $row['status'] ?? 'available')));
            if (!in_array($status, self::$validStatuses)) {
                $status = 'available';
            }

            $bed = Bed::updateOrCreate(
                ['name' => $bedName, 'ward_id' => $ward->id],
                ['price' => $bedPrice, 'status' => $status]
            );

            $bed->wasRecentlyCreated ? $this->bedsCreated++ : $this->bedsUpdated++;
        }
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function normalizePrice(mixed $value): ?float
    {
        if ($value === null || $value === '') return 0.0;
        if (is_numeric($value)) return (float) $value;
        $cleaned = preg_replace('/[^0-9.\-]/', '', (string) $value);
        return is_numeric($cleaned) ? (float) $cleaned : null;
    }

    // ── Getters ──────────────────────────────────────────────────────────────

    public function getWardsCreated(): int  { return $this->wardsCreated; }
    public function getWardsUpdated(): int  { return $this->wardsUpdated; }
    public function getBedsCreated(): int   { return $this->bedsCreated; }
    public function getBedsUpdated(): int   { return $this->bedsUpdated; }
    public function getFailures(): array    { return $this->failures; }

    // Legacy aliases so existing code that calls getCreated()/getUpdated() still works
    public function getCreated(): int { return $this->wardsCreated; }
    public function getUpdated(): int { return $this->wardsUpdated; }
}
