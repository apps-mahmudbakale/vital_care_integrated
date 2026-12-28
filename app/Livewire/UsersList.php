<?php

namespace App\Livewire;

use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

class UsersList extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $deleteId;

    protected $listeners = ['deleteConfirmed' => 'deleteUser'];

    public function confirmDelete($id)
    {
        $this->deleteId = $id;
        $this->dispatch('show-delete-confirmation');
    }

    public function deleteUser()
    {
        $user = User::find($this->deleteId);
        if ($user) {
            $user->delete();
            session()->flash('success', 'User Deleted Successfully');
            return redirect()->route('app.users.index');
        }
    }

    public function render()
    {
        $users = User::query()
            ->with('roles')
            ->whereDoesntHave('roles', function ($query) {
                $query->where('name', 'patient');
            })
            // Patient portal accounts have no role assigned — exclude anyone
            // with a patient profile so only staff appear in this list.
            ->whereDoesntHave('patient')
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('firstname', 'like', '%' . $this->search . '%')
                      ->orWhere('lastname', 'like', '%' . $this->search . '%')
                      ->orWhere('email', 'like', '%' . $this->search . '%');
                });
            })
            ->latest()
            ->paginate(10);

        return view('livewire.users-list', compact('users'));
    }
}
