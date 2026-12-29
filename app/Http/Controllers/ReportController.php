<?php

namespace App\Http\Controllers;

use App\Models\AntenatalEnrollment;
use App\Models\AntenatalPackage;
use App\Models\Billing;
use App\Models\Branch;
use App\Models\CashPoint;
use App\Models\CheckIn;
use App\Models\Clinic;
use App\Models\DentalProcedure;
use App\Models\Diagnosis;
use App\Models\DrugBatch;
use App\Models\DialysisMachine;
use App\Models\DialysisSession;
use App\Models\DialysisStation;
use App\Models\HmoPlan;
use App\Models\HmoGroup;
use App\Models\ICD10;
use App\Models\LabCategory;
use App\Models\LabRequest;
use App\Models\LabTest;
use App\Models\OphthalmologyProcedure;
use App\Models\PaymentMethod;
use App\Models\PharmacyStore;
use App\Models\Patient;
use App\Models\Procedure;
use App\Models\ProcedureOrder;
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
        $today = now()->toDateString(); // Current date in 'Y-m-d' format

        // Fetch patients who registered today
        $patientTodayCount = Patient::whereDate('created_at', $today)->count();
        $patientsCount = Patient::count();

        // Fetch expired drug batches
        $expiredDrugsCount = DrugBatch::where('expiry_date', '<', $today)
            ->where('quantity', '>', 0)
            ->count();
        
        // Fetch low stock drugs
        $lowStockDrugsCount = DrugBatch::where('quantity', '<=', 10)
            ->where('quantity', '>', 0)
            ->count();
        



        return view('reports.index', [
            'quickStats' => $this->reports->get('dashboard')->run($filter),
            'filter' => $filter,
            'patientTodayCount' => $patientTodayCount,
            'patientsCount' => $patientsCount,
            'expiredDrugsCount' => $expiredDrugsCount,
            'lowStockDrugsCount' => $lowStockDrugsCount,
        ]);
    }

    public function general(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);

        $tabs = [
            'visits' => 'Visits / Appointments',
            'diagnoses' => 'Diagnoses',
            'registrations' => 'Registrations',
            'consultations' => 'Consultations',
            'admissions' => 'Admissions',
        ];
        $tab = $this->resolveTab($request, $tabs, 'visits');
        $options = $this->dropdownOptions();

        return view('reports.general', [
            'filter' => $filter,
            'start_date' => $filter->start,
            'end_date' => $filter->end,
            'branches' => $filter->isSuperAdmin() ? Branch::orderBy('name')->get() : collect(),
            'selected_branch_id' => $filter->branchId,
            'is_super_admin' => $filter->isSuperAdmin(),
            'rows' => $this->reports->get('general.'.$tab)->run($filter),
            'columns' => $this->detailColumns('general.'.$tab),
            'tabs' => $tabs,
            'tab' => $tab,
            'filterFields' => $this->generalFilterFields($tab, $options),
            'options' => $options,
        ]);
    }

    public function radiology(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('radiology')->run($filter);
        $options = $this->dropdownOptions();

        return view('reports.radiology', array_merge($data, [
            'filter' => $filter,
            'start_date' => $filter->start,
            'end_date' => $filter->end,
            'branches' => $filter->isSuperAdmin() ? Branch::orderBy('name')->get() : collect(),
            'is_super_admin' => $filter->isSuperAdmin(),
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

        return view('reports.laboratory', array_merge($data, [
            'filter' => $filter,
            'start_date' => $filter->start,
            'end_date' => $filter->end,
            'branches' => $filter->isSuperAdmin() ? Branch::orderBy('name')->get() : collect(),
            'is_super_admin' => $filter->isSuperAdmin(),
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

        $tabs = [
            'requests' => 'Requests',
            'prescribed' => 'Prescribed',
            'low_stock' => 'Low Stock',
            'expired' => 'Expired',
            'stock' => 'Stock by Store',
        ];
        $tab = $this->resolveTab($request, $tabs, 'requests');
        $reportKey = ['prescribed' => 'pharmacy.prescribed', 'low_stock' => 'pharmacy.low_stock', 'expired' => 'pharmacy.expired', 'stock' => 'pharmacy.stock'][$tab] ?? 'pharmacy';

        return view('reports.pharmacy', array_merge($data, [
            'filter' => $filter,
            'start_date' => $filter->start,
            'end_date' => $filter->end,
            'branches' => $filter->isSuperAdmin() ? Branch::orderBy('name')->get() : collect(),
            'is_super_admin' => $filter->isSuperAdmin(),
            'rows' => $tab === 'requests' ? $data['rows'] : $this->reports->get($reportKey)->run($filter),
            'columns' => $this->detailColumns($reportKey),
            'reportKey' => $reportKey,
            'tabs' => $tabs,
            'tab' => $tab,
            'filterFields' => match ($tab) {
                'requests' => $this->departmentFilterFields('pharmacy', $options),
                'prescribed' => [
                    $this->field('status', 'Status', $options['prescriptionStatuses']),
                    $this->field('user_id', 'Prescriber', $options['doctors']),
                ],
                default => $this->pharmacyStockFilterFields($options),
            },
            'options' => $options,
            'isInventoryTab' => in_array($tab, ['low_stock', 'expired', 'stock']),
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
            'hmo_groups' => HmoGroup::orderBy('name')->pluck('name', 'id')->all(),
            'vitalTypes' => VitalReference::orderBy('name')->pluck('name', 'id')->all(),
            'diagnoses' => ICD10::orderBy('number')->limit(300)->get()
                ->mapWithKeys(fn ($icd) => [$icd->id => trim($icd->number.' - '.$icd->name)])
                ->all(),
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
            'prescriptionStatuses' => collect(['active' => 'Active', 'completed' => 'Completed', 'cancelled' => 'Cancelled'])
                ->merge(\App\Models\Prescription::query()->whereNotNull('status')->distinct()->orderBy('status')->pluck('status')
                    ->mapWithKeys(fn ($status) => [$status => ucfirst(str_replace('_', ' ', $status))])->all())
                ->all(),
            'priorities' => $priorities->mapWithKeys(fn ($priority) => [$priority => $priority])->all(),
            // Phase 5 specialty report filters.
            'packages' => AntenatalPackage::orderBy('name')->pluck('name', 'id')->all(),
            'enrollments' => AntenatalEnrollment::orderByDesc('start_date')->limit(200)->get()
                ->mapWithKeys(fn ($enrollment) => [$enrollment->id => $enrollment->enrollment_no])->all(),
            'dentalProcedures' => DentalProcedure::orderBy('name')->pluck('name', 'id')->all(),
            'ophthalmologyProcedures' => OphthalmologyProcedure::orderBy('name')->pluck('name', 'id')->all(),
            'procedures' => Procedure::orderBy('name')->pluck('name', 'id')->all(),
            'procedureStatuses' => ProcedureOrder::query()->whereNotNull('status')->distinct()->orderBy('status')->pluck('status')
                ->mapWithKeys(fn ($status) => [$status => ucfirst(str_replace('_', ' ', $status))])->all(),
            'stations' => DialysisStation::orderBy('name')->pluck('name', 'id')->all(),
            'machines' => DialysisMachine::orderBy('serial_no')->pluck('serial_no', 'id')->all(),
        ];
    }

    private function field(string $name, string $label, array $options, ?string $col = null): array
    {
        $field = ['name' => $name, 'label' => $label, 'options' => $options];
        if ($col) {
            $field['col'] = $col;
        }

        return $field;
    }

    /** @return array<int, array<string, mixed>> */
    private function generalFilterFields(string $tab, array $options): array
    {
        return match ($tab) {
            'visits' => [
                $this->field('clinic_id', 'Clinic', $options['clinics']),
                $this->field('status', 'Status', $options['visitStatuses']),
            ],
            'registrations' => [
                $this->field('gender', 'Gender', $options['genders']),
                $this->field('plan_id', 'Plan', $options['plans']),
            ],
            'diagnoses' => [
                $this->field('diagnosis_id', 'ICD', $options['diagnoses'], 'col-md-2'),
                $this->field('gender', 'Gender', $options['genders'], 'col-md-2'),
                $this->field('status', 'Status', $options['diagnosisStatuses'], 'col-md-2'),
            ],
            'vitals' => [
                $this->field('vital_reference_id', 'Vital', $options['vitalTypes']),
                $this->field('gender', 'Gender', $options['genders']),
                $this->field('abnormal', 'Reading', $options['abnormal']),
            ],
            'admissions' => [
                $this->field('ward_id', 'Ward', $options['wards'], 'col-12 col-md'),
                $this->field('status', 'Status', $options['admissionStatuses'], 'col-12 col-md'),
                $this->field('outcome', 'Outcome', $options['outcomes'], 'col-12 col-md'),
            ],
            'consultations' => [
                $this->field('clinic_id', 'Clinic', $options['clinics'], 'col-12 col-md'),
                $this->field('specialty_id', 'Specialization', $options['specialties'], 'col-12 col-md'),
                $this->field('doctor_id', 'Doctor', $options['doctors'], 'col-12 col-md'),
                $this->field('status', 'Status', $options['consultationStatuses'], 'col-12 col-md'),
            ],
            default => [],
        };
    }

    /** @return array<int, array<string, mixed>> */
    private function departmentFilterFields(string $department, array $options): array
    {
        if ($department === 'pharmacy') {
            return [
                $this->field('status', 'Status', $options['pharmacyStatuses'], 'col-12 col-md'),
                $this->field('store_id', 'Store', $options['stores'], 'col-12 col-md'),
                $this->field('plan_id', 'Plan', $options['plans'], 'col-12 col-md'),
            ];
        }

        return [
            $this->field('category', 'Category', $department === 'laboratory' ? $options['labCategories'] : $options['radiologyCategories'], 'col-12 col-md'),
            $this->field('test_id', 'Investigation', $department === 'laboratory' ? $options['labTests'] : $options['radiologyTests'], 'col-12 col-md'),
            $this->field('status', 'Status', $options['labStatuses'], 'col-12 col-md'),
            $this->field('priority', 'Priority', $options['priorities'], 'col-12 col-md'),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function pharmacyStockFilterFields(array $options): array
    {
        return [$this->field('store_id', 'Store', $options['stores'])];
    }

    /** @return array<int, array<string, mixed>> */
    private function specialtyFilterFields(string $module, array $options): array
    {
        return match ($module) {
            'dental' => [
                $this->field('procedure_id', 'Procedure', $options['dentalProcedures']),
                $this->field('user_id', 'Clinician', $options['doctors']),
            ],
            'ophthalmology' => [
                $this->field('procedure_id', 'Procedure', $options['ophthalmologyProcedures']),
                $this->field('user_id', 'Clinician', $options['doctors']),
            ],
            'antenatal' => [
                $this->field('package_id', 'Package', $options['packages']),
                $this->field('enrollment_id', 'Enrollment', $options['enrollments']),
                $this->field('status', 'Status', ['all' => 'All', '1' => 'Active', '0' => 'Completed']),
            ],
            'dialysis' => [
                $this->field('status', 'Status', ['all' => 'All'] + DialysisSession::STATUSES),
                $this->field('station_id', 'Station', $options['stations']),
                $this->field('machine_id', 'Machine', $options['machines']),
            ],
            default => [],
        };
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
            'procedures' => [
                ['label' => 'Date', 'key' => 'created_at', 'format' => 'human'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Hospital No', 'key' => 'hospital_no'],
                ['label' => 'Procedure', 'key' => 'procedure_name'],
                ['label' => 'ICD', 'key' => 'icd_code'],
                ['label' => 'Status', 'key' => 'status', 'format' => 'badge'],
                ['label' => 'Clinician', 'format' => 'name', 'first' => 'performer_firstname', 'last' => 'performer_lastname'],
            ],
            'pharmacy.prescribed' => [
                ['label' => 'Prescribed', 'key' => 'created_at', 'format' => 'datetime'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Hospital No', 'key' => 'hospital_no'],
                ['label' => 'Drug', 'key' => 'drug_name'],
                ['label' => 'Dosage', 'key' => 'dosage'],
                ['label' => 'Frequency', 'key' => 'frequency'],
                ['label' => 'Duration', 'key' => 'duration'],
                ['label' => 'Prescriber', 'format' => 'name', 'first' => 'prescriber_firstname', 'last' => 'prescriber_lastname'],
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
            'revenue' => [
                ['label' => 'Date', 'key' => 'created_at', 'format' => 'datetime'],
                ['label' => 'Service', 'key' => 'service'],
                ['label' => 'Payer', 'key' => 'payer_name'],
                ['label' => 'Charge', 'key' => 'charge_amount', 'format' => 'currency', 'align' => 'right'],
                ['label' => 'Branch', 'key' => 'branch_name'],
            ],
            'cashpoint-revenue' => [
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
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Service', 'key' => 'service'],
                ['label' => 'Amount', 'key' => 'amount', 'format' => 'currency', 'align' => 'right'],
                ['label' => 'Reason', 'key' => 'cancelled_reason'],
                ['label' => 'Cancelled By', 'format' => 'name', 'first' => 'cancelled_by_firstname', 'last' => 'cancelled_by_lastname'],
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
            'dental' => [
                ['label' => 'Visit Date', 'key' => 'visit_date', 'format' => 'date'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Hospital No', 'key' => 'hospital_no'],
                ['label' => 'Clinician', 'format' => 'name', 'first' => 'clinician_firstname', 'last' => 'clinician_lastname'],
                ['label' => 'Diagnosis', 'key' => 'diagnosis'],
                ['label' => 'Treatment Plan', 'key' => 'treatment_plan'],
                ['label' => 'Branch', 'key' => 'branch_name'],
            ],
            'dental.procedures' => [
                ['label' => 'Visit Date', 'key' => 'visit_date', 'format' => 'date'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Hospital No', 'key' => 'hospital_no'],
                ['label' => 'Procedure', 'key' => 'procedure_name'],
                ['label' => 'Tooth', 'key' => 'tooth_number'],
                ['label' => 'Status', 'key' => 'status', 'format' => 'badge'],
                ['label' => 'Notes', 'key' => 'notes'],
            ],
            'ophthalmology' => [
                ['label' => 'Visit Date', 'key' => 'visit_date', 'format' => 'date'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Hospital No', 'key' => 'hospital_no'],
                ['label' => 'Clinician', 'format' => 'name', 'first' => 'clinician_firstname', 'last' => 'clinician_lastname'],
                ['label' => 'Diagnosis', 'key' => 'diagnosis'],
                ['label' => 'Treatment Plan', 'key' => 'treatment_plan'],
                ['label' => 'Branch', 'key' => 'branch_name'],
            ],
            'ophthalmology.procedures' => [
                ['label' => 'Visit Date', 'key' => 'visit_date', 'format' => 'date'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Hospital No', 'key' => 'hospital_no'],
                ['label' => 'Procedure', 'key' => 'procedure_name'],
                ['label' => 'Status', 'key' => 'status', 'format' => 'badge'],
                ['label' => 'Notes', 'key' => 'notes'],
            ],
            'antenatal' => [
                ['label' => 'Enrolled', 'key' => 'start_date', 'format' => 'date'],
                ['label' => 'Enrollment No', 'key' => 'enrollment_no'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Hospital No', 'key' => 'hospital_no'],
                ['label' => 'Package', 'key' => 'package_name'],
                ['label' => 'LMP', 'key' => 'lmp', 'format' => 'date'],
                ['label' => 'Status', 'key' => 'status', 'format' => 'badge'],
                ['label' => 'Branch', 'key' => 'branch_name'],
            ],
            'antenatal.visits' => [
                ['label' => 'Visit', 'key' => 'visit_date', 'format' => 'datetime'],
                ['label' => 'Visit No', 'key' => 'visit_no', 'format' => 'number'],
                ['label' => 'Enrollment', 'key' => 'enrollment_no'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Hospital No', 'key' => 'hospital_no'],
                ['label' => 'Package', 'key' => 'package_name'],
                ['label' => 'Weight (kg)', 'key' => 'weight_kg', 'format' => 'number', 'align' => 'right'],
                ['label' => 'BP', 'key' => 'systolic', 'rangeTo' => 'diastolic'],
                ['label' => 'Pulse', 'key' => 'pulse', 'format' => 'number', 'align' => 'right'],
                ['label' => 'Author', 'format' => 'name', 'first' => 'author_firstname', 'last' => 'author_lastname'],
                ['label' => 'Status', 'key' => 'status', 'format' => 'badge'],
            ],
            'dialysis' => [
                ['label' => 'Scheduled', 'key' => 'scheduled_at', 'format' => 'datetime'],
                ['label' => 'Session No', 'key' => 'session_no'],
                ['label' => 'Patient', 'format' => 'name'],
                ['label' => 'Hospital No', 'key' => 'hospital_no'],
                ['label' => 'Station', 'key' => 'station_name'],
                ['label' => 'Machine', 'key' => 'machine_serial'],
                ['label' => 'Status', 'key' => 'status', 'format' => 'badge'],
                ['label' => 'Outcome', 'key' => 'outcome', 'format' => 'badge'],
                ['label' => 'Amount', 'key' => 'amount_billed', 'format' => 'currency', 'align' => 'right'],
                ['label' => 'Bill Ref', 'key' => 'bill_ref'],
                ['label' => 'Branch', 'key' => 'branch_name'],
            ],
            'dialysis.utilisation' => [
                ['label' => 'Type', 'key' => 'type', 'format' => 'badge'],
                ['label' => 'Resource', 'key' => 'label'],
                ['label' => 'Sessions', 'key' => 'sessions', 'format' => 'number', 'align' => 'right'],
                ['label' => 'Completed', 'key' => 'completed', 'format' => 'number', 'align' => 'right'],
                ['label' => 'Cancelled', 'key' => 'cancelled', 'format' => 'number', 'align' => 'right'],
                ['label' => 'Hours', 'key' => 'hours', 'format' => 'number', 'align' => 'right'],
            ],
            'radiologists' => [
                ['label' => 'Recorded', 'key' => 'created_at', 'format' => 'datetime'],
                ['label' => 'Radiologist', 'format' => 'name'],
                ['label' => 'Amount', 'key' => 'amount', 'format' => 'currency', 'align' => 'right'],
                ['label' => 'Status', 'key' => 'status', 'format' => 'badge'],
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
            'pharmacy.prescribed',
            'pharmacy.low_stock',
            'pharmacy.expired',
            'pharmacy.stock',
            'procedures',
            'billing',
            'revenue',
            'cashpoint-revenue',
            'cashier-end-of-day',
            'billing.cancelled',
            'billing.enrollees',
            'radiologists',
            'dental',
            'dental.procedures',
            'ophthalmology',
            'ophthalmology.procedures',
            'antenatal',
            'antenatal.visits',
            'dialysis',
            'dialysis.utilisation',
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
        ]));
    }

    public function procedures(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);
        $options = $this->dropdownOptions();

        return view('reports.procedures', [
            'filter' => $filter,
            'rows' => $this->reports->get('procedures')->run($filter),
            'columns' => $this->detailColumns('procedures'),
            'branches' => $filter->isSuperAdmin() ? Branch::orderBy('name')->get() : collect(),
            'is_super_admin' => $filter->isSuperAdmin(),
            'filterFields' => [
                $this->field('procedure_id', 'Procedure', $options['procedures'], 'col-md'),
                $this->field('status', 'Status', $options['procedureStatuses'], 'col-md'),
                $this->field('user_id', 'Clinician', $options['doctors'], 'col-md'),
            ],
        ]);
    }

    public function radiologists(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('radiologists')->run($filter);

        return view('reports.radiologists', array_merge($data, $this->phase5Context($filter), [
            'columns' => $this->detailColumns('radiologists'),
            'dailyChart' => $this->barChart('Reports Over Time', $data['daily_reports'], 'date', 'count'),
            'statusChart' => $this->donutChart('Earnings by Status', $data['earnings_by_status'], 'status', 'total'),
        ]));
    }

    public function revenue(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('revenue')->run($filter);

        return view('reports.revenue', array_merge($data, $this->financialContext($filter), [
            'columns' => $this->detailColumns('revenue'),
            'filterFields' => $this->revenueFilterFields($filter),
        ]));
    }

    public function cashpointRevenue(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('cashpoint-revenue')->run($filter);

        return view('reports.cashpoint-revenue', array_merge($data, $this->financialContext($filter), [
            'columns' => $this->detailColumns('cashpoint-revenue'),
            'filterFields' => [$this->field('cashpoint_id', 'Cash Point', $this->cashPointOptions())],
        ]));
    }

    public function cashierEndOfDay(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('cashier-end-of-day')->run($filter);

        return view('reports.cashier-end-of-day', array_merge($data, $this->financialContext($filter), [
            'columns' => $this->detailColumns('cashier-end-of-day'),
            'filterFields' => [
                $this->field('cashpoint_id', 'Cash Point', $this->cashPointOptions()),
                $this->field('user_id', 'Cashier', $this->cashierOptions()),
                $this->field('payment_method_id', 'Payment Method', PaymentMethod::orderBy('name')->pluck('name', 'id')->all()),
            ],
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
                $this->field('hmo_group_id', 'HMO Group', $options['hmo_groups']),
                $this->field('plan_id', 'Plan', $options['plans']),
                $this->field('dependent', 'Dependent', ['Yes' => 'Yes', 'No' => 'No']),
            ],
        ]));
    }

    public function enrolleeModal(Request $request, int $plan)
    {
        $planModel = HmoPlan::with('hmoGroup')->findOrFail($plan);
        $filter = ReportFilter::fromRequest($request);

        $query = Patient::query()
            ->join('hmo_plans', 'patients.hmo_plan_id', '=', 'hmo_plans.id')
            ->leftJoin('users', 'patients.user_id', '=', 'users.id')
            ->leftJoin('branches', 'patients.branch_id', '=', 'branches.id')
            ->where('patients.hmo_plan_id', $plan)
            ->select([
                'patients.id',
                'patients.hospital_no',
                'patients.member_no',
                'patients.dependent',
                'patients.plan_valid_from',
                'patients.plan_valid_to',
                'branches.name as branch_name',
                'users.firstname',
                'users.lastname',
            ])
            ->orderBy('users.lastname')
            ->orderBy('users.firstname');

        if ($request->filled('dependent')) {
            $query->whereRaw("LOWER(COALESCE(patients.dependent, 'no')) = ?", [strtolower($request->input('dependent'))]);
        }

        $filter->applyBranchScope($query, 'patients.branch_id');

        return view('reports.enrollees-modal', [
            'plan' => $planModel,
            'enrollees' => $query->paginate(50)->withQueryString(),
        ]);
    }

    public function dental(Request $request)
    {
        $this->authorize('read-dental');

        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('dental')->run($filter);
        $options = $this->dropdownOptions();

        $tabs = ['visits' => 'Visits', 'procedures' => 'Procedures'];
        $tab = $this->resolveTab($request, $tabs, 'visits');
        $reportKey = $tab === 'procedures' ? 'dental.procedures' : 'dental';

        return view('reports.dental', array_merge($data, $this->phase5Context($filter), [
            'rows' => $tab === 'procedures' ? $this->reports->get($reportKey)->run($filter) : $data['rows'],
            'columns' => $this->detailColumns($reportKey),
            'reportKey' => $reportKey,
            'tabs' => $tabs,
            'tab' => $tab,
            'filterFields' => $this->specialtyFilterFields('dental', $options),
            'dailyChart' => $this->barChart('Daily Dental Visits', $data['daily_records'], 'date', 'count'),
            'options' => $options,
        ]));
    }

    public function ophthalmology(Request $request)
    {
        $this->authorize('read-ophthalmology');

        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('ophthalmology')->run($filter);
        $options = $this->dropdownOptions();

        $tabs = ['visits' => 'Visits', 'procedures' => 'Procedures'];
        $tab = $this->resolveTab($request, $tabs, 'visits');
        $reportKey = $tab === 'procedures' ? 'ophthalmology.procedures' : 'ophthalmology';

        return view('reports.ophthalmology', array_merge($data, $this->phase5Context($filter), [
            'rows' => $tab === 'procedures' ? $this->reports->get($reportKey)->run($filter) : $data['rows'],
            'columns' => $this->detailColumns($reportKey),
            'reportKey' => $reportKey,
            'tabs' => $tabs,
            'tab' => $tab,
            'filterFields' => $this->specialtyFilterFields('ophthalmology', $options),
            'dailyChart' => $this->barChart('Daily Eye Visits', $data['daily_records'], 'date', 'count'),
            'options' => $options,
        ]));
    }

    public function antenatal(Request $request)
    {
        $this->authorize('read-antenatal');

        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('antenatal')->run($filter);
        $options = $this->dropdownOptions();

        $tabs = ['register' => 'Register', 'visits' => 'Visits'];
        $tab = $this->resolveTab($request, $tabs, 'register');
        $reportKey = $tab === 'visits' ? 'antenatal.visits' : 'antenatal';

        return view('reports.antenatal', array_merge($data, $this->phase5Context($filter), [
            'rows' => $tab === 'visits' ? $this->reports->get($reportKey)->run($filter) : $data['rows'],
            'columns' => $this->detailColumns($reportKey),
            'reportKey' => $reportKey,
            'tabs' => $tabs,
            'tab' => $tab,
            'filterFields' => $this->specialtyFilterFields('antenatal', $options),
            'dailyChart' => $this->barChart('Daily Enrollments', $data['daily_enrollments'], 'date', 'count'),
            'options' => $options,
        ]));
    }

    public function dialysis(Request $request)
    {
        $this->authorize('read-dialysis');

        $filter = ReportFilter::fromRequest($request);
        $data = $this->reports->get('dialysis')->run($filter);
        $options = $this->dropdownOptions();

        $tabs = ['register' => 'Register', 'utilisation' => 'Utilisation'];
        $tab = $this->resolveTab($request, $tabs, 'register');
        $reportKey = $tab === 'utilisation' ? 'dialysis.utilisation' : 'dialysis';
        $utilisation = $tab === 'utilisation'
            ? $this->reports->get($reportKey)->run($filter)
            : $data;

        return view('reports.dialysis', array_merge($data, $this->phase5Context($filter), [
            'rows' => $utilisation['rows'],
            'columns' => $this->detailColumns($reportKey),
            'reportKey' => $reportKey,
            'tabs' => $tabs,
            'tab' => $tab,
            'filterFields' => $this->specialtyFilterFields('dialysis', $options),
            'utilisation' => $utilisation,
            'options' => $options,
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

        // Specialty reports carry clinical data; the generic export route must
        // honour the same module permission as the page that links to it.
        $modulePermission = $this->specialtyPermission($report);
        if ($modulePermission !== null) {
            $this->authorize($modulePermission);
        }

        $filter = ReportFilter::fromRequest($request);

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
            ['Date', 'Service', 'Payer', 'Charge (₦)', 'Branch'],
            $rows,
            fn ($row) => [
                Carbon::parse($row->created_at)->format('d/m/Y H:i'),
                $row->service ?? '',
                $row->payer_name ?? '',
                number_format((float) ($row->charge_amount ?? 0), 2),
                $row->branch_name ?? '',
            ],
        );
    }

    public function exportCashierEndOfDay(Request $request)
    {
        $filter = ReportFilter::fromRequest($request);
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

    private function specialtyPermission(string $report): ?string
    {
        if (str_starts_with($report, 'dental')) {
            return 'read-dental';
        }
        if (str_starts_with($report, 'ophthalmology')) {
            return 'read-ophthalmology';
        }
        if (str_starts_with($report, 'antenatal')) {
            return 'read-antenatal';
        }
        if (str_starts_with($report, 'dialysis')) {
            return 'read-dialysis';
        }

        return null;
    }

    /** @return array<string, mixed> */
    private function phase5Context(ReportFilter $filter): array
    {
        return [
            'filter' => $filter,
            'start_date' => $filter->start,
            'end_date' => $filter->end,
            'branches' => $filter->isSuperAdmin() ? Branch::orderBy('name')->get() : collect(),
            'is_super_admin' => $filter->isSuperAdmin(),
        ];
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
        $options = $this->dropdownOptions();

        return [
            $this->field('bill_type', 'Payer Type', ['self_pay' => 'Self Pay', 'insurance' => 'Insurance']),
            $this->field('status', 'Payment Status', $this->billingStatusOptions()),
            $this->field('plan_id', 'Plan', $options['plans']),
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
