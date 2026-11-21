<?php

namespace App\Livewire\Antenatal;

use App\Models\AntenatalEnrollment;
use Livewire\Component;
use Livewire\WithPagination;

class EnrollmentList extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = 'active';
    public $packageId = '';

    public function updating(string $name, mixed $value): void
    {
        if (in_array($name, ['search', 'status', 'packageId'], true)) {
            $this->resetPage();
        }
    }

    public function completeEnrollment(int $enrollmentId): void
    {
        abort_unless(auth()->user()?->can('update-antenatal'), 403);

        $enrollment = AntenatalEnrollment::findOrFail($enrollmentId);
        $enrollment->complete();

        session()->flash('success', 'Antenatal episode closed.');
    }

    public function reopenEnrollment(int $enrollmentId): void
    {
        abort_unless(auth()->user()?->can('update-antenatal'), 403);

        AntenatalEnrollment::findOrFail($enrollmentId)->reopen();

        session()->flash('success', 'Antenatal episode reopened.');
    }

    public function deleteEnrollment(int $enrollmentId): void
    {
        abort_unless(auth()->user()?->can('delete-antenatal'), 403);

        AntenatalEnrollment::findOrFail($enrollmentId)->delete();

        session()->flash('success', 'Antenatal enrollment deleted.');
    }

    public function render()
    {
        $query = AntenatalEnrollment::with(['patient.user', 'package']);

        if ($this->status !== 'all') {
            $query->where('is_active', $this->status === 'active');
        }

        if ($this->search !== '') {
            $search = $this->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('patient.user', function ($uq) use ($search) {
                    $uq->where('firstname', 'like', "%{$search}%")
                       ->orWhere('lastname', 'like', "%{$search}%");
                })->orWhereHas('patient', function ($pq) use ($search) {
                    $pq->where('hospital_no', 'like', "%{$search}%");
                })->orWhere('enrollment_no', 'like', "%{$search}%");
            });
        }

        if ($this->packageId !== '') {
            $query->where('antenatal_package_id', $this->packageId);
        }

        return view('livewire.antenatal.enrollment-list', [
            'enrollments' => $query->latest()->paginate(20),
            'packages' => \App\Models\AntenatalPackage::orderBy('name')->get(),
        ]);
    }
}
