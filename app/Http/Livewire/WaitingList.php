<?php

namespace App\Http\Livewire;

use App\Services\QueueService;
use App\Models\QueueEntry;
use App\Models\Department;
use App\Models\Patient;
use App\Models\Appointment;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;

class WaitingList extends Component
{
    use WithPagination;

    public $serviceType = 'consultation';
    public $status = 'waiting';
    public $priority = '';
    public $departmentId = null;
    public $search = '';
    public $confirmDelete = false;
    public $entryToDeleteId;
    public $holdReason = '';
    public $redirectDepartment = '';
    public $redirectServiceType = 'consultation';

    protected $queueService;

    public function mount()
    {
        $this->queueService = new QueueService();
        $this->resetFilters();
    }

    public function resetFilters()
    {
        $this->status = 'waiting';
        $this->priority = '';
        $this->departmentId = null;
        $this->search = '';
    }

    public function fetchingQuries()
    {
        return [
            'queueEntries' => function ($page, $perPage) use ($serviceType, $status, $priority, $departmentId) {
                return $this->queueService->getQueueEntries(
                    $serviceType,
                    $status,
                    $priority,
                    $departmentId ? Department::find($departmentId) : null
                )->each(function ($entry) {
                    //
                })->through(function ($entries) use ($page, $perPage) {
                    return $entries->forPage($page, $perPage);
                });
            },
        ];
    }

    public function getQueueEntriesProperty()
    {
        return $this->queueService->getQueueEntries(
            $this->serviceType,
            $this->status,
            $this->priority,
            $this->departmentId ? Department::find($this->departmentId) : null
        );
    }

    public function getDepartmentsProperty()
    {
        return Department::orderBy('name')->get();
    }

    public function callingPatient(QueueEntry $entry)
    {
        $user = Auth::user();
        try {
            $entry = $this->queueService->callPatient($entry, $user);
            session()->flash('success', "Patient {$entry->patient->FullName()} called from queue ({$entry->queue_number}).");
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function holdingPatient(QueueEntry $entry)
    {
        $this->holdReason = '';
        $this->entryToHoldId = $entry->id;
        $emit('show-hold-modal', $entry->id);
    }

    public function holdPatientConfirmed(QueueEntry $entry)
    {
        $user = Auth::user();
        try {
            $entry = $this->queueService->holdPatient($entry, $this->holdReason, $user);
            session()->flash('success', "Patient {$entry->patient->FullName()} put on hold ({$entry->queue_number}).");
            $this->holdReason = '';
            $this->entryToHoldId = null;
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function releasingFromHold(QueueEntry $entry)
    {
        $user = Auth::user();
        try {
            $entry = $this->queueService->releaseFromHold($entry, null, $user);
            session()->flash('success', "Patient {$entry->patient->FullName()} released from hold ({$entry->queue_number}).");
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function completingService(QueueEntry $entry)
    {
        $user = Auth::user();
        try {
            $entry = $this->queueService->completeService($entry, $user);
            session()->flash('success', "Service completed for {$entry->patient->FullName()} ({$entry->queue_number}).");
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function cancellingEntry(QueueEntry $entry)
    {
        $this->entryToDeleteId = $entry->id;
        $this->confirmDelete = true;
    }

    public function confirmCancel(QueueEntry $entry)
    {
        $user = Auth::user();
        try {
            $entry = $this->queueService->cancelQueueEntry($entry, 'Cancelled by staff', $user);
            session()->flash('success', "Queue entry cancelled for {$entry->patient->FullName()} ({$entry->queue_number}).");
            $this->confirmDelete = false;
            $this->entryToDeleteId = null;
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function redirectingPatient(QueueEntry $entry)
    {
        $this->redirectDepartment = '';
        $this->redirectServiceType = 'consultation';
        $this->entryToRedirectId = $entry->id;
        $emit('show-redirect-modal', $entry->id);
    }

    public function redirectPatientConfirmed(QueueEntry $entry)
    {
        $user = Auth::user();
        try {
            // Find the destination department
            $departmentName = $this->redirectDepartment ?: 'Consultation';
            $newEntry = $this->queueService->redirectPatient(
                $entry,
                $this->redirectDepartment,
                $this->redirectServiceType,
                $user
            );

            session()->flash('success', "Patient {$entry->patient->FullName()} redirected to {$this->redirectDepartment} ({$newEntry->queue_number}).");
            $this->redirectDepartment = '';
            $this->redirectServiceType = 'consultation';
            $this->entryToRedirectId = null;
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.queue.waiting-list');
    }
}