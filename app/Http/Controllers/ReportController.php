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
use App\Exports\Reports\ReportExport;
use App\Services\BranchSettingsService;
use App\Services\Reports\ReportRegistry;
use App\Support\Reports\ReportFilter;
use ArielMejiaDev\LarapexCharts\Facades\LarapexChart;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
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
            'reportKey' => $reportKey,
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
            'billing' => [
                ['label' => 'Date', 'key' => 'created_at', 'format' => 'datetime'],
                ['label' => 'Ref', 'key' => 'bill_ref'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Service', 'key' => 'service'],
                ['label' => 'Amount', 'key' => 'amount', 'format' => 'currency', 'align' => 'right'],
                ['label' => 'Payable', 'key' => 'payable_amount', 'format' => 'currency', 'align' => 'right'],
                ['label' => 'Status', 'key' => 'status', 'format' => 'badge'],
                ['label' => 'Branch', 'key' => 'branch_name'],
            ],
            'revenue', 'cashpoint-revenue' => [
                ['label' => 'Date', 'key' => 'created_at', 'format' => 'datetime'],
                ['label' => 'Ref', 'key' => 'bill_ref'],
                ['label' => 'Service', 'key' => 'service'],
                ['label' => 'Cash Point', 'key' => 'cashpoint_name'],
                ['label' => 'Method', 'key' => 'method_name'],
                ['label' => 'Amount', 'key' => 'paying_amount', 'format' => 'currency', 'align' => 'right'],
                ['label' => 'Branch', 'key' => 'branch_name'],
            ],
            'cashier-end-of-day' => [
                ['label' => 'Time', 'key' => 'created_at', 'format' => 'time'],
                ['label' => 'Ref', 'key' => 'bill_ref'],
                ['label' => 'Service', 'key' => 'service'],
                ['label' => 'Cashier', 'format' => 'name'],
                ['label' => 'Cash Point', 'key' => 'cashpoint_name'],
                ['label' => 'Method', 'key' => 'method_name'],
                ['label' => 'Amount', 'key' => 'paying_amount', 'format' => 'currency', 'align' => 'right'],
                ['label' => 'Branch', 'key' => 'branch_name'],
            ],
            'billing.cancelled' => [
                ['label' => 'Cancelled', 'key' => 'cancelled_at', 'format' => 'datetime'],
                ['label' => 'Ref', 'key' => 'bill_ref'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Service', 'key' => 'service'],
                ['label' => 'Amount', 'key' => 'amount', 'format' => 'currency', 'align' => 'right'],
                ['label' => 'Written Off', 'key' => 'written_off_amount', 'format' => 'currency', 'align' => 'right'],
                ['label' => 'Reason', 'key' => 'cancelled_reason'],
                ['label' => 'Status', 'key' => 'status', 'format' => 'badge'],
                ['label' => 'Branch', 'key' => 'branch_name'],
            ],
            'billing.enrollees' => [
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Hospital No', 'key' => 'hospital_no'],
                ['label' => 'Member No', 'key' => 'member_no'],
                ['label' => 'Plan', 'key' => 'plan_name'],
                ['label' => 'HMO', 'key' => 'hmo_name'],
                ['label' => 'Dependent', 'key' => 'dependent', 'format' => 'badge'],
                ['label' => 'Valid From', 'key' => 'plan_valid_from', 'format' => 'date'],
                ['label' => 'Valid To', 'key' => 'plan_valid_to', 'format' => 'date'],
                ['label' => 'Branch', 'key' => 'branch_name'],
            ],
            default => [],
        };
    }

    /**
     * Every report that can be downloaded as a workbook. Keeping the list here
     * (rather than in the route file) means adding a detail report only needs
     * its registry definition and detailColumns() entry.
     *
     * @return array<int, string>
     */
    private function exportableReports(): array
    {
        return [
            'general.visits',
            'general.registrations',
            'general.diagnoses',
            'general.vitals',
            'general.admissions',
            'general.consultations',
            'laboratory',
            'radiology',
            'pharmacy',
            'pharmacy.low_stock',
            'pharmacy.expired',
            'pharmacy.stock',
            'billing',
            'revenue',
            'cashpoint-revenue',
            'cashier-end-of-day',
            'billing.cancelled',
            'billing.enrollees',
        ];
    }

    public function billing(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('billing')->run($filter);

        return view('reports.billing', array_merge($data, $this->financialContext($filter), [
            'columns' => $this->detailColumns('billing'),
            'filterFields' => [
                $this->field('status', 'Status', $this->billingStatusOptions()),
                $this->field('service', 'Service', $this->serviceOptions()),
            ],
            'dailyChart' => $this->barChart('Daily Revenue', $data['daily_revenue'], 'date', 'total'),
            'methodChart' => $this->donutChart('Payment Methods', $data['payments_by_method'], 'method_name', 'total'),
        ]));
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
            'radiologists_performance' => RadiologistProfile::with(['user', 'earnings' => function ($query) use ($startDate, $endDate) {
                    $query->whereBetween('created_at', [$startDate, $endDate]);
                }])
                ->get()
                ->map(function ($radiologist) {
                    return [
                        'name' => $radiologist->user->firstname.' '.$radiologist->user->lastname,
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
        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('revenue')->run($filter);

        return view('reports.revenue', array_merge($data, $this->financialContext($filter), [
            'columns' => $this->detailColumns('revenue'),
            'filterFields' => $this->revenueFilterFields($filter),
            'dailyChart' => $this->barChart('Daily Revenue', $data['daily_revenue'], 'date', 'total'),
            'methodChart' => $this->donutChart('Revenue by Payment Method', $data['revenue_by_method'], 'method_name', 'total'),
        ]));
    }

    public function cashpointRevenue(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('cashpoint-revenue')->run($filter);

        return view('reports.cashpoint-revenue', array_merge($data, $this->financialContext($filter), [
            'columns' => $this->detailColumns('cashpoint-revenue'),
            'filterFields' => [$this->field('cashpoint_id', 'Cash Point', $this->cashPointOptions())],
            'cashpointChart' => $this->barChart('Revenue by Cash Point', $data['revenue_by_cashpoint'], 'cashpoint_name', 'total'),
        ]));
    }

    public function cashierEndOfDay(Request $request)
    {
        $filter = ReportFilter::fromDateRequest($request);
        $data = $this->reports->get('cashier-end-of-day')->run($filter);

        return view('reports.cashier-end-of-day', array_merge($data, $this->financialContext($filter), [
            'columns' => $this->detailColumns('cashier-end-of-day'),
            'filterFields' => [
                $this->field('cashpoint_id', 'Cash Point', $this->cashPointOptions()),
                $this->field('user_id', 'Cashier', $this->cashierOptions()),
            ],
            'methodChart' => $this->donutChart('Payment Method Breakdown', $data['method_breakdown'], 'method_name', 'total'),
        ]));
    }

    public function cancelledBills(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('billing.cancelled')->run($filter);

        return view('reports.cancelled-bills', array_merge($data, $this->financialContext($filter), [
            'columns' => $this->detailColumns('billing.cancelled'),
            'filterFields' => [$this->field('service', 'Service', $this->serviceOptions())],
        ]));
    }

    public function cancelledBillDetails(Billing $billing)
    {
        $this->ensureBillingVisible($billing);

        $billing->load(['plan', 'payments.cashPoint']);

        // billings.user_id stores patients.id (see BillingService::createCharge).
        $patient = \App\Models\Patient::with('user')->find($billing->user_id);
        $patientName = trim(
            (optional(optional($patient)->user)->firstname ?? '').' '.
            (optional(optional($patient)->user)->lastname ?? '')
        );

        return response()->json([
            'id' => $billing->id,
            'bill_ref' => $billing->bill_ref,
            'service' => $billing->service,
            'status' => $billing->status,
            'amount' => (float) $billing->amount,
            'payable_amount' => (float) ($billing->payable_amount ?? $billing->amount),
            'written_off_amount' => (float) $billing->written_off_amount,
            'cancelled_reason' => $billing->cancelled_reason,
            'cancelled_at' => optional($billing->updated_at)->toDateTimeString(),
            'created_at' => optional($billing->created_at)->toDateTimeString(),
            'patient_name' => $patientName !== '' ? $patientName : null,
            'hospital_no' => optional($patient)->hospital_no,
            'plan' => optional($billing->plan)->name,
            'payments' => $billing->payments->map(fn ($payment) => [
                'date' => optional($payment->created_at)->toDateTimeString(),
                'cash_point' => optional($payment->cashPoint)->name,
                'amount' => (float) $payment->paying_amount,
                'method' => $payment->payment_method,
            ])->values(),
        ]);
    }

    public function cancelledBillPrint(Billing $billing)
    {
        $this->ensureBillingVisible($billing);

        $billing->load(['plan', 'payments.cashPoint']);

        return view('reports.cancelled-bill-print', [
            'billing' => $billing,
            'patient' => \App\Models\Patient::with('user')->find($billing->user_id),
            'settings' => BranchSettingsService::resolve($billing->branch_id),
        ]);
    }

    public function enrollees(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('billing.enrollees')->run($filter);
        $options = $this->dropdownOptions();

        return view('reports.enrollees', array_merge($data, $this->financialContext($filter), [
            'columns' => $this->detailColumns('billing.enrollees'),
            'filterFields' => [
                $this->field('plan_id', 'Plan', $options['plans']),
                $this->field('dependent', 'Dependent', ['Yes' => 'Yes', 'No' => 'No']),
            ],
        ]));
    }

    /**
     * Laravel Excel export for any detailed report. It reuses the registry
     * query through ReportFilter::forExport() so the workbook contains exactly
     * the rows (and therefore totals) shown on the page.
     */
    public function exportReport(string $report, Request $request)
    {
        abort_unless(in_array($report, $this->exportableReports(), true), 404);

        $filter = $report === 'cashier-end-of-day'
            ? ReportFilter::fromDateRequest($request)
            : ReportFilter::fromRequest($request);

        $rows = $this->reports->exportRows($report, $filter);
        $columns = $this->detailColumns($report);

        abort_if($columns === [], 404);

        $filename = \Illuminate\Support\Str::slug($report).'_'.
            $filter->start->format('Ymd').'_'.$filter->end->format('Ymd').'.xlsx';

        return Excel::download(
            new ReportExport($rows, $columns, $this->reports->get($report)->label),
            $filename,
        );
    }

    /**
     * Legacy streamed CSV endpoints. They now read the same registry rows as
     * the pages and the Excel exports, so their totals cannot drift.
     */
    public function exportRevenue(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);
        $rows = $this->reports->exportRows('revenue', $filter);

        return $this->streamCsv(
            'revenue_'.$filter->start->toDateString().'_to_'.$filter->end->toDateString().'.csv',
            ['Date', 'Bill Ref', 'Service', 'Cash Point', 'Payment Method', 'Amount (₦)'],
            $rows,
            fn ($row) => [
                Carbon::parse($row->created_at)->format('d/m/Y H:i'),
                $row->bill_ref,
                $row->service ?? '',
                $row->cashpoint_name ?? 'Unknown',
                $row->method_name ?? 'Unknown',
                number_format((float) $row->paying_amount, 2),
            ],
        );
    }

    public function exportCashierEndOfDay(Request $request)
    {
        $filter = ReportFilter::fromDateRequest($request);
        $rows = $this->reports->exportRows('cashier-end-of-day', $filter);

        return $this->streamCsv(
            'cashier_end_of_day_'.$filter->start->toDateString().'.csv',
            ['Time', 'Bill Ref', 'Service', 'Cashier', 'Cash Point', 'Payment Method', 'Amount (₦)'],
            $rows,
            fn ($row) => [
                Carbon::parse($row->created_at)->format('d/m/Y H:i'),
                $row->bill_ref,
                $row->service ?? '',
                trim(($row->firstname ?? '').' '.($row->lastname ?? '')),
                $row->cashpoint_name ?? 'Unknown',
                $row->method_name ?? 'Unknown',
                number_format((float) $row->paying_amount, 2),
            ],
        );
    }

    /** @param \Illuminate\Support\Collection<int, mixed> $rows */
    private function streamCsv(string $filename, array $headings, $rows, callable $map)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        return response()->stream(function () use ($headings, $rows, $map) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headings);
            foreach ($rows as $row) {
                fputcsv($handle, $map($row));
            }
            fclose($handle);
        }, 200, $headers);
    }

    /** @return array<string, mixed> */
    private function financialContext(ReportFilter $filter): array
    {
        return [
            'filter' => $filter,
            'start_date' => $filter->start,
            'end_date' => $filter->end,
            'branches' => $filter->isSuperAdmin() ? Branch::orderBy('name')->get() : collect(),
            'is_super_admin' => $filter->isSuperAdmin(),
            'cash_points' => CashPoint::orderBy('name')->get(),
            'payment_methods' => PaymentMethod::orderBy('name')->get(),
        ];
    }

    /** @return array<string, string> */
    private function serviceOptions(): array
    {
        return [
            'consultations' => 'Consultations',
            'laboratory' => 'Laboratory',
            'radiology' => 'Radiology',
            'procedures' => 'Procedures',
            'pharmacy' => 'Pharmacy',
            'consumable' => 'Consumables',
            'Bed Fee' => 'Bed Fees',
            'Antenatal Package' => 'Antenatal Packages',
        ];
    }

    /** @return array<string, string> */
    private function billingStatusOptions(): array
    {
        return [
            Billing::STATUS_UNPAID => 'Unpaid',
            Billing::STATUS_PARTIALLY_PAID => 'Partially Paid',
            Billing::STATUS_PAID => 'Paid',
            Billing::STATUS_VOID => 'Void',
        ];
    }

    /** @return array<int, string> */
    private function cashPointOptions(): array
    {
        return CashPoint::orderBy('name')->pluck('name', 'id')->all();
    }

    /** @return array<int, string> */
    private function cashierOptions(): array
    {
        return User::orderBy('firstname')->limit(300)->get()
            ->mapWithKeys(fn ($user) => [$user->id => trim($user->firstname.' '.$user->lastname)])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function revenueFilterFields(ReportFilter $filter): array
    {
        return [
            $this->field('cashpoint_id', 'Cash Point', $this->cashPointOptions()),
            $this->field('payment_method_id', 'Payment Method', PaymentMethod::orderBy('name')->pluck('name', 'id')->all()),
            $this->field('service', 'Service', $this->serviceOptions()),
        ];
    }

    private function barChart(string $title, $rows, string $labelKey, string $valueKey)
    {
        $rows = collect($rows);

        return LarapexChart::barChart()
            ->setTitle($title)
            ->addBar('Total', $rows->pluck($valueKey)->map(fn ($value) => (float) $value)->all())
            ->setXAxis($rows->pluck($labelKey)->map(fn ($value) => (string) ($value ?: 'Unknown'))->all());
    }

    private function donutChart(string $title, $rows, string $labelKey, string $valueKey)
    {
        $rows = collect($rows);

        return LarapexChart::donutChart()
            ->setTitle($title)
            ->setLabels($rows->pluck($labelKey)->map(fn ($value) => $value ?: 'Unknown')->all())
            ->setDataset($rows->pluck($valueKey)->map(fn ($value) => (float) $value)->all());
    }

    private function ensureBillingVisible(Billing $billing): void
    {
        if (auth()->user()->hasRole('super-admin')) {
            return;
        }

        if ((int) $billing->branch_id !== (int) session('active_branch_id')) {
            abort(404);
        }
    }
}
