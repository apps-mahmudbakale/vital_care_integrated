<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Payment;
use App\Models\RadiologistProfile;
use App\Models\RadiologistEarning;
use App\Models\Branch;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function index()
    {
        $branches = auth()->user()->hasRole('super-admin')
            ? \App\Models\Branch::orderBy('name')->get()
            : collect();
        return view('reports.index', compact('branches'));
    }

    public function radiologists(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth());

        $data = [
            'total_radiologists' => RadiologistProfile::where('is_active', true)->count(),
            'total_reports' => RadiologistEarning::whereBetween('created_at', [$startDate, $endDate])->count(),
            'total_earnings' => RadiologistEarning::whereBetween('created_at', [$startDate, $endDate])->sum('amount'),
            'paid_earnings' => RadiologistEarning::where('status', 'paid')
                ->whereBetween('created_at', [$startDate, $endDate])->sum('amount'),
            'pending_earnings' => RadiologistEarning::where('status', 'pending')
                ->whereBetween('created_at', [$startDate, $endDate])->sum('amount'),
            'radiologists_performance' => RadiologistProfile::with(['user', 'earnings' => function($query) use ($startDate, $endDate) {
                    $query->whereBetween('created_at', [$startDate, $endDate]);
                }])
                ->get()
                ->map(function ($radiologist) {
                    return [
                        'name' => $radiologist->user->firstname . ' ' . $radiologist->user->lastname,
                        'reports_count' => $radiologist->earnings->count(),
                        'total_earnings' => $radiologist->earnings->sum('amount'),
                        'paid_earnings' => $radiologist->earnings->where('status', 'paid')->sum('amount'),
                        'pending_earnings' => $radiologist->earnings->where('status', 'pending')->sum('amount'),
                    ];
                }),
            'earnings_by_status' => RadiologistEarning::selectRaw('status, COUNT(*) as count, SUM(amount) as total')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->groupBy('status')
                ->get(),
            'daily_reports' => RadiologistEarning::selectRaw('DATE(created_at) as date, COUNT(*) as count, SUM(amount) as total')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->groupBy('date')
                ->orderBy('date')
                ->get(),
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];

        return view('reports.radiologists', $data);
    }

}
