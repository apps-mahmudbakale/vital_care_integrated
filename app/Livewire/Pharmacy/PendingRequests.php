<?php

namespace App\Livewire\Pharmacy;

use Illuminate\Database\Eloquent\Builder;

class PendingRequests extends DrugRequestTable
{
    protected function query(): Builder
    {
        return $this->baseQuery()->where('drug_requests.status', 'pending');
    }

    protected static function viewName(): string
    {
        return 'pending-requests';
    }
}
