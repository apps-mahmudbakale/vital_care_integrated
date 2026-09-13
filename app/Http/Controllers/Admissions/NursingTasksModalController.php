<?php

namespace App\Http\Controllers\Admissions;

use App\Http\Controllers\Controller;
use App\Livewire\Admissions\NursingTasksModal;
use App\Models\Admission;
use Livewire\Livewire;

class NursingTasksModalController extends Controller
{
    public function show(Admission $admission)
    {
        return Livewire::mount(NursingTasksModal::class, ['admission' => $admission]);
    }
}
