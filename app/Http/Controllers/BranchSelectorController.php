<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class BranchSelectorController extends Controller
{
    public function show()
    {
        $branches = auth()->user()->branches()->active()->orderBy('name')->get();
        return view('branch-selector.index', compact('branches'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'branch_id' => 'required|integer',
        ]);

        $user = auth()->user();
        $branchId = (int) $request->branch_id;

        // Verify the branch is in the user's assignments
        if (!$user->branches()->where('branches.id', $branchId)->exists()) {
            abort(403, 'You are not assigned to this branch.');
        }

        session(['active_branch_id' => $branchId]);

        // Persist preference so it survives logout/login
        $user->update(['preferred_branch_id' => $branchId]);

        return redirect()->route('app.dashboard');
    }
}
