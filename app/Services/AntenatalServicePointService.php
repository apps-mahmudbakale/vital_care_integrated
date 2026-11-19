<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\BranchSettings;
use App\Models\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Resolves the branch-level fulfilment locations used by the antenatal wizard.
 *
 * Locations are existing Branch / Clinic records; the composite "type:id" key
 * avoids a new location table and keeps the settings UI in sync with the
 * wizard selectors.
 */
class AntenatalServicePointService
{
    public const SERVICES = [
        'laboratory' => 'Laboratory',
        'radiology' => 'Radiology',
        'pharmacy' => 'Pharmacy',
    ];

    /** @return Collection<int, object> */
    public function options(): Collection
    {
        return Branch::orderBy('name')->get()
            ->map(fn (Branch $branch) => (object) [
                'key' => 'branch:' . $branch->id,
                'name' => 'Branch: ' . $branch->name,
            ])
            ->concat(Clinic::orderBy('name')->get()->map(fn (Clinic $clinic) => (object) [
                'key' => 'clinic:' . $clinic->id,
                'name' => 'Clinic: ' . $clinic->name,
            ]))
            ->values();
    }

    /** @return array{type: string, id: int}|null */
    public function parse(?string $key): ?array
    {
        if (!$key || !str_contains($key, ':')) {
            return null;
        }

        [$type, $id] = explode(':', $key, 2);

        if (!in_array($type, ['branch', 'clinic'], true) || !ctype_digit($id)) {
            return null;
        }

        return ['type' => $type, 'id' => (int) $id];
    }

    public function isValid(?string $key): bool
    {
        $parsed = $this->parse($key);

        if (!$parsed) {
            return false;
        }

        return $parsed['type'] === 'branch'
            ? Branch::whereKey($parsed['id'])->exists()
            : Clinic::whereKey($parsed['id'])->exists();
    }

    public function label(?string $key): ?string
    {
        $parsed = $this->parse($key);

        if (!$parsed) {
            return null;
        }

        $model = $parsed['type'] === 'branch'
            ? Branch::find($parsed['id'])
            : Clinic::find($parsed['id']);

        return $model
            ? ucfirst($parsed['type']) . ': ' . ($model->name ?? '#' . $model->id)
            : null;
    }

    public function model(?string $key): ?Model
    {
        $parsed = $this->parse($key);

        if (!$parsed) {
            return null;
        }

        return $parsed['type'] === 'branch'
            ? Branch::find($parsed['id'])
            : Clinic::find($parsed['id']);
    }

    /** @return array<string, string|null> */
    public function allFor(?int $branchId): array
    {
        if (!$branchId) {
            return array_fill_keys(array_keys(self::SERVICES), null);
        }

        $settings = BranchSettings::where('branch_id', $branchId)->first();
        $points = is_array($settings?->antenatal_service_points)
            ? $settings->antenatal_service_points
            : [];

        return collect(array_keys(self::SERVICES))
            ->mapWithKeys(fn (string $service) => [$service => $points[$service] ?? null])
            ->all();
    }

    public function valueFor(?int $branchId, string $service): ?string
    {
        return $this->allFor($branchId)[$service] ?? null;
    }
}
