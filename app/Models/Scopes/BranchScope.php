<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class BranchScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        // Bypass for super-admin
        if (auth()->check() && auth()->user()->hasRole('super-admin')) {
            return;
        }

        $branchId = session('active_branch_id');

        if ($branchId) {
            $builder->where($model->getTable() . '.branch_id', $branchId);
        }
    }
}
