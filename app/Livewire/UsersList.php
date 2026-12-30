<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;

class UsersList extends DataTable
{
    public ?int $deleteId = null;

    public array $selected = [];

    protected function query(): Builder
    {
        return User::query()
            ->with(['roles', 'radiologistProfile'])
            ->whereDoesntHave('roles', function ($query) {
                $query->where('name', 'patient');
            });
    }

    protected function allowedSortColumns(): array
    {
        return ['firstname', 'lastname', 'email', 'created_at'];
    }

    protected function searchableColumns(): array
    {
        return ['firstname', 'lastname', 'email'];
    }

    public function toggleSelectAll(): void
    {
        $ids = $this->rows()->pluck('id')->all();

        $this->selected = count(array_diff($ids, $this->selected)) === 0
            ? []
            : $ids;
    }

    public function confirmDelete($id)
    {
        $this->deleteId = $id;
        $this->dispatch('show-delete-confirmation');
    }

    #[On('deleteConfirmed')]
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
        return view('livewire.users-list', ['users' => $this->rows()]);
    }
}
