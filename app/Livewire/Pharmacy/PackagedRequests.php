<?php

namespace App\Livewire\Pharmacy;

use Illuminate\Database\Eloquent\Builder;

class PackagedRequests extends DrugRequestTable
{
    public string $sortBy = 'updated_at';

    protected function query(): Builder
    {
        return $this->baseQuery()->where('drug_requests.status', 'packaged');
    }

    protected static function viewName(): string
    {
        return 'packaged-requests';
    }
}
