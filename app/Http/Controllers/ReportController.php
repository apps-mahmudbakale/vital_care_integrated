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
use App\Models\CashPoint;
use App\Models\PaymentMethod;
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
            'outstanding_balance' => $scope(Billing::query())->unsettled()->sum('amount'),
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
            'pending_requests' => DrugRequest::where('status', 'pending')
                ->whereBetween('created_at', [$startDate, $endDate])->count(),
            'packaged_requests' => DrugRequest::where('status', 'packaged')
                ->whereBetween('created_at', [$startDate, $endDate])->count(),
            'done_requests' => DrugRequest::where('status', 'done')
                ->whereBetween('created_at', [$startDate, $endDate])->count(),
            'cancelled_requests' => DrugRequest::where('status', 'cancelled')
                ->whereBetween('created_at', [$startDate, $endDate])->count(),
            'dispensed_requests' => DrugRequest::where('status', 'dispensed')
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

        // Pharmacy inventory reports
        $pharmacyData = [
            'low_stock_drugs' => \App\Models\Drug::where('is_active', true)
                ->get()
                ->map(function ($drug) {
                    // Get unexpired stock at relevant location
                    $availableStock = \App\Models\DrugBatch::where('drug_id', $drug->id)
                        ->where('quantity', '>', 0)
                        ->where('expiry_date', '>', now())
                        ->sum('quantity');

                    $lowStock = $availableStock <= ($drug->threshold ?? 0) 
                        && $availableStock > 0;

                    return [
                        'drug_id' => $drug->id,
                        'drug_name' => $drug->name,
                        'available_stock' => (int) $availableStock,
                        'threshold' => $drug->threshold ?? 0,
                        'low_stock' => $lowStock,
                    ];
                })
                ->filter(fn ($drug) => $drug['low_stock'])
                ->values(),
            'expired_drugs' => \App\Models\DrugBatch::where('expiry_date', '<', now())
                ->with('drug', 'store')
                ->get(),
            'near_expiry_drugs' => \App\Models\DrugBatch::whereBetween('expiry_date', [now(), now()->addMonth()])
                ->with('drug', 'store')
                ->get(),
            'stock_by_store' => \App\Models\DrugBatch::with('drug', 'store')
                ->where('quantity', '>', 0)
                ->get()
                ->groupBy('store_id')
                ->map(function ($groups) {
                    return [
                        'store' => $groups->first()->store?->name ?? 'Unknown',
                        'total_stock' => $groups->sum('quantity'),
                        'total_value' => $groups->sum(function ($b) {
                            return $b->quantity * ($b->drug?->price ?? 0);
                        }),
                    ];
                }),
            'dispensing_activities' => DrugRequest::whereBetween('created_at', [$startDate, $endDate])
                ->whereIn('status', ['done', 'packaged'])
                ->get()
                ->groupBy('generic_id')
                ->map(function ($group) {
                    return [
                        'drug_name' => $group->first()->generic?->name ?? 'Unknown',
                        'total_dispensed' => $group->sum('quantity'),
                        'dispense_count' => $group->count(),
                    ];
                }),
        ];

        $data['pharmacy_inventory'] = $pharmacyData;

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
            'outstanding_balance' => Billing::query()->unsettled()->sum('amount'),
            'paid_billings' => Billing::where('status', Billing::STATUS_PAID)
                ->whereBetween('created_at', [$startDate, $endDate])->sum('amount'),
            'unpaid_billings' => Billing::query()->unsettled()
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
        $startDate       = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate         = $request->input('end_date',   Carbon::now()->endOfMonth()->toDateString());
        $cashpointId     = $request->input('cashpoint_id');
        $paymentMethodId = $request->input('payment_method_id');
        $branchId        = $request->input('branch_id');
        $service         = $request->input('service');
        $isSuperAdmin    = auth()->user()->hasRole('super-admin');

        // Validate date order
        if ($startDate > $endDate) {
            return back()
                ->withErrors(['date_range' => 'Start date must be before or equal to end date.'])
                ->withInput();
        }

        // Base query — join billings for branch scoping
        $base = Payment::query()
            ->join('billings', 'payments.billing_id', '=', 'billings.id')
            ->whereBetween('payments.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);

        // Branch scoping
        if (!$isSuperAdmin) {
            $base->where('billings.branch_id', session('active_branch_id'));
        } elseif ($branchId) {
            $base->where('billings.branch_id', $branchId);
        }

        // Optional filters
        if ($cashpointId) $base->where('payments.cashpoint_id', $cashpointId);
        if ($service) $base->where('billings.service', 'LIKE', $service . '%');
        if ($paymentMethodId) {
            // payment_method column stores either a name string or a PaymentMethod id
            $pm = PaymentMethod::find($paymentMethodId);
            if ($pm) {
                $base->where(function ($q) use ($paymentMethodId, $pm) {
                    $q->where('payments.payment_method', $pm->name)
                      ->orWhere('payments.payment_method', (string) $paymentMethodId);
                });
            }
        }

        // Aggregations
        $totalRevenue = (clone $base)->sum('payments.paying_amount');

        $dailyRevenue = (clone $base)
            ->selectRaw('DATE(payments.created_at) as date, SUM(payments.paying_amount) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Pre-load payment methods for name resolution
        $allPaymentMethods = PaymentMethod::pluck('name', 'id');

        $revenueByMethod = (clone $base)
            ->selectRaw('payments.payment_method, SUM(payments.paying_amount) as total, COUNT(*) as count')
            ->groupBy('payments.payment_method')
            ->get()
            ->map(function ($row) use ($allPaymentMethods) {
                // payment_method may be a name or a numeric ID string
                $name = is_numeric($row->payment_method)
                    ? ($allPaymentMethods[$row->payment_method] ?? $row->payment_method)
                    : ($row->payment_method ?? 'Unknown');
                $row->method_name = $name;
                return $row;
            });

        $revenueByCashpoint = (clone $base)
            ->selectRaw('payments.cashpoint_id, SUM(payments.paying_amount) as total, COUNT(*) as count')
            ->groupBy('payments.cashpoint_id')
            ->get();

        $revenueByService = (clone $base)
            ->selectRaw('billings.service, SUM(payments.paying_amount) as total, COUNT(*) as count')
            ->groupBy('billings.service')
            ->get();

        // Dropdown data
        $cashPoints     = CashPoint::orderBy('name')->get();
        $paymentMethods = PaymentMethod::orderBy('name')->get();
        $branches       = $isSuperAdmin ? Branch::orderBy('name')->get() : collect();
        $services = [
            'consultations' => 'Consultations',
            'laboratory'    => 'Laboratory',
            'radiology'     => 'Radiology',
            'procedures'    => 'Procedures',
            'pharmacy'      => 'Pharmacy',
            'consumable'    => 'Consumables',
            'Bed Fee'       => 'Bed Fees',
            'Antenatal Package' => 'Antenatal Packages',
        ];

        return view('reports.revenue', [
            'total_revenue'        => $totalRevenue,
            'daily_revenue'        => $dailyRevenue,
            'revenue_by_method'    => $revenueByMethod,
            'revenue_by_cashpoint' => $revenueByCashpoint,
            'revenue_by_service'   => $revenueByService,
            'cash_points'          => $cashPoints,
            'payment_methods'      => $paymentMethods,
            'branches'             => $branches,
            'services'             => $services,
            'is_super_admin'       => $isSuperAdmin,
            'start_date'           => $startDate,
            'end_date'             => $endDate,
            'cashpoint_id'         => $cashpointId,
            'payment_method_id'    => $paymentMethodId,
            'branch_id'            => $branchId,
            'service'              => $service,
        ]);
    }

    public function cashpointRevenue(Request $request)
    {
        $startDate   = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate     = $request->input('end_date',   Carbon::now()->endOfMonth()->toDateString());
        $cashpointId = $request->input('cashpoint_id');
        $isSuperAdmin = auth()->user()->hasRole('super-admin');

        $cashPoints = CashPoint::orderBy('name')->get();

        $base = Payment::query()
            ->join('billings', 'payments.billing_id', '=', 'billings.id')
            ->whereBetween('payments.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);

        if (!$isSuperAdmin) {
            $base->where('billings.branch_id', session('active_branch_id'));
        }

        if ($cashpointId) {
            $base->where('payments.cashpoint_id', $cashpointId);
        }

        $allPaymentMethods = PaymentMethod::pluck('name', 'id');

        // Revenue per cash point
        $revenueByCashpoint = (clone $base)
            ->selectRaw('payments.cashpoint_id, SUM(payments.paying_amount) as total, COUNT(*) as count')
            ->groupBy('payments.cashpoint_id')
            ->get()
            ->map(function ($row) use ($cashPoints) {
                $row->cashpoint_name = optional($cashPoints->firstWhere('id', $row->cashpoint_id))->name ?? 'Unknown';
                return $row;
            });

        // Daily breakdown per cash point
        $dailyByCashpoint = (clone $base)
            ->selectRaw('payments.cashpoint_id, DATE(payments.created_at) as date, SUM(payments.paying_amount) as total, COUNT(*) as count')
            ->groupBy('payments.cashpoint_id', 'date')
            ->orderBy('date')
            ->get()
            ->map(function ($row) use ($cashPoints) {
                $row->cashpoint_name = optional($cashPoints->firstWhere('id', $row->cashpoint_id))->name ?? 'Unknown';
                return $row;
            });

        // Payment method breakdown per cash point
        $methodByCashpoint = (clone $base)
            ->selectRaw('payments.cashpoint_id, payments.payment_method, SUM(payments.paying_amount) as total, COUNT(*) as count')
            ->groupBy('payments.cashpoint_id', 'payments.payment_method')
            ->get()
            ->map(function ($row) use ($cashPoints, $allPaymentMethods) {
                $row->cashpoint_name = optional($cashPoints->firstWhere('id', $row->cashpoint_id))->name ?? 'Unknown';
                $row->method_name = is_numeric($row->payment_method)
                    ? ($allPaymentMethods[$row->payment_method] ?? $row->payment_method)
                    : ($row->payment_method ?? 'Unknown');
                return $row;
            });

        $totalRevenue = (clone $base)->sum('payments.paying_amount');

        return view('reports.cashpoint-revenue', [
            'cash_points'          => $cashPoints,
            'revenue_by_cashpoint' => $revenueByCashpoint,
            'daily_by_cashpoint'   => $dailyByCashpoint,
            'method_by_cashpoint'  => $methodByCashpoint,
            'total_revenue'        => $totalRevenue,
            'start_date'           => $startDate,
            'end_date'             => $endDate,
            'cashpoint_id'         => $cashpointId,
            'is_super_admin'       => $isSuperAdmin,
        ]);
    }

    public function exportRevenue(Request $request)
    {
        $startDate       = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate         = $request->input('end_date',   Carbon::now()->endOfMonth()->toDateString());
        $cashpointId     = $request->input('cashpoint_id');
        $paymentMethodId = $request->input('payment_method_id');
        $branchId        = $request->input('branch_id');
        $service         = $request->input('service');
        $isSuperAdmin    = auth()->user()->hasRole('super-admin');

        $base = Payment::query()
            ->join('billings', 'payments.billing_id', '=', 'billings.id')
            ->whereBetween('payments.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);

        if (!$isSuperAdmin) {
            $base->where('billings.branch_id', session('active_branch_id'));
        } elseif ($branchId) {
            $base->where('billings.branch_id', $branchId);
        }

        if ($cashpointId) $base->where('payments.cashpoint_id', $cashpointId);
        if ($service)     $base->where('billings.service', 'LIKE', $service . '%');
        if ($paymentMethodId) {
            $pm = PaymentMethod::find($paymentMethodId);
            if ($pm) {
                $base->where(function ($q) use ($paymentMethodId, $pm) {
                    $q->where('payments.payment_method', $pm->name)
                      ->orWhere('payments.payment_method', (string) $paymentMethodId);
                });
            }
        }

        $allPaymentMethods = PaymentMethod::pluck('name', 'id');
        $cashPoints        = CashPoint::pluck('name', 'id');

        $rows = (clone $base)
            ->selectRaw('payments.bill_ref, payments.paying_amount, payments.payment_method, payments.cashpoint_id, payments.created_at, billings.service')
            ->orderBy('payments.created_at')
            ->get();

        $filename = 'revenue_' . $startDate . '_to_' . $endDate . '.csv';
        $headers  = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($rows, $allPaymentMethods, $cashPoints) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Bill Ref', 'Service', 'Cash Point', 'Payment Method', 'Amount (₦)']);
            foreach ($rows as $row) {
                $method = is_numeric($row->payment_method)
                    ? ($allPaymentMethods[$row->payment_method] ?? $row->payment_method)
                    : ($row->payment_method ?? 'Unknown');
                fputcsv($handle, [
                    Carbon::parse($row->created_at)->format('d/m/Y H:i'),
                    $row->bill_ref,
                    $row->service ?? '',
                    $cashPoints[$row->cashpoint_id] ?? 'Unknown',
                    $method,
                    number_format($row->paying_amount, 2),
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportCashierEndOfDay(Request $request)
    {
        $date        = $request->input('date', Carbon::now()->toDateString());
        $cashpointId = $request->input('cashpoint_id');
        $userId      = $request->input('user_id');
        $isSuperAdmin = auth()->user()->hasRole('super-admin');

        $allPaymentMethods = PaymentMethod::pluck('name', 'id');
        $cashPoints        = CashPoint::pluck('name', 'id');

        $base = Payment::query()
            ->join('billings', 'payments.billing_id', '=', 'billings.id')
            ->join('users', 'payments.user_id', '=', 'users.id')
            ->whereBetween('payments.created_at', [$date . ' 00:00:00', $date . ' 23:59:59']);

        if (!$isSuperAdmin) {
            $base->where('billings.branch_id', session('active_branch_id'));
        }

        if ($cashpointId) $base->where('payments.cashpoint_id', $cashpointId);
        if ($userId)      $base->where('payments.user_id', $userId);

        $rows = (clone $base)
            ->selectRaw('payments.bill_ref, payments.paying_amount, payments.payment_method, payments.cashpoint_id, payments.created_at, billings.service, users.firstname, users.lastname')
            ->orderBy('payments.created_at')
            ->get();

        $filename = 'cashier_end_of_day_' . $date . '.csv';
        $headers  = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($rows, $allPaymentMethods, $cashPoints) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Time', 'Bill Ref', 'Service', 'Cashier', 'Cash Point', 'Payment Method', 'Amount (₦)']);
            foreach ($rows as $row) {
                $method = is_numeric($row->payment_method)
                    ? ($allPaymentMethods[$row->payment_method] ?? $row->payment_method)
                    : ($row->payment_method ?? 'Unknown');
                fputcsv($handle, [
                    Carbon::parse($row->created_at)->format('d/m/Y H:i'),
                    $row->bill_ref,
                    $row->service ?? '',
                    $row->firstname . ' ' . $row->lastname,
                    $cashPoints[$row->cashpoint_id] ?? 'Unknown',
                    $method,
                    number_format($row->paying_amount, 2),
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function cashierEndOfDay(Request $request)
    {
        $date        = $request->input('date', Carbon::now()->toDateString());
        $cashpointId = $request->input('cashpoint_id');
        $userId      = $request->input('user_id');
        $isSuperAdmin = auth()->user()->hasRole('super-admin');

        $cashPoints = CashPoint::orderBy('name')->get();
        $allPaymentMethods = PaymentMethod::pluck('name', 'id');

        $base = Payment::query()
            ->join('billings', 'payments.billing_id', '=', 'billings.id')
            ->join('users', 'payments.user_id', '=', 'users.id')
            ->whereBetween('payments.created_at', [$date . ' 00:00:00', $date . ' 23:59:59']);

        if (!$isSuperAdmin) {
            $base->where('billings.branch_id', session('active_branch_id'));
        }

        if ($cashpointId) $base->where('payments.cashpoint_id', $cashpointId);
        if ($userId)      $base->where('payments.user_id', $userId);

        // Summary per cashier (user)
        $cashierSummary = (clone $base)
            ->selectRaw('payments.user_id, users.firstname, users.lastname, payments.cashpoint_id, SUM(payments.paying_amount) as total, COUNT(*) as count')
            ->groupBy('payments.user_id', 'users.firstname', 'users.lastname', 'payments.cashpoint_id')
            ->get()
            ->map(function ($row) use ($cashPoints) {
                $row->cashpoint_name = optional($cashPoints->firstWhere('id', $row->cashpoint_id))->name ?? 'Unknown';
                return $row;
            });

        // Detailed transactions
        $transactions = (clone $base)
            ->selectRaw('payments.id, payments.bill_ref, payments.paying_amount, payments.payment_method, payments.cashpoint_id, payments.created_at, payments.user_id, users.firstname, users.lastname, billings.service')
            ->orderBy('payments.created_at')
            ->get()
            ->map(function ($row) use ($cashPoints, $allPaymentMethods) {
                $row->cashpoint_name = optional($cashPoints->firstWhere('id', $row->cashpoint_id))->name ?? 'Unknown';
                $row->method_name = is_numeric($row->payment_method)
                    ? ($allPaymentMethods[$row->payment_method] ?? $row->payment_method)
                    : ($row->payment_method ?? 'Unknown');
                return $row;
            });

        // Payment method breakdown
        $methodBreakdown = (clone $base)
            ->selectRaw('payments.payment_method, SUM(payments.paying_amount) as total, COUNT(*) as count')
            ->groupBy('payments.payment_method')
            ->get()
            ->map(function ($row) use ($allPaymentMethods) {
                $row->method_name = is_numeric($row->payment_method)
                    ? ($allPaymentMethods[$row->payment_method] ?? $row->payment_method)
                    : ($row->payment_method ?? 'Unknown');
                return $row;
            });

        // Cashier list for filter dropdown — all users
        $cashiers = \App\Models\User::orderBy('firstname')->get();

        $totalRevenue = (clone $base)->sum('payments.paying_amount');

        return view('reports.cashier-end-of-day', [
            'cash_points'      => $cashPoints,
            'cashier_summary'  => $cashierSummary,
            'transactions'     => $transactions,
            'method_breakdown' => $methodBreakdown,
            'total_revenue'    => $totalRevenue,
            'cashiers'         => $cashiers,
            'date'             => $date,
            'cashpoint_id'     => $cashpointId,
            'user_id'          => $userId,
            'is_super_admin'   => $isSuperAdmin,
        ]);
    }
}
