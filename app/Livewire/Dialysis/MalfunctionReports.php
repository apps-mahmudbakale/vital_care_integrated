<?php

namespace App\Livewire\Dialysis;

use App\Models\DialysisMachine;
use App\Models\DialysisMalfunctionReport;
use Livewire\Component;

/**
 * Machine fault log: reports with resolution lines and status changes.
 * All writes are scoped by the branch-aware model and require update-dialysis.
 */
class MalfunctionReports extends Component
{
    public string $status = DialysisMalfunctionReport::STATUS_OPEN;

    public string $title = '';
    public string $description = '';
    public ?string $machineId = null;
    public string $severity = 'medium';

    public ?int $resolvingReportId = null;
    public string $resolutionDescription = '';

    public function mount(): void
    {
        $this->authorize('read-dialysis');
    }

    public function addReport(): void
    {
        $this->authorize('update-dialysis');

        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'machineId' => ['nullable', 'exists:dialysis_machines,id'],
            'severity' => ['required', 'in:' . implode(',', array_keys(DialysisMalfunctionReport::SEVERITIES))],
        ]);

        DialysisMalfunctionReport::create([
            'dialysis_machine_id' => $this->machineId,
            'user_id' => auth()->id(),
            'title' => $this->title,
            'description' => $this->description !== '' ? $this->description : null,
            'severity' => $this->severity,
            'status' => DialysisMalfunctionReport::STATUS_OPEN,
            'reported_at' => now(),
        ]);

        $this->reset(['title', 'description', 'machineId']);
        $this->severity = 'medium';
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Malfunction report created.']);
    }

    public function openResolution(int $reportId): void
    {
        $this->authorize('update-dialysis');

        $this->resolvingReportId = $reportId;
        $this->resolutionDescription = '';
    }

    public function addResolution(): void
    {
        $this->authorize('update-dialysis');

        $this->validate([
            'resolutionDescription' => ['required', 'string'],
        ]);

        $report = DialysisMalfunctionReport::findOrFail($this->resolvingReportId);
        $report->resolutions()->create([
            'user_id' => auth()->id(),
            'description' => $this->resolutionDescription,
            'resolved_at' => now(),
        ]);

        if ($report->status !== DialysisMalfunctionReport::STATUS_CLOSED) {
            $report->update(['status' => DialysisMalfunctionReport::STATUS_RESOLVED]);
        }

        $this->reset(['resolvingReportId', 'resolutionDescription']);
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Resolution recorded.']);
    }

    public function updateStatus(int $reportId, string $status): void
    {
        $this->authorize('update-dialysis');

        if (!array_key_exists($status, DialysisMalfunctionReport::STATUSES)) {
            return;
        }

        DialysisMalfunctionReport::findOrFail($reportId)->update(['status' => $status]);
    }

    public function render()
    {
        return view('livewire.dialysis.malfunction-reports', [
            'reports' => DialysisMalfunctionReport::with(['machine', 'reporter', 'resolutions.user'])
                ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
                ->latest('reported_at')
                ->get(),
            'machines' => DialysisMachine::orderBy('serial_no')->get(),
        ]);
    }
}
