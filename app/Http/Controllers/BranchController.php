<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:super-admin');
    }

    public function index()
    {
        $branches = Branch::orderBy('name')->get();
        return view('settings.branches.index', compact('branches'));
    }

    public function create()
    {
        return view('settings.branches.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'                   => 'required|string|max:255',
            'code'                   => 'required|string|max:50|unique:branches,code',
            'address'                => 'nullable|string',
            'phone'                  => 'nullable|string|max:50',
            'email'                  => 'nullable|email|max:255',
            'is_active'              => 'boolean',
            'hospital_number_prefix' => 'nullable|string|max:20|unique:branches,hospital_number_prefix',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        Branch::create($validated);

        return redirect()->route('app.settings.branches.index')
            ->with('success', 'Branch created successfully.');
    }

    public function edit(Branch $branch)
    {
        return view('settings.branches.edit', compact('branch'));
    }

    public function update(Request $request, Branch $branch)
    {
        $validated = $request->validate([
            'name'                   => 'required|string|max:255',
            'address'                => 'nullable|string',
            'phone'                  => 'nullable|string|max:50',
            'email'                  => 'nullable|email|max:255',
            'is_active'              => 'boolean',
            'hospital_number_prefix' => 'nullable|string|max:20|unique:branches,hospital_number_prefix,' . $branch->id,
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $branch->update($validated);

        return redirect()->route('app.settings.branches.index')
            ->with('success', 'Branch updated successfully.');
    }

    public function destroy(Branch $branch)
    {
        if ($branch->branchAwareRecordsExist()) {
            return back()->with('error', "Cannot delete branch \"{$branch->name}\" — it has associated records.");
        }

        $branch->delete();

        return redirect()->route('app.settings.branches.index')
            ->with('success', 'Branch deleted.');
    }
}
