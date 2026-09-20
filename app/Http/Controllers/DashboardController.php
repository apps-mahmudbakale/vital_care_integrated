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

        // RIS-focused stats
        $stats = [
            // Orders
            'orders_total'     => \App\Models\RisOrder::count(),
            'orders_today'     => \App\Models\RisOrder::whereDate('created_at', $today)->count(),
            'orders_month'     => \App\Models\RisOrder::whereMonth('created_at', now()->month)
                                    ->whereYear('created_at', now()->year)->count(),

            // Workflow status
            'pending'          => \App\Models\RadiologyRequest::where('status', 'Pending')->count(),
            'assigned'         => \App\Models\RisOrder::where('status', 'Assigned')->count(),
            'reported'         => \App\Models\RisOrder::where('status', 'Reported')->count(),
            'completed'        => \App\Models\RisOrder::where('status', 'Completed')->count(),

            // Billing
            'revenue_today'    => \App\Models\Billing::whereDate('created_at', $today)->sum('amount') ?? 0,
            'revenue_month'    => \App\Models\Billing::whereBetween('created_at', [$thisMonth, now()])->sum('amount') ?? 0,
        ];

        // Orders by category (for donut chart) — join RisOrders → RadiologyTest → RadiologyCategory
        $ordersByCategory = \App\Models\RadiologyCategory::select('radiology_categories.name')
            ->selectRaw('COUNT(ris_orders.id) as orders_count')
            ->leftJoin('radiology_tests', 'radiology_tests.radiology_category_id', '=', 'radiology_categories.id')
            ->leftJoin('ris_orders', 'ris_orders.radiology_test_id', '=', 'radiology_tests.id')
            ->groupBy('radiology_categories.id', 'radiology_categories.name')
            ->get()
            ->map(fn($c) => ['name' => $c->name, 'count' => (int) $c->orders_count]);

        // Monthly RIS volume — last 6 months
        $monthLabels    = [];
        $monthlyOrders  = [];
        $monthlyRevenue = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $monthLabels[]   = $m->format('M Y');
            $monthlyOrders[] = \App\Models\RisOrder::whereMonth('created_at', $m->month)
                                ->whereYear('created_at', $m->year)->count();
            $monthlyRevenue[] = \App\Models\Billing::whereMonth('created_at', $m->month)
                                ->whereYear('created_at', $m->year)->sum('amount') ?? 0;
        }

        // Recent RIS orders
        $recentOrders = \App\Models\RisOrder::with(['test', 'patient', 'radiologistProfile.user'])
            ->latest()
            ->limit(10)
            ->get();

        return view('dashboard', compact(
            'stats', 'ordersByCategory', 'monthLabels',
            'monthlyOrders', 'monthlyRevenue', 'recentOrders'
        ));
    }

    public function getLga($state)
    {
        $ng = new NG();
        $Lgas = $ng->getLGA($state);

        return response()->json($Lgas);
    }
}

