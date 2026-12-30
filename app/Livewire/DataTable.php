<?php

namespace App\Livewire;

use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

abstract class DataTable extends Component
{
  use WithPagination, WithoutUrlPagination;

  protected $paginationTheme = 'bootstrap';

  public string $search = '';

  public string $sortBy = 'created_at';


  public string $sortDirection = 'desc';

  public int $perPage = 10;


  abstract protected function query(): Builder;


  protected function allowedSortColumns(): array
  {
    return ['created_at'];
  }

  protected function searchableColumns(): array
  {
     return [];
  }

  public function updated($property): void
  {
    if (in_array($property, ['search', 'perPage'], true)) {
      $this->resetPage();
    }
  }

  public function setSortBy(string $column): void
  {
    if (!in_array($column, $this->allowedSortColumns(), true)) {
      return;
    }

    if ($this->sortBy === $column) {
      $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
      return;
    }

    $this->sortBy = $column;
    $this->sortDirection = 'asc';
  }

  #[Computed]
  public function rows()
  {
    $query = $this->query();
    $this->applySearch($query);
    $this->applySort($query);

    return $query->paginate($this->perPage);
  }

  protected function applySort(Builder $query): void
  {
    $query->orderBy($this->sortBy, $this->sortDirection);
  }

  protected function applySearch(Builder $query): void
  {
    $searchable = $this->searchableColumns();

    if (! $this->search || empty($searchable)) {
      return;
    }

    $query->where(function (Builder $subQuery) use ($searchable) {
      foreach ($searchable as $index => $column) {
        $method = $index === 0 ? 'where' : 'orWhere';
        $subQuery->{$method}($column, 'like', "%{$this->search}%");
      }
    });
  }
}
