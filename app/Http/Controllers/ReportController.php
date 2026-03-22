<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\RadiologyRequest;
use App\Models\LabRequest;
use App\Models\DrugRequest;
use App\Models\Billing;
use App\Models\Payment;
use App\Models\CheckIn;
use App\Models\RadiologistProfile;
use App\Models\RadiologistEarning;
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

    public function general(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth());
        $branchId = $request->input('branch_id');
        $isSuperAdmin = auth()->user()->hasRole('super-admin');

        $scope = function ($model) use ($branchId, $isSuperAdmin) {
            if ($isSuperAdmin && $branchId) {
                return $model->withoutGlobalScopes()->where('branch_id', $branchId);
            }
            return $model;
        };

        $data = [
            'total_patients' => $scope(Patient::query())->whereBetween('created_at', [$startDate, $endDate])->count(),
            'total_check_ins' => $scope(CheckIn::query())->whereBetween('check_in_date', [$startDate, $endDate])->count(),
            'total_revenue' => Payment::whereBetween('created_at', [$startDate, $endDate])->sum('paying_amount'),
            'total_billings' => $scope(Billing::query())->whereBetween('created_at', [$startDate, $endDate])->sum('amount'),
            'outstanding_balance' => $scope(Billing::query())->where('status', 0)->sum('amount'),
            'patients_by_gender' => $scope(Patient::query())->selectRaw('gender, COUNT(*) as count')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->groupBy('gender')
                ->get(),
            'daily_check_ins' => $scope(CheckIn::query())->selectRaw('DATE(check_in_date) as date, COUNT(*) as count')
                ->whereBetween('check_in_date', [$startDate, $endDate])
                ->groupBy('date')
                ->orderBy('date')
                ->get(),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'branches' => $isSuperAdmin ? \App\Models\Branch::orderBy('name')->get() : collect(),
            'selected_branch_id' => $branchId,
        ];

        return view('reports.general', $data);
    }

    public function radiology(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth());

        $data = [
            'total_requests' => RadiologyRequest::whereBetween('created_at', [$startDate, $endDate])->count(),
            'completed_requests' => RadiologyRequest::where('status', 'Completed')
                ->whereBetween('created_at', [$startDate, $endDate])->count(),
            'pending_requests' => RadiologyRequest::where('status', 'Pending')
                ->whereBetween('created_at', [$startDate, $endDate])->count(),
            'requests_by_test' => RadiologyRequest::with('test')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->get()
                ->groupBy('radiology_test_id')
                ->map(function ($group) {
                    return [
                        'test_name' => $group->first()->test->name ?? 'Unknown',
                        'count' => $group->count()
                    ];
                }),
            'requests_by_priority' => RadiologyRequest::selectRaw('priority, COUNT(*) as count')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->groupBy('priority')
                ->get(),
            'requests_by_status' => RadiologyRequest::selectRaw('status, COUNT(*) as count')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->groupBy('status')
                ->get(),
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];

        return view('reports.radiology', $data);
    }

    public function laboratory(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth());

        $data = [
            'total_requests' => LabRequest::whereBetween('created_at', [$startDate, $endDate])->count(),
            'completed_requests' => LabRequest::where('status', 'Completed')
                ->whereBetween('created_at', [$startDate, $endDate])->count(),
            'pending_requests' => LabRequest::where('status', 'Pending')
                ->whereBetween('created_at', [$startDate, $endDate])->count(),
            'requests_by_test' => LabRequest::with('test')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->get()
                ->groupBy('test_id')
                ->map(function ($group) {
                    return [
                        'test_name' => $group->first()->test->name ?? 'Unknown',
                        'count' => $group->count()
                    ];
                }),
            'requests_by_priority' => LabRequest::selectRaw('priority, COUNT(*) as count')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->groupBy('priority')
                ->get(),
            'requests_by_status' => LabRequest::selectRaw('status, COUNT(*) as count')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->groupBy('status')
                ->get(),
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];

        return view('reports.laboratory', $data);
    }

    public function pharmacy(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth());

        $data = [
            'total_requests' => DrugRequest::whereBetween('created_at', [$startDate, $endDate])->count(),
            'dispensed_requests' => DrugRequest::where('status', 'dispensed')
                ->whereBetween('created_at', [$startDate, $endDate])->count(),
            'pending_requests' => DrugRequest::where('status', 'pending')
                ->whereBetween('created_at', [$startDate, $endDate])->count(),
            'total_quantity' => DrugRequest::whereBetween('created_at', [$startDate, $endDate])->sum('quantity'),
            'requests_by_drug' => DrugRequest::with('generic')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->get()
                ->groupBy('generic_id')
                ->map(function ($group) {
                    return [
                        'drug_name' => $group->first()->generic->name ?? 'Unknown',
                        'count' => $group->count(),
                        'total_quantity' => $group->sum('quantity')
                    ];
                }),
            'requests_by_status' => DrugRequest::selectRaw('status, COUNT(*) as count')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->groupBy('status')
                ->get(),
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];

        return view('reports.pharmacy', $data);
    }

    public function billing(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth());

        // Pre-load all payment methods for lookup
        $paymentMethods = \App\Models\PaymentMethod::pluck('name', 'id');

        // Payments by method — handles both payment_method_id and legacy payment_method (stores ID)
        $paymentsByMethod = Payment::with('paymentMethod')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get()
            ->groupBy(function ($payment) use ($paymentMethods) {
                // Try relationship first, then fall back to payment_method column as ID lookup
                return $payment->paymentMethod?->name
                    ?? $paymentMethods[$payment->payment_method] 
                    ?? $payment->payment_method 
                    ?? 'Unknown';
            })
            ->map(function ($group, $method) {
                return [
                    'method' => $method,
                    'total' => $group->sum('paying_amount'),
                    'count' => $group->count(),
                ];
            })
            ->values();

        $data = [
            'total_billings' => Billing::whereBetween('created_at', [$startDate, $endDate])->sum('amount'),
            'total_payments' => Payment::whereBetween('created_at', [$startDate, $endDate])->sum('paying_amount'),
            'outstanding_balance' => Billing::where('status', 0)->sum('amount'),
            'paid_billings' => Billing::where('status', 1)
                ->whereBetween('created_at', [$startDate, $endDate])->sum('amount'),
            'unpaid_billings' => Billing::where('status', 0)
                ->whereBetween('created_at', [$startDate, $endDate])->sum('amount'),
            'billings_by_service' => Billing::selectRaw('service, SUM(amount) as total, COUNT(*) as count')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->groupBy('service')
                ->get(),
            'payments_by_method' => $paymentsByMethod,
            'daily_revenue' => Payment::selectRaw('DATE(created_at) as date, SUM(paying_amount) as total')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->groupBy('date')
                ->orderBy('date')
                ->get(),
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];

        return view('reports.billing', $data);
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

    public function revenue(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth());

        // Daily revenue
        $dailyRevenue = Payment::selectRaw('DATE(created_at) as date, SUM(paying_amount) as total')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Revenue by payment method — resolve IDs to names
        $paymentMethodNames = \App\Models\PaymentMethod::pluck('name', 'id');
        $revenueByMethod = Payment::whereBetween('created_at', [$startDate, $endDate])
            ->get()
            ->groupBy(function ($p) use ($paymentMethodNames) {
                return $paymentMethodNames[$p->payment_method_id ?? $p->payment_method] 
                    ?? $p->payment_method 
                    ?? 'Unknown';
            })
            ->map(function ($group, $method) {
                return (object)[
                    'payment_method' => $method,
                    'total' => $group->sum('paying_amount'),
                    'count' => $group->count(),
                ];
            })
            ->values();

        // Revenue by service type
        $revenueByService = Billing::selectRaw('service, SUM(amount) as total, COUNT(*) as count')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('service')
            ->get();

        // Monthly revenue comparison
        $monthlyRevenue = Payment::selectRaw('MONTH(created_at) as month, YEAR(created_at) as year, SUM(paying_amount) as total')
            ->whereYear('created_at', Carbon::now()->year)
            ->groupBy('year', 'month')
            ->orderBy('month')
            ->get();

        // Outstanding vs Paid
        $outstandingBalance = Billing::where('status', 0)->sum('amount');
        $paidAmount = Payment::whereBetween('created_at', [$startDate, $endDate])->sum('paying_amount');

        $data = [
            'total_revenue' => Payment::whereBetween('created_at', [$startDate, $endDate])->sum('paying_amount'),
            'total_billings' => Billing::whereBetween('created_at', [$startDate, $endDate])->sum('amount'),
            'outstanding_balance' => $outstandingBalance,
            'paid_amount' => $paidAmount,
            'daily_revenue' => $dailyRevenue,
            'revenue_by_method' => $revenueByMethod,
            'revenue_by_service' => $revenueByService,
            'monthly_revenue' => $monthlyRevenue,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];

        return view('reports.revenue', $data);
    }
}
