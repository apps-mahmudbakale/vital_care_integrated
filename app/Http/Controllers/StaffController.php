<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\StaffEducation;
use App\Models\StaffProfile;
use App\Models\StaffWorkExperience;
use App\Models\User;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function myProfile()
    {
        $staff = auth()->user()->staffProfile;

        if (!$staff) {
            return redirect()->route('app.dashboard')
                ->with('error', 'You do not have a staff profile yet. Contact HR.');
        }

        $staff->load(['user', 'department', 'workExperiences', 'educations']);
        return view('hr.staff.my-profile', compact('staff'));
    }

    public function updateMyProfile(Request $request)
    {
        $staff = auth()->user()->staffProfile;
        if (!$staff) abort(403);

        $request->validate([
            'phone'                    => 'nullable|string|max:20',
            'address'                  => 'nullable|string|max:255',
            'date_of_birth'            => 'nullable|date',
            'gender'                   => 'nullable|in:male,female,other',
            'state_of_origin'          => 'nullable|string|max:100',
            'next_of_kin_name'         => 'nullable|string|max:255',
            'next_of_kin_phone'        => 'nullable|string|max:20',
            'next_of_kin_relationship' => 'nullable|string|max:100',
            'bank_name'                => 'nullable|string|max:255',
            'account_number'           => 'nullable|string|max:30',
            'account_name'             => 'nullable|string|max:255',
        ]);

        $staff->update($request->only([
            'phone', 'address', 'date_of_birth', 'gender', 'state_of_origin',
            'next_of_kin_name', 'next_of_kin_phone', 'next_of_kin_relationship',
            'bank_name', 'account_number', 'account_name',
        ]));

        return back()->with('success', 'Profile updated successfully.');
    }

    public function storeMyExperience(Request $request)
    {
        $staff = auth()->user()->staffProfile;
        if (!$staff) abort(403);

        $request->validate([
            'company_name' => 'required|string|max:255',
            'job_title'    => 'required|string|max:255',
            'start_date'   => 'required|date',
            'end_date'     => 'nullable|date|after:start_date',
        ]);

        $staff->workExperiences()->create($request->only([
            'company_name', 'job_title', 'start_date', 'end_date', 'is_current', 'description',
        ]));

        return back()->with('success', 'Work experience added.');
    }

    public function storeMyEducation(Request $request)
    {
        $staff = auth()->user()->staffProfile;
        if (!$staff) abort(403);

        $request->validate([
            'institution' => 'required|string|max:255',
            'degree'      => 'required|string|max:255',
            'start_year'  => 'required|digits:4',
            'end_year'    => 'nullable|digits:4|gte:start_year',
        ]);

        $staff->educations()->create($request->only([
            'institution', 'degree', 'field_of_study', 'start_year', 'end_year', 'is_current',
        ]));

        return back()->with('success', 'Education record added.');
    }

    public function index(Request $request)
    {
        $query = StaffProfile::with(['user', 'department'])
            ->when($request->search, fn($q) => $q->whereHas('user', fn($u) =>
                $u->where('firstname', 'like', "%{$request->search}%")
                  ->orWhere('lastname', 'like', "%{$request->search}%")
            ))
            ->when($request->department_id, fn($q) => $q->where('department_id', $request->department_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest();

        $staff = $query->paginate(20)->withQueryString();
        $departments = Department::orderBy('name')->get();

        return view('hr.staff.index', compact('staff', 'departments'));
    }

    public function create()
    {
        $departments = Department::orderBy('name')->get();
        // Only users who don't already have a staff profile
        $users = User::whereDoesntHave('staffProfile')
            ->orderBy('firstname')
            ->get();
        return view('hr.staff.create', compact('departments', 'users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'user_id'         => 'required|exists:users,id|unique:staff_profiles,user_id',
            'job_title'       => 'nullable|string|max:255',
            'department_id'   => 'nullable|exists:departments,id',
            'employment_type' => 'required|in:full_time,part_time,contract,intern',
            'hire_date'       => 'nullable|date',
            'date_of_birth'   => 'nullable|date',
            'salary'          => 'nullable|numeric|min:0',
        ]);

        $staff = StaffProfile::create([
            'user_id'               => $request->user_id,
            'department_id'         => $request->department_id,
            'employee_id'           => $request->employee_id,
            'job_title'             => $request->job_title,
            'employment_type'       => $request->employment_type,
            'status'                => $request->status ?? 'active',
            'date_of_birth'         => $request->date_of_birth,
            'gender'                => $request->gender,
            'phone'                 => $request->phone,
            'address'               => $request->address,
            'state_of_origin'       => $request->state_of_origin,
            'nationality'           => $request->nationality ?? 'Nigerian',
            'next_of_kin_name'      => $request->next_of_kin_name,
            'next_of_kin_phone'     => $request->next_of_kin_phone,
            'next_of_kin_relationship' => $request->next_of_kin_relationship,
            'hire_date'             => $request->hire_date,
            'salary'                => $request->salary,
            'bank_name'             => $request->bank_name,
            'account_number'        => $request->account_number,
            'account_name'          => $request->account_name,
            'notes'                 => $request->notes,
        ]);

        return redirect()->route('app.hr.staff.show', $staff)->with('success', 'Staff profile created successfully.');
    }

    public function show(StaffProfile $staff)
    {
        $staff->load(['user', 'department', 'workExperiences', 'educations']);
        return view('hr.staff.show', compact('staff'));
    }

    public function edit(StaffProfile $staff)
    {
        $departments = Department::orderBy('name')->get();
        $managers = StaffProfile::with('user')
            ->where('id', '!=', $staff->id)
            ->get();
        return view('hr.staff.edit', compact('staff', 'departments', 'managers'));
    }

    public function update(Request $request, StaffProfile $staff)
    {
        $request->validate([
            'job_title'       => 'nullable|string|max:255',
            'department_id'   => 'nullable|exists:departments,id',
            'line_manager_id' => 'nullable|exists:staff_profiles,id',
            'employment_type' => 'required|in:full_time,part_time,contract,intern',
            'status'          => 'required|in:active,inactive,suspended,terminated',
            'hire_date'       => 'nullable|date',
            'date_of_birth'   => 'nullable|date',
            'salary'          => 'nullable|numeric|min:0',
        ]);

        $staff->update($request->only([
            'department_id', 'line_manager_id', 'employee_id', 'job_title', 'employment_type', 'status',
            'date_of_birth', 'gender', 'phone', 'address', 'state_of_origin', 'nationality',
            'next_of_kin_name', 'next_of_kin_phone', 'next_of_kin_relationship',
            'hire_date', 'salary', 'bank_name', 'account_number', 'account_name', 'notes',
        ]));

        $staff->user->update($request->only(['firstname', 'lastname', 'email', 'phone']));

        return redirect()->route('app.hr.staff.show', $staff)->with('success', 'Staff profile updated.');
    }

    public function destroy(StaffProfile $staff)
    {
        $staff->user->delete(); // cascades to staff_profile
        return redirect()->route('app.hr.staff.index')->with('success', 'Staff member removed.');
    }

    // Work Experience
    public function storeExperience(Request $request, StaffProfile $staff)
    {
        $request->validate([
            'company_name' => 'required|string|max:255',
            'job_title'    => 'required|string|max:255',
            'start_date'   => 'required|date',
            'end_date'     => 'nullable|date|after:start_date',
        ]);

        $staff->workExperiences()->create($request->only([
            'company_name', 'job_title', 'start_date', 'end_date', 'is_current', 'description',
        ]));

        return back()->with('success', 'Work experience added.');
    }

    public function destroyExperience(StaffWorkExperience $experience)
    {
        $staffId = $experience->staff_profile_id;
        $experience->delete();
        return back()->with('success', 'Work experience removed.');
    }

    // Education
    public function storeEducation(Request $request, StaffProfile $staff)
    {
        $request->validate([
            'institution'  => 'required|string|max:255',
            'degree'       => 'required|string|max:255',
            'start_year'   => 'required|digits:4',
            'end_year'     => 'nullable|digits:4|gte:start_year',
        ]);

        $staff->educations()->create($request->only([
            'institution', 'degree', 'field_of_study', 'start_year', 'end_year', 'is_current',
        ]));

        return back()->with('success', 'Education record added.');
    }

    public function destroyEducation(StaffEducation $education)
    {
        $education->delete();
        return back()->with('success', 'Education record removed.');
    }
}
