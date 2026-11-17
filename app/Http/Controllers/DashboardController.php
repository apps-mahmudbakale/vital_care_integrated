<?php

namespace App\Http\Controllers;

use Jajo\NG;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        if (auth()->user()->hasRole('patient')) {
            return view('patient-dashboard');
        }

        $today = now()->toDateString();
        $thisMonth = now()->startOfMonth();

        // Radiologist-specific dashboard
        if (auth()->user()->hasRole('radiologist')) {
            $radiologistProfile = auth()->user()->radiologistProfile;

            $risStats = [
                'assigned'  => 0,
                'reported'  => 0,
                'pending'   => 0,
                'completed' => 0,
            ];

            if ($radiologistProfile) {
                $risStats['assigned']  = \App\Models\RisOrder::where('radiologist_profile_id', $radiologistProfile->id)->count();
                $risStats['reported']  = \App\Models\RisOrder::where('radiologist_profile_id', $radiologistProfile->id)->where('status', 'Reported')->count();
                $risStats['pending']   = \App\Models\RisOrder::where('radiologist_profile_id', $radiologistProfile->id)->whereNotIn('status', ['Reported', 'Completed'])->count();
                $risStats['completed'] = \App\Models\RisOrder::where('radiologist_profile_id', $radiologistProfile->id)->where('status', 'Completed')->count();

                $assignedOrders = \App\Models\RisOrder::with(['test', 'patient.user', 'report'])
                    ->where('radiologist_profile_id', $radiologistProfile->id)
                    ->latest()
                    ->limit(15)
                    ->get();
            } else {
                $assignedOrders = collect();
            }

            return view('radiologist-dashboard', compact('radiologistProfile', 'risStats', 'assignedOrders'));
        }

        $stats = [
            'patients_total'     => \App\Models\Patient::count(),
            'patients_today'     => \App\Models\Patient::whereDate('created_at', $today)->count(),
            'checkins_today'     => \App\Models\CheckIn::whereDate('created_at', $today)->count(),
            'admissions_active'  => \App\Models\Admission::where('status', 'admitted')->count(),
            'lab_pending'        => \App\Models\LabRequest::whereNull('specimen_received_at')->count(),
            'radiology_pending'  => \App\Models\RadiologyRequest::where('status', 'pending')->count(),
            'drug_pending'       => \App\Models\DrugRequest::where('status', 'pending')->count(),
            'drug_packaged'      => \App\Models\DrugRequest::where('status', 'packaged')->count(),
            'drug_done'          => \App\Models\DrugRequest::where('status', 'done')->count(),
            'revenue_today'      => \App\Models\Payment::whereDate('created_at', $today)->sum('paying_amount'),
            'revenue_month'      => \App\Models\Payment::where('created_at', '>=', $thisMonth)->sum('paying_amount'),
        ];

        // Recent check-ins
        // A patient can be registered in a different branch than the check-in, so
        // bypass the patient's branch scope when eager-loading it for display.
        $recentCheckins = \App\Models\CheckIn::with([
            'patient' => function ($query) {
                $query->withoutGlobalScope(\App\Models\Scopes\BranchScope::class)
                    ->with('user');
            },
        ])
            ->latest()
            ->limit(8)
            ->get();

        // Monthly revenue for chart (last 6 months)
        $monthlyRevenue = [];
        $monthLabels = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $monthLabels[] = $month->format('M');
            $monthlyRevenue[] = (float) \App\Models\Payment::whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)
                ->sum('paying_amount');
        }

        $activeBranch = \App\Models\Branch::find(session('active_branch_id'));

        return view('dashboard', compact('stats', 'recentCheckins', 'monthlyRevenue', 'monthLabels', 'activeBranch'));
    }

    public function getLga($state)
    {
        $ng = new NG();
        $Lgas = $ng->getLGA($state);

        return response()->json($Lgas);
    }
}

