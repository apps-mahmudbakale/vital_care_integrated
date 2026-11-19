<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\Branch;
use App\Models\CashPoint;
use App\Models\CheckIn;
use App\Models\Clinic;
use App\Models\Diagnosis;
use App\Models\HmoPlan;
use App\Models\Icd10;
use App\Models\LabCategory;
use App\Models\LabRequest;
use App\Models\LabTest;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PharmacyStore;
use App\Models\RadiologistEarning;
use App\Models\RadiologistProfile;
use App\Models\RadiologyCategory;
use App\Models\RadiologyRequest;
use App\Models\RadiologyTest;
use App\Models\Specialty;
use App\Models\User;
use App\Models\VitalReference;
use App\Models\Ward;
use App\Services\Reports\ReportRegistry;
use App\Support\Reports\ReportFilter;
use ArielMejiaDev\LarapexCharts\Facades\LarapexChart;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function __construct(private ReportRegistry $reports) {}

    public function index(Request $request)
    {
        // The dashboard is "today by default", but accepts the same validated
        // date parameters as every other report so the numbers stay comparable.
        $filter = ReportFilter::fromRequest($request, Carbon::today(), Carbon::today()->endOfDay());

        return view('reports.index', [
            'quickStats' => $this->reports->get('dashboard')->run($filter),
            'filter' => $filter,
        ]);
    }

    public function general(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('general')->run($filter);

        $gender = $data['patients_by_gender']
            ->mapWithKeys(fn ($row) => [$row->gender ?: 'Not recorded' => (int) $row->count])
            ->all();
        $genderChart = LarapexChart::pieChart()
            ->setTitle('Patients by Gender')
            ->setLabels(array_keys($gender))
            ->setDataset(array_values($gender));

        $daily = $data['daily_check_ins'];
        $checkInsChart = LarapexChart::lineChart()
            ->setTitle('Daily Check-ins')
            ->addLine('Check-ins', $daily->pluck('count')->map(fn ($count) => (int) $count)->all())
            ->setXAxis($daily->pluck('date')->all());

        $tabs = [
            'visits' => 'Visits',
            'registrations' => 'Registrations',
            'diagnoses' => 'Diagnoses',
            'vitals' => 'Vitals',
            'admissions' => 'Admissions',
            'consultations' => 'Consultations',
        ];
        $tab = $this->resolveTab($request, $tabs, 'visits');
        $options = $this->dropdownOptions();

        return view('reports.general', array_merge($data, [
            'filter' => $filter,
            'start_date' => $filter->start,
            'end_date' => $filter->end,
            'branches' => $filter->isSuperAdmin() ? Branch::orderBy('name')->get() : collect(),
            'selected_branch_id' => $filter->branchId,
            'is_super_admin' => $filter->isSuperAdmin(),
            'genderChart' => $genderChart,
            'checkInsChart' => $checkInsChart,
            'rows' => $this->reports->get('general.'.$tab)->run($filter),
            'columns' => $this->detailColumns('general.'.$tab),
            'tabs' => $tabs,
            'tab' => $tab,
            'filterFields' => $this->generalFilterFields($tab, $options),
            'options' => $options,
        ]));
    }

    public function radiology(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('radiology')->run($filter);
        $options = $this->dropdownOptions();
        $statusChart = $this->statusChart($data['requests_by_status'], 'Requests by Status');

        return view('reports.radiology', array_merge($data, [
            'filter' => $filter,
            'start_date' => $filter->start,
            'end_date' => $filter->end,
            'branches' => $filter->isSuperAdmin() ? Branch::orderBy('name')->get() : collect(),
            'is_super_admin' => $filter->isSuperAdmin(),
            'statusChart' => $statusChart,
            'columns' => $this->detailColumns('radiology'),
            'filterFields' => $this->departmentFilterFields('radiology', $options),
            'options' => $options,
        ]));
    }

    public function laboratory(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('laboratory')->run($filter);
        $options = $this->dropdownOptions();
        $statusChart = $this->statusChart($data['requests_by_status'], 'Status Distribution');

        return view('reports.laboratory', array_merge($data, [
            'filter' => $filter,
            'start_date' => $filter->start,
            'end_date' => $filter->end,
            'branches' => $filter->isSuperAdmin() ? Branch::orderBy('name')->get() : collect(),
            'is_super_admin' => $filter->isSuperAdmin(),
            'statusChart' => $statusChart,
            'columns' => $this->detailColumns('laboratory'),
            'filterFields' => $this->departmentFilterFields('laboratory', $options),
            'options' => $options,
        ]));
    }

    public function pharmacy(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('pharmacy')->run($filter);
        $options = $this->dropdownOptions();
        $statusChart = $this->statusChart($data['requests_by_status'], 'Status Distribution');

        $tabs = [
            'requests' => 'Requests',
            'low_stock' => 'Low Stock',
            'expired' => 'Expired',
            'stock' => 'Stock by Store',
        ];
        $tab = $this->resolveTab($request, $tabs, 'requests');
        $reportKey = ['low_stock' => 'pharmacy.low_stock', 'expired' => 'pharmacy.expired', 'stock' => 'pharmacy.stock'][$tab] ?? 'pharmacy';

        return view('reports.pharmacy', array_merge($data, [
            'filter' => $filter,
            'start_date' => $filter->start,
            'end_date' => $filter->end,
            'branches' => $filter->isSuperAdmin() ? Branch::orderBy('name')->get() : collect(),
            'is_super_admin' => $filter->isSuperAdmin(),
            'statusChart' => $statusChart,
            'rows' => $tab === 'requests' ? $data['rows'] : $this->reports->get($reportKey)->run($filter),
            'columns' => $this->detailColumns($reportKey),
            'tabs' => $tabs,
            'tab' => $tab,
            'filterFields' => $tab === 'requests'
                ? $this->departmentFilterFields('pharmacy', $options)
                : $this->pharmacyStockFilterFields($options),
            'options' => $options,
            'isInventoryTab' => $tab !== 'requests',
        ]));
    }

    private function resolveTab(Request $request, array $tabs, string $default): string
    {
        $tab = (string) $request->input('tab', $default);

        return array_key_exists($tab, $tabs) ? $tab : $default;
    }

    private function statusChart($rows, string $title)
    {
        return LarapexChart::pieChart()
            ->setTitle($title)
            ->setLabels($rows->pluck('status')->map(fn ($status) => $status ?: 'Unknown')->all())
            ->setDataset($rows->pluck('count')->map(fn ($count) => (int) $count)->all());
    }

    /** @return array<string, mixed> */
    private function dropdownOptions(): array
    {
        $priorities = LabRequest::query()->whereNotNull('priority')->distinct()->orderBy('priority')->pluck('priority')
            ->merge(RadiologyRequest::query()->whereNotNull('priority')->distinct()->orderBy('priority')->pluck('priority'))
            ->unique()->values();

        return [
            'clinics' => Clinic::orderBy('name')->pluck('name', 'id')->all(),
            'specialties' => Specialty::orderBy('name')->pluck('name', 'id')->all(),
            'wards' => Ward::orderBy('name')->pluck('name', 'id')->all(),
            'plans' => HmoPlan::orderBy('name')->pluck('name', 'id')->all(),
            'vitalTypes' => VitalReference::orderBy('name')->pluck('name', 'id')->all(),
            'diagnoses' => Icd10::orderBy('name')->limit(200)->pluck('name', 'id')->all(),
            'stores' => PharmacyStore::orderBy('name')->pluck('name', 'id')->all(),
            'labTests' => LabTest::orderBy('name')->pluck('name', 'id')->all(),
            'labCategories' => LabCategory::orderBy('name')->pluck('name', 'id')->all(),
            'radiologyTests' => RadiologyTest::orderBy('name')->pluck('name', 'id')->all(),
            'radiologyCategories' => RadiologyCategory::orderBy('name')->pluck('name', 'id')->all(),
            'doctors' => User::orderBy('firstname')->limit(200)->get()
                ->mapWithKeys(fn ($user) => [$user->id => trim($user->firstname.' '.$user->lastname)])
                ->all(),
            'genders' => ['Male' => 'Male', 'Female' => 'Female'],
            'abnormal' => ['1' => 'Abnormal', '0' => 'Normal'],
            'visitStatuses' => CheckIn::query()->whereNotNull('status')->distinct()->orderBy('status')->pluck('status')
                ->mapWithKeys(fn ($status) => [$status => ucfirst(str_replace('_', ' ', $status))])->all(),
            'diagnosisStatuses' => Diagnosis::query()->whereNotNull('status')->distinct()->orderBy('status')->pluck('status')
                ->mapWithKeys(fn ($status) => [$status => ucfirst(str_replace('_', ' ', $status))])->all(),
            'admissionStatuses' => ['admitted' => 'Admitted', 'discharged' => 'Discharged'],
            'outcomes' => [
                'recovered' => 'Recovered',
                'referred' => 'Referred',
                'absconded' => 'Absconded',
                'died' => 'Died',
                'lama' => 'Left Against Medical Advice',
            ],
            'consultationStatuses' => [
                'pending' => 'Pending',
                'accepted' => 'Accepted',
                'in_progress' => 'In Progress',
                'completed' => 'Completed',
                'cancelled' => 'Cancelled',
            ],
            'labStatuses' => ['Pending' => 'Pending', 'Processing' => 'Processing', 'In Progress' => 'In Progress', 'Completed' => 'Completed'],
            'pharmacyStatuses' => [
                'pending' => 'Pending',
                'packaged' => 'Packaged',
                'partially_fulfilled' => 'Partially Fulfilled',
                'done' => 'Done',
                'cancelled' => 'Cancelled',
            ],
            'priorities' => $priorities->mapWithKeys(fn ($priority) => [$priority => $priority])->all(),
        ];
    }

    private function field(string $name, string $label, array $options): array
    {
        return ['name' => $name, 'label' => $label, 'options' => $options];
    }

    /** @return array<int, array<string, mixed>> */
    private function generalFilterFields(string $tab, array $options): array
    {
        return match ($tab) {
            'visits' => [
                $this->field('clinic_id', 'Clinic', $options['clinics']),
                $this->field('specialty_id', 'Specialty', $options['specialties']),
                $this->field('status', 'Status', $options['visitStatuses']),
            ],
            'registrations' => [
                $this->field('gender', 'Gender', $options['genders']),
                $this->field('plan_id', 'Plan', $options['plans']),
            ],
            'diagnoses' => [
                $this->field('diagnosis_id', 'Diagnosis', $options['diagnoses']),
                $this->field('gender', 'Gender', $options['genders']),
                $this->field('status', 'Status', $options['diagnosisStatuses']),
            ],
            'vitals' => [
                $this->field('vital_reference_id', 'Vital', $options['vitalTypes']),
                $this->field('gender', 'Gender', $options['genders']),
                $this->field('abnormal', 'Reading', $options['abnormal']),
            ],
            'admissions' => [
                $this->field('ward_id', 'Ward', $options['wards']),
                $this->field('status', 'Status', $options['admissionStatuses']),
                $this->field('outcome', 'Outcome', $options['outcomes']),
            ],
            'consultations' => [
                $this->field('specialty_id', 'Specialty', $options['specialties']),
                $this->field('doctor_id', 'Doctor', $options['doctors']),
                $this->field('status', 'Status', $options['consultationStatuses']),
            ],
            default => [],
        };
    }

    /** @return array<int, array<string, mixed>> */
    private function departmentFilterFields(string $department, array $options): array
    {
        if ($department === 'pharmacy') {
            return [
                $this->field('status', 'Status', $options['pharmacyStatuses']),
                $this->field('store_id', 'Store', $options['stores']),
                $this->field('plan_id', 'Plan', $options['plans']),
            ];
        }

        return [
            $this->field('category', 'Category', $department === 'laboratory' ? $options['labCategories'] : $options['radiologyCategories']),
            $this->field('test_id', 'Investigation', $department === 'laboratory' ? $options['labTests'] : $options['radiologyTests']),
            $this->field('status', 'Status', $options['labStatuses']),
            $this->field('priority', 'Priority', $options['priorities']),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function pharmacyStockFilterFields(array $options): array
    {
        return [$this->field('store_id', 'Store', $options['stores'])];
    }

    /** @return array<int, array<string, mixed>> */
    private function detailColumns(string $reportKey): array
    {
        return match ($reportKey) {
            'general.visits' => [
                ['label' => 'Date', 'key' => 'check_in_date', 'format' => 'date'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Hospital No', 'key' => 'hospital_no'],
                ['label' => 'Clinic', 'key' => 'clinic_name'],
                ['label' => 'Specialty', 'key' => 'specialty_name'],
                ['label' => 'Status', 'key' => 'status', 'format' => 'badge'],
            ],
            'general.registrations' => [
                ['label' => 'Registered', 'key' => 'created_at', 'format' => 'date'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Hospital No', 'key' => 'hospital_no'],
                ['label' => 'Gender', 'key' => 'gender'],
                ['label' => 'Plan', 'key' => 'plan_name'],
                ['label' => 'HMO', 'key' => 'hmo_name'],
                ['label' => 'Member No', 'key' => 'member_no'],
            ],
            'general.diagnoses' => [
                ['label' => 'Recorded', 'key' => 'created_at', 'format' => 'datetime'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Gender', 'key' => 'gender'],
                ['label' => 'Diagnosis', 'key' => 'diagnosis_name'],
                ['label' => 'Code', 'key' => 'icd_code'],
                ['label' => 'Status', 'key' => 'status', 'format' => 'badge'],
            ],
            'general.vitals' => [
                ['label' => 'Recorded', 'key' => 'created_at', 'format' => 'datetime'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Gender', 'key' => 'gender'],
                ['label' => 'Vital', 'key' => 'vital_name'],
                ['label' => 'Value', 'key' => 'value', 'suffixKey' => 'unit'],
                ['label' => 'Reference Range', 'key' => 'min_value', 'rangeTo' => 'max_value'],
                ['label' => 'Flag', 'key' => 'is_abnormal', 'format' => 'flag'],
            ],
            'general.admissions' => [
                ['label' => 'Admission No', 'key' => 'admission_no'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Ward', 'key' => 'ward_name'],
                ['label' => 'Consultant', 'format' => 'name', 'first' => 'consultant_firstname', 'last' => 'consultant_lastname'],
                ['label' => 'Admitted', 'key' => 'admitted_at', 'format' => 'datetime'],
                ['label' => 'Discharged', 'key' => 'discharged_at', 'format' => 'datetime'],
                ['label' => 'Status', 'key' => 'status', 'format' => 'badge'],
                ['label' => 'Outcome', 'key' => 'outcome', 'format' => 'badge'],
            ],
            'general.consultations' => [
                ['label' => 'Date', 'key' => 'consultation_at', 'format' => 'datetime'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Specialty', 'key' => 'specialty_name'],
                ['label' => 'Type', 'key' => 'consultation_type'],
                ['label' => 'Subject', 'key' => 'subject'],
                ['label' => 'Doctor', 'format' => 'name', 'first' => 'doctor_firstname', 'last' => 'doctor_lastname'],
                ['label' => 'Status', 'key' => 'status', 'format' => 'badge'],
            ],
            'laboratory', 'radiology' => [
                ['label' => 'Requested', 'key' => 'created_at', 'format' => 'datetime'],
                ['label' => 'Ref', 'key' => 'request_ref'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Investigation', 'key' => 'test_name'],
                ['label' => 'Category', 'key' => 'category_name'],
                ['label' => 'Priority', 'key' => 'priority', 'format' => 'badge'],
                ['label' => 'Status', 'key' => 'status', 'format' => 'badge'],
            ],
            'pharmacy' => [
                ['label' => 'Requested', 'key' => 'created_at', 'format' => 'datetime'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Drug', 'key' => 'drug_name'],
                ['label' => 'Qty', 'key' => 'quantity', 'format' => 'number', 'align' => 'right'],
                ['label' => 'Fulfilled', 'key' => 'fulfilled_quantity', 'format' => 'number', 'align' => 'right'],
                ['label' => 'Store', 'key' => 'store_name'],
                ['label' => 'Status', 'key' => 'status', 'format' => 'badge'],
            ],
            'pharmacy.low_stock' => [
                ['label' => 'Drug', 'key' => 'drug_name'],
                ['label' => 'Available', 'key' => 'available_stock', 'format' => 'number', 'align' => 'right'],
                ['label' => 'Threshold', 'key' => 'threshold', 'format' => 'number', 'align' => 'right'],
            ],
            'pharmacy.expired' => [
                ['label' => 'Drug', 'key' => 'drug_name'],
                ['label' => 'Batch', 'key' => 'batch_number'],
                ['label' => 'Store', 'key' => 'store_name'],
                ['label' => 'Quantity', 'key' => 'quantity', 'format' => 'number', 'align' => 'right'],
                ['label' => 'Expired On', 'key' => 'expiry_date', 'format' => 'date'],
            ],
            'pharmacy.stock' => [
                ['label' => 'Store', 'key' => 'store_name'],
                ['label' => 'Drug', 'key' => 'drug_name'],
                ['label' => 'Batch', 'key' => 'batch_number'],
                ['label' => 'Quantity', 'key' => 'quantity', 'format' => 'number', 'align' => 'right'],
                ['label' => 'Expiry', 'key' => 'expiry_date', 'format' => 'date'],
                ['label' => 'Value', 'key' => 'stock_value', 'format' => 'currency', 'align' => 'right'],
            ],
            default => [],
        };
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
