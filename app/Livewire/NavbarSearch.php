<?php

namespace App\Livewire;

use App\Models\Patient;
use Livewire\Component;

class NavbarSearch extends Component
{
    public string $query  = '';
    public $results = [];

    public function updatedQuery(): void
    {
        $q = trim($this->query);

        if (strlen($q) < 2) {
            $this->results = [];
            return;
        }

        $like = '%' . $q . '%';

        $this->results = Patient::with('user')
            ->where(function ($query) use ($like) {
                // hospital number
                $query->where('hospital_no', 'like', $like)
                    // phone stored on the patient row
                    ->orWhere('phone', 'like', $like)
                    // full name or either name part via the user relationship
                    ->orWhereHas('user', function ($u) use ($like) {
                        $u->where('firstname', 'like', $like)
                          ->orWhere('lastname', 'like', $like)
                          ->orWhere('phone', 'like', $like)
                          ->orWhereRaw("CONCAT(firstname, ' ', lastname) LIKE ?", [$like]);
                    });
            })
            ->limit(8)
            ->get();
    }

    public function selectPatient(int $id): mixed
    {
        $this->query   = '';
        $this->results = [];

        return redirect()->route('app.patients.show', $id);
    }

    public function render()
    {
        return view('livewire.navbar-search');
    }
}
