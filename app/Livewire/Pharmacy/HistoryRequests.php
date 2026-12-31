<?php

namespace App\Livewire\Pharmacy;

use Illuminate\Database\Eloquent\Builder;

class HistoryRequests extends DrugRequestTable
{
    public string $sortBy = 'updated_at';

    protected function query(): Builder
    {
        return $this->baseQuery()->whereIn('drug_requests.status', ['done', 'cancelled']);
    }

    protected static function viewName(): string
    {
        return 'history-requests';
    }
}
