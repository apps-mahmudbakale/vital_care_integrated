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

        $stats = [
            'patients_total'     => \App\Models\Patient::count(),
            'patients_today'     => \App\Models\Patient::whereDate('created_at', $today)->count(),
            'checkins_today'     => \App\Models\CheckIn::whereDate('created_at', $today)->count(),
            'admissions_active'  => \App\Models\Admission::where('status', 'admitted')->count(),
            'lab_pending'        => \App\Models\LabRequest::whereNull('specimen_received_at')->count(),
            'radiology_pending'  => \App\Models\RadiologyRequest::where('status', 'pending')->count(),
            'drug_pending'       => \App\Models\DrugRequest::where('status', 'pending')->count(),
            'revenue_today'      => \App\Models\Payment::whereDate('created_at', $today)->sum('paying_amount'),
            'revenue_month'      => \App\Models\Payment::where('created_at', '>=', $thisMonth)->sum('paying_amount'),
        ];

        // Recent check-ins
        $recentCheckins = \App\Models\CheckIn::with('patient.user')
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

