<?php

namespace App\Http\Controllers\Admissions;

use App\Http\Controllers\Controller;
use App\Livewire\Admissions\NursingNotesModal;
use App\Models\Admission;
use Livewire\Livewire;

class NursingNotesModalController extends Controller
{
    public function show(Admission $admission)
    {
        return Livewire::mount(NursingNotesModal::class, ['admission' => $admission]);
    }
}
