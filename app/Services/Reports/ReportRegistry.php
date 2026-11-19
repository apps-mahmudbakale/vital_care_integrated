<?php

namespace App\Services\Reports;

use App\Models\Admission;
use App\Models\Billing;
use App\Models\CheckIn;
use App\Models\Diagnosis;
use App\Models\DrugBatch;
use App\Models\DrugRequest;
use App\Models\LabRequest;
use App\Models\OnlineConsultation;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\RadiologyRequest;
use App\Models\VitalReading;
use App\Support\Reports\PaymentMethodResolver;
use App\Support\Reports\ReportFilter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Registry of report queries. Adding a report means adding one definition
 * here; callers only ever ask for a key and supply a ReportFilter.
 *
 * Every definition owns both its aggregate numbers and its detail rows, so a
 * summary card can never drift away from the table underneath it.
 */
final class ReportRegistry
{
    /** @var array<string, ReportDefinition> */
    private array $definitions = [];

    public function __construct(private PaymentMethodResolver $paymentMethods)
    {
        $this->registerDashboard();
        $this->registerGeneral();
        $this->registerGeneralDetails();
        $this->registerLaboratory();
        $this->registerRadiology();
        $this->registerPharmacy();
        $this->registerFinancial();
    }

    private function registerDashboard(): void
    {
        $this->register(new ReportDefinition(
            key: 'dashboard',
            label: 'Reports dashboard',
            query: function (ReportFilter $filter): array {
                [$start, $end] = $filter->dateRange();

                $checkIns = $filter->applyBranchScope(CheckIn::query(), 'check_ins.branch_id');
                $payments = Payment::query()->join('billings', 'payments.billing_id', '=', 'billings.id');
                $filter->applyBranchScope($payments, 'billings.branch_id');

                return [
                    'check_ins_today' => $checkIns->whereBetween('check_ins.check_in_date', [$start, $end])->count(),
                    'revenue_today' => $payments->whereBetween('payments.created_at', [$start, $end])->sum('payments.paying_amount'),
                    'total_patients' => $filter->applyBranchScope(Patient::query(), 'patients.branch_id')->count(),
                ];
            },
            columns: ['Metric', 'Value'],
            view: 'reports.index',
        ));
    }

    private function registerGeneral(): void
    {
        $this->register(new ReportDefinition(
            key: 'general',
            label: 'General report',
            query: function (ReportFilter $filter): array {
                [$start, $end] = $filter->dateRange();

                $patients = $filter->applyBranchScope(Patient::query(), 'patients.branch_id');
                $checkIns = $filter->applyBranchScope(CheckIn::query(), 'check_ins.branch_id');
                $billings = $filter->applyBranchScope(Billing::query(), 'billings.branch_id');
                $payments = Payment::query()->join('billings', 'payments.billing_id', '=', 'billings.id');
                $filter->applyBranchScope($payments, 'billings.branch_id');

                return [
                    'total_patients' => (clone $patients)->whereBetween('patients.created_at', [$start, $end])->count(),
                    'total_check_ins' => (clone $checkIns)->whereBetween('check_ins.check_in_date', [$start, $end])->count(),
                    'total_revenue' => $payments->whereBetween('payments.created_at', [$start, $end])->sum('payments.paying_amount'),
                    'total_billings' => (clone $billings)->whereBetween('billings.created_at', [$start, $end])->sum('billings.amount'),
                    'outstanding_balance' => (clone $billings)->unsettled()->sum('billings.amount'),
                    'patients_by_gender' => (clone $patients)->selectRaw('patients.gender, COUNT(*) as count')
                        ->whereBetween('patients.created_at', [$start, $end])
                        ->groupBy('patients.gender')
                        ->get(),
                    'daily_check_ins' => (clone $checkIns)->selectRaw('DATE(check_ins.check_in_date) as date, COUNT(*) as count')
                        ->whereBetween('check_ins.check_in_date', [$start, $end])
                        ->groupBy('date')
                        ->orderBy('date')
                        ->get(),
                ];
            },
            columns: ['Metric', 'Value'],
            view: 'reports.general',
        ));
    }

    private function registerGeneralDetails(): void
    {
        $this->register(new ReportDefinition(
            key: 'general.visits',
            label: 'Visits',
            query: function (ReportFilter $filter): LengthAwarePaginator {
                [$start, $end] = $filter->dateRange();

                $query = CheckIn::query()
                    ->join('patients', 'check_ins.patient_id', '=', 'patients.id')
                    ->leftJoin('users', 'patients.user_id', '=', 'users.id')
                    ->leftJoin('clinics', 'check_ins.clinic_id', '=', 'clinics.id')
                    ->leftJoin('specialties', 'check_ins.specialty_id', '=', 'specialties.id')
                    ->select([
                        'check_ins.id as id',
                        'check_ins.check_in_date',
                        'check_ins.status',
                        'patients.hospital_no',
                        'users.firstname',
                        'users.lastname',
                        'clinics.name as clinic_name',
                        'specialties.name as specialty_name',
                    ]);

                $filter->applyBranchScope($query, 'check_ins.branch_id');
                $query->whereBetween('check_ins.check_in_date', [$start, $end]);
                $this->applyFilters($query, $filter, [
                    'clinic_id' => 'check_ins.clinic_id',
                    'specialty_id' => 'check_ins.specialty_id',
                    'status' => 'check_ins.status',
                ]);

                return $this->paginate($query->orderByDesc('check_ins.check_in_date'), $filter);
            },
            columns: ['Date', 'Patient', 'Hospital No', 'Clinic', 'Specialty', 'Status'],
        ));

        $this->register(new ReportDefinition(
            key: 'general.registrations',
            label: 'Registrations',
            query: function (ReportFilter $filter): LengthAwarePaginator {
                [$start, $end] = $filter->dateRange();

                $query = Patient::query()
                    ->leftJoin('users', 'patients.user_id', '=', 'users.id')
                    ->leftJoin('hmo_plans', 'patients.hmo_plan_id', '=', 'hmo_plans.id')
                    ->leftJoin('hmo_groups', 'hmo_plans.hmo_id', '=', 'hmo_groups.id')
                    ->select([
                        'patients.id as id',
                        'patients.created_at',
                        'patients.hospital_no',
                        'patients.gender',
                        'patients.member_no',
                        'patients.dependent',
                        'users.firstname',
                        'users.lastname',
                        'hmo_plans.name as plan_name',
                        'hmo_groups.name as hmo_name',
                    ]);

                $filter->applyBranchScope($query, 'patients.branch_id');
                $query->whereBetween('patients.created_at', [$start, $end]);
                $this->applyFilters($query, $filter, [
                    'gender' => 'patients.gender',
                    'plan_id' => 'patients.hmo_plan_id',
                ]);

                return $this->paginate($query->orderByDesc('patients.created_at'), $filter);
            },
            columns: ['Registered', 'Patient', 'Hospital No', 'Gender', 'Plan', 'HMO', 'Member No'],
        ));

        $this->register(new ReportDefinition(
            key: 'general.diagnoses',
            label: 'Diagnoses',
            query: function (ReportFilter $filter): LengthAwarePaginator {
                [$start, $end] = $filter->dateRange();

                $query = Diagnosis::query()
                    ->join('patients', 'diagnoses.patient_id', '=', 'patients.id')
                    ->leftJoin('users', 'patients.user_id', '=', 'users.id')
                    ->leftJoin('icd10s', 'diagnoses.icd_10_id', '=', 'icd10s.id')
                    ->select([
                        'diagnoses.id as id',
                        'diagnoses.created_at',
                        'diagnoses.status',
                        'diagnoses.notes',
                        'patients.gender',
                        'patients.hospital_no',
                        'users.firstname',
                        'users.lastname',
                        'icd10s.number as icd_code',
                        'icd10s.name as diagnosis_name',
                    ]);

                // Diagnosis is not BranchAware: scope through the patient.
                $filter->applyBranchScope($query, 'patients.branch_id');
                $query->whereBetween('diagnoses.created_at', [$start, $end]);
                $this->applyFilters($query, $filter, [
                    'gender' => 'patients.gender',
                    'diagnosis_id' => 'diagnoses.icd_10_id',
                    'status' => 'diagnoses.status',
                ]);

                return $this->paginate($query->orderByDesc('diagnoses.created_at'), $filter);
            },
            columns: ['Recorded', 'Patient', 'Gender', 'Diagnosis', 'Code', 'Status'],
        ));

        $this->register(new ReportDefinition(
            key: 'general.vitals',
            label: 'Vitals',
            query: function (ReportFilter $filter): LengthAwarePaginator {
                [$start, $end] = $filter->dateRange();

                $query = VitalReading::query()
                    ->join('patients', 'vital_readings.patient_id', '=', 'patients.id')
                    ->leftJoin('users', 'patients.user_id', '=', 'users.id')
                    ->leftJoin('vital_references', 'vital_readings.vital_reference_id', '=', 'vital_references.id')
                    ->select([
                        'vital_readings.id as id',
                        'vital_readings.created_at',
                        'vital_readings.value',
                        'patients.gender',
                        'patients.hospital_no',
                        'users.firstname',
                        'users.lastname',
                        'vital_references.name as vital_name',
                        'vital_references.unit',
                        'vital_references.min_value',
                        'vital_references.max_value',
                        DB::raw('CASE WHEN vital_references.min_value IS NULL OR vital_references.max_value IS NULL
                            OR CAST(vital_readings.value AS REAL) BETWEEN vital_references.min_value AND vital_references.max_value
                            THEN 0 ELSE 1 END as is_abnormal'),
                    ]);

                // VitalReading is not BranchAware: scope through the patient.
                $filter->applyBranchScope($query, 'patients.branch_id');
                $query->whereBetween('vital_readings.created_at', [$start, $end]);
                $this->applyFilters($query, $filter, [
                    'gender' => 'patients.gender',
                    'vital_reference_id' => 'vital_readings.vital_reference_id',
                ]);

                if ($filter->has('abnormal')) {
                    $abnormal = $filter->get('abnormal') === '1' ? 1 : 0;
                    $query->whereRaw("CASE WHEN vital_references.min_value IS NULL OR vital_references.max_value IS NULL
                        OR CAST(vital_readings.value AS REAL) BETWEEN vital_references.min_value AND vital_references.max_value
                        THEN 0 ELSE 1 END = ?", [$abnormal]);
                }

                return $this->paginate($query->orderByDesc('vital_readings.created_at'), $filter);
            },
            columns: ['Recorded', 'Patient', 'Gender', 'Vital', 'Value', 'Range', 'Flag'],
        ));

        $this->register(new ReportDefinition(
            key: 'general.admissions',
            label: 'Admissions',
            query: function (ReportFilter $filter): LengthAwarePaginator {
                [$start, $end] = $filter->dateRange();

                $query = Admission::query()
                    ->join('patients', 'admissions.patient_id', '=', 'patients.id')
                    ->leftJoin('users as patient_users', 'patients.user_id', '=', 'patient_users.id')
                    ->leftJoin('users as consultants', 'admissions.consultant_id', '=', 'consultants.id')
                    ->leftJoin('wards', 'admissions.ward_id', '=', 'wards.id')
                    ->select([
                        'admissions.id as id',
                        'admissions.admission_no',
                        'admissions.admitted_at',
                        'admissions.discharged_at',
                        'admissions.status',
                        'admissions.outcome',
                        'patients.hospital_no',
                        'patient_users.firstname',
                        'patient_users.lastname',
                        'consultants.firstname as consultant_firstname',
                        'consultants.lastname as consultant_lastname',
                        'wards.name as ward_name',
                    ]);

                $filter->applyBranchScope($query, 'admissions.branch_id');
                $query->whereBetween('admissions.admitted_at', [$start, $end]);
                $this->applyFilters($query, $filter, [
                    'ward_id' => 'admissions.ward_id',
                    'outcome' => 'admissions.outcome',
                    'status' => 'admissions.status',
                ]);

                return $this->paginate($query->orderByDesc('admissions.admitted_at'), $filter);
            },
            columns: ['Admission No', 'Patient', 'Ward', 'Consultant', 'Admitted', 'Discharged', 'Status', 'Outcome'],
        ));

        $this->register(new ReportDefinition(
            key: 'general.consultations',
            label: 'Consultations',
            query: function (ReportFilter $filter): LengthAwarePaginator {
                [$start, $end] = $filter->dateRange();

                $query = OnlineConsultation::query()
                    ->join('patients', 'online_consultations.patient_id', '=', 'patients.id')
                    ->leftJoin('users as patient_users', 'patients.user_id', '=', 'patient_users.id')
                    ->leftJoin('users as doctors', 'online_consultations.doctor_id', '=', 'doctors.id')
                    ->leftJoin('specialties', 'online_consultations.specialty_id', '=', 'specialties.id')
                    ->select([
                        'online_consultations.id as id',
                        'online_consultations.consultation_type',
                        'online_consultations.subject',
                        'online_consultations.status',
                        'patients.hospital_no',
                        'patient_users.firstname',
                        'patient_users.lastname',
                        'doctors.firstname as doctor_firstname',
                        'doctors.lastname as doctor_lastname',
                        'specialties.name as specialty_name',
                        DB::raw('COALESCE(online_consultations.scheduled_at, online_consultations.created_at) as consultation_at'),
                    ]);

                // OnlineConsultation is not BranchAware: scope through the patient.
                $filter->applyBranchScope($query, 'patients.branch_id');
                $query->whereRaw('COALESCE(online_consultations.scheduled_at, online_consultations.created_at) BETWEEN ? AND ?', [
                    $start->toDateTimeString(),
                    $end->toDateTimeString(),
                ]);
                $this->applyFilters($query, $filter, [
                    'specialty_id' => 'online_consultations.specialty_id',
                    'doctor_id' => 'online_consultations.doctor_id',
                    'status' => 'online_consultations.status',
                ]);

                return $this->paginate($query->orderByDesc('consultation_at'), $filter);
            },
            columns: ['Date', 'Patient', 'Specialty', 'Type', 'Subject', 'Doctor', 'Status'],
        ));
    }

    private function registerLaboratory(): void
    {
        $this->register(new ReportDefinition(
            key: 'laboratory',
            label: 'Laboratory report',
            query: function (ReportFilter $filter): array {
                [$start, $end] = $filter->dateRange();

                $base = LabRequest::query()
                    ->join('lab_tests', 'lab_requests.test_id', '=', 'lab_tests.id')
                    ->leftJoin('lab_categories', 'lab_tests.lab_category_id', '=', 'lab_categories.id')
                    ->leftJoin('patients', 'lab_requests.patient_id', '=', 'patients.id')
                    ->leftJoin('users', 'patients.user_id', '=', 'users.id')
                    ->whereBetween('lab_requests.created_at', [$start, $end]);
                $filter->applyBranchScope($base, 'lab_requests.branch_id');
                $this->applyFilters($base, $filter, [
                    'category' => 'lab_categories.id',
                    'test_id' => 'lab_requests.test_id',
                    'status' => 'lab_requests.status',
                    'priority' => 'lab_requests.priority',
                ]);

                $detail = (clone $base)
                    ->select([
                        'lab_requests.id as id',
                        'lab_requests.created_at',
                        'lab_requests.request_ref',
                        'lab_requests.priority',
                        'lab_requests.status',
                        'patients.hospital_no',
                        'users.firstname',
                        'users.lastname',
                        'lab_tests.name as test_name',
                        'lab_categories.name as category_name',
                    ])
                    ->orderByDesc('lab_requests.created_at');

                return [
                    'total_requests' => (clone $base)->count(),
                    'completed_requests' => (clone $base)->where('lab_requests.status', 'Completed')->count(),
                    'pending_requests' => (clone $base)->where('lab_requests.status', 'Pending')->count(),
                    'requests_by_test' => (clone $base)
                        ->select('lab_tests.name as test_name', DB::raw('COUNT(*) as count'))
                        ->groupBy('lab_tests.id', 'lab_tests.name')
                        ->orderByDesc('count')
                        ->get(),
                    'requests_by_priority' => (clone $base)
                        ->select('lab_requests.priority', DB::raw('COUNT(*) as count'))
                        ->groupBy('lab_requests.priority')
                        ->get(),
                    'requests_by_status' => (clone $base)
                        ->select('lab_requests.status', DB::raw('COUNT(*) as count'))
                        ->groupBy('lab_requests.status')
                        ->get(),
                    'rows' => $this->paginate($detail, $filter),
                ];
            },
            columns: ['Requested', 'Ref', 'Patient', 'Test', 'Category', 'Priority', 'Status'],
            view: 'reports.laboratory',
        ));
    }

    private function registerRadiology(): void
    {
        $this->register(new ReportDefinition(
            key: 'radiology',
            label: 'Radiology report',
            query: function (ReportFilter $filter): array {
                [$start, $end] = $filter->dateRange();

                $base = RadiologyRequest::query()
                    ->join('radiology_tests', 'radiology_requests.radiology_test_id', '=', 'radiology_tests.id')
                    ->leftJoin('radiology_categories', 'radiology_tests.radiology_category_id', '=', 'radiology_categories.id')
                    ->leftJoin('patients', 'radiology_requests.patient_id', '=', 'patients.id')
                    ->leftJoin('users', 'patients.user_id', '=', 'users.id')
                    ->whereBetween('radiology_requests.created_at', [$start, $end]);
                $filter->applyBranchScope($base, 'radiology_requests.branch_id');
                $this->applyFilters($base, $filter, [
                    'category' => 'radiology_categories.id',
                    'test_id' => 'radiology_requests.radiology_test_id',
                    'status' => 'radiology_requests.status',
                    'priority' => 'radiology_requests.priority',
                ]);

                $detail = (clone $base)
                    ->select([
                        'radiology_requests.id as id',
                        'radiology_requests.created_at',
                        'radiology_requests.request_ref',
                        'radiology_requests.priority',
                        'radiology_requests.status',
                        'patients.hospital_no',
                        'users.firstname',
                        'users.lastname',
                        'radiology_tests.name as test_name',
                        'radiology_categories.name as category_name',
                    ])
                    ->orderByDesc('radiology_requests.created_at');

                return [
                    'total_requests' => (clone $base)->count(),
                    'completed_requests' => (clone $base)->where('radiology_requests.status', 'Completed')->count(),
                    'pending_requests' => (clone $base)->where('radiology_requests.status', 'Pending')->count(),
                    'requests_by_test' => (clone $base)
                        ->select('radiology_tests.name as test_name', DB::raw('COUNT(*) as count'))
                        ->groupBy('radiology_tests.id', 'radiology_tests.name')
                        ->orderByDesc('count')
                        ->get(),
                    'requests_by_priority' => (clone $base)
                        ->select('radiology_requests.priority', DB::raw('COUNT(*) as count'))
                        ->groupBy('radiology_requests.priority')
                        ->get(),
                    'requests_by_status' => (clone $base)
                        ->select('radiology_requests.status', DB::raw('COUNT(*) as count'))
                        ->groupBy('radiology_requests.status')
                        ->get(),
                    'rows' => $this->paginate($detail, $filter),
                ];
            },
            columns: ['Requested', 'Ref', 'Patient', 'Test', 'Category', 'Priority', 'Status'],
            view: 'reports.radiology',
        ));
    }

    private function registerPharmacy(): void
    {
        $this->register(new ReportDefinition(
            key: 'pharmacy',
            label: 'Pharmacy report',
            query: function (ReportFilter $filter): array {
                [$start, $end] = $filter->dateRange();

                $base = DrugRequest::query()
                    ->leftJoin('drug_generics', 'drug_requests.generic_id', '=', 'drug_generics.id')
                    ->leftJoin('drugs', 'drug_requests.drug_id', '=', 'drugs.id')
                    ->leftJoin('pharmacy_stores', 'drug_requests.store_id', '=', 'pharmacy_stores.id')
                    ->leftJoin('patients', 'drug_requests.patient_id', '=', 'patients.id')
                    ->leftJoin('users', 'patients.user_id', '=', 'users.id')
                    ->whereBetween('drug_requests.created_at', [$start, $end]);
                $filter->applyBranchScope($base, 'drug_requests.branch_id');
                $this->applyFilters($base, $filter, [
                    'status' => 'drug_requests.status',
                    'store_id' => 'drug_requests.store_id',
                    'plan_id' => 'patients.hmo_plan_id',
                ]);

                $detail = (clone $base)
                    ->select([
                        'drug_requests.id as id',
                        'drug_requests.created_at',
                        'drug_requests.quantity',
                        'drug_requests.fulfilled_quantity',
                        'drug_requests.status',
                        'patients.hospital_no',
                        'users.firstname',
                        'users.lastname',
                        DB::raw('COALESCE(drug_generics.name, drugs.name) as drug_name'),
                        'pharmacy_stores.name as store_name',
                    ])
                    ->orderByDesc('drug_requests.created_at');

                return [
                    'total_requests' => (clone $base)->count(),
                    'pending_requests' => (clone $base)->where('drug_requests.status', 'pending')->count(),
                    'packaged_requests' => (clone $base)->where('drug_requests.status', 'packaged')->count(),
                    'done_requests' => (clone $base)->where('drug_requests.status', 'done')->count(),
                    'cancelled_requests' => (clone $base)->where('drug_requests.status', 'cancelled')->count(),
                    'dispensed_requests' => (clone $base)->where('drug_requests.status', 'dispensed')->count(),
                    'total_quantity' => (clone $base)->sum('drug_requests.quantity'),
                    'requests_by_drug' => (clone $base)
                        ->select(DB::raw('COALESCE(drug_generics.name, drugs.name) as drug_name'), DB::raw('COUNT(*) as count'), DB::raw('SUM(drug_requests.quantity) as total_quantity'))
                        ->groupBy('drug_name')
                        ->orderByDesc('count')
                        ->get(),
                    'requests_by_status' => (clone $base)
                        ->select('drug_requests.status', DB::raw('COUNT(*) as count'))
                        ->groupBy('drug_requests.status')
                        ->get(),
                    'rows' => $this->paginate($detail, $filter),
                ];
            },
            columns: ['Requested', 'Patient', 'Drug', 'Qty', 'Fulfilled', 'Store', 'Status'],
            view: 'reports.pharmacy',
        ));

        // Low stock is a current snapshot, not a date-bounded series.
        $this->register(new ReportDefinition(
            key: 'pharmacy.low_stock',
            label: 'Low stock',
            query: function (ReportFilter $filter): LengthAwarePaginator {
                $stock = DB::table('drug_batches')
                    ->select('drug_id', DB::raw('SUM(quantity) as available_stock'))
                    ->where('quantity', '>', 0)
                    ->where('expiry_date', '>', now()->toDateString())
                    ->groupBy('drug_id');
                $filter->applyBranchScope($stock, 'drug_batches.branch_id');

                if ($filter->has('store_id')) {
                    $stock->where('store_id', $filter->get('store_id'));
                }

                $query = DB::table('drugs')
                    ->joinSub($stock, 'stock', fn ($join) => $join->on('drugs.id', '=', 'stock.drug_id'))
                    ->where('drugs.is_active', true)
                    // threshold is stored as text on some installs; cast it so
                    // SQLite and MySQL compare like with like.
                    ->whereRaw('stock.available_stock <= CAST(drugs.threshold AS REAL)')
                    ->select([
                        'drugs.id as id',
                        'drugs.name as drug_name',
                        'drugs.threshold',
                        'stock.available_stock',
                    ])
                    ->orderBy('stock.available_stock');

                return $this->paginate($query, $filter);
            },
            columns: ['Drug', 'Available', 'Threshold'],
        ));

        $this->register(new ReportDefinition(
            key: 'pharmacy.expired',
            label: 'Expired drugs',
            query: function (ReportFilter $filter): LengthAwarePaginator {
                $query = DrugBatch::query()
                    ->join('drugs', 'drug_batches.drug_id', '=', 'drugs.id')
                    ->leftJoin('pharmacy_stores', 'drug_batches.store_id', '=', 'pharmacy_stores.id')
                    ->where('drug_batches.expiry_date', '<', now()->toDateString())
                    ->select([
                        'drug_batches.id as id',
                        'drug_batches.batch_number',
                        'drug_batches.quantity',
                        'drug_batches.expiry_date',
                        'drugs.name as drug_name',
                        'pharmacy_stores.name as store_name',
                    ]);

                $filter->applyBranchScope($query, 'drug_batches.branch_id');
                if ($filter->has('store_id')) {
                    $query->where('drug_batches.store_id', $filter->get('store_id'));
                }

                return $this->paginate($query->orderBy('drug_batches.expiry_date'), $filter);
            },
            columns: ['Drug', 'Batch', 'Store', 'Quantity', 'Expired On'],
        ));

        $this->register(new ReportDefinition(
            key: 'pharmacy.stock',
            label: 'Stock by store',
            query: function (ReportFilter $filter): LengthAwarePaginator {
                $query = DrugBatch::query()
                    ->join('drugs', 'drug_batches.drug_id', '=', 'drugs.id')
                    ->leftJoin('pharmacy_stores', 'drug_batches.store_id', '=', 'pharmacy_stores.id')
                    ->where('drug_batches.quantity', '>', 0)
                    ->select([
                        'drug_batches.id as id',
                        'drug_batches.batch_number',
                        'drug_batches.quantity',
                        'drug_batches.expiry_date',
                        'drugs.name as drug_name',
                        'pharmacy_stores.name as store_name',
                        DB::raw('drug_batches.quantity * COALESCE(drugs.selling_price, drugs.price, 0) as stock_value'),
                    ]);

                $filter->applyBranchScope($query, 'drug_batches.branch_id');
                if ($filter->has('store_id')) {
                    $query->where('drug_batches.store_id', $filter->get('store_id'));
                }

                return $this->paginate($query->orderBy('pharmacy_stores.name'), $filter);
            },
            columns: ['Store', 'Drug', 'Batch', 'Quantity', 'Expiry', 'Value'],
        ));
    }

    /**
     * Financial reports all start from the same payment query. Building it in
     * one place is what keeps the revenue page, its cash-point breakdown, the
     * cashier view and every export on the same branch/date/filter semantics.
     */
    private function paymentsBase(ReportFilter $filter): Builder
    {
        [$start, $end] = $filter->dateRange();

        $query = Payment::query()
            ->join('billings', 'payments.billing_id', '=', 'billings.id')
            ->leftJoin('cash_points', 'payments.cashpoint_id', '=', 'cash_points.id')
            ->leftJoin('branches', 'billings.branch_id', '=', 'branches.id')
            ->whereBetween('payments.created_at', [$start, $end]);

        $filter->applyBranchScope($query, 'billings.branch_id');

        if ($filter->has('cashpoint_id')) {
            $query->where('payments.cashpoint_id', $filter->get('cashpoint_id'));
        }

        if ($filter->has('service')) {
            $query->where('billings.service', 'LIKE', $filter->get('service').'%');
        }

        if ($filter->has('payment_method_id')) {
            $this->paymentMethods->applyFilter(
                $query,
                'payments.payment_method',
                $filter->get('payment_method_id'),
            );
        }

        return $query;
    }

    private function registerFinancial(): void
    {
        $this->register(new ReportDefinition(
            key: 'billing',
            label: 'Billing overview',
            query: function (ReportFilter $filter): array {
                [$start, $end] = $filter->dateRange();

                $billingBase = Billing::query()
                    ->leftJoin('patients', 'patients.id', '=', 'billings.user_id')
                    ->leftJoin('users', 'patients.user_id', '=', 'users.id')
                    ->leftJoin('branches', 'billings.branch_id', '=', 'branches.id')
                    ->whereBetween('billings.created_at', [$start, $end]);

                $filter->applyBranchScope($billingBase, 'billings.branch_id');

                if ($filter->has('status')) {
                    $billingBase->where('billings.status', $filter->get('status'));
                }

                if ($filter->has('service')) {
                    $billingBase->where('billings.service', 'LIKE', $filter->get('service').'%');
                }

                if ($filter->has('plan_id')) {
                    $billingBase->where('billings.plan_id', $filter->get('plan_id'));
                }

                $paymentBase = $this->paymentsBase($filter);

                $methodRows = (clone $paymentBase)
                    ->selectRaw('payments.payment_method, SUM(payments.paying_amount) as total, COUNT(*) as count')
                    ->groupBy('payments.payment_method')
                    ->get();

                $rows = (clone $billingBase)
                    ->select([
                        'billings.id as id',
                        'billings.created_at',
                        'billings.bill_ref',
                        'billings.service',
                        'billings.amount',
                        'billings.payable_amount',
                        'billings.status',
                        'billings.branch_id',
                        'branches.name as branch_name',
                        'patients.hospital_no',
                        'users.firstname',
                        'users.lastname',
                    ])
                    ->orderByDesc('billings.created_at');

                return [
                    'total_billings' => (clone $billingBase)->sum('billings.amount'),
                    'total_payments' => (clone $paymentBase)->sum('payments.paying_amount'),
                    'outstanding_balance' => $filter
                        ->applyBranchScope(Billing::query(), 'billings.branch_id')
                        ->unsettled()
                        ->sum('billings.amount'),
                    'paid_billings' => (clone $billingBase)
                        ->where('billings.status', Billing::STATUS_PAID)
                        ->sum('billings.amount'),
                    'unpaid_billings' => (clone $billingBase)->unsettled()->sum('billings.amount'),
                    'billings_by_service' => (clone $billingBase)
                        ->selectRaw('billings.service, SUM(billings.amount) as total, COUNT(*) as count')
                        ->groupBy('billings.service')
                        ->orderByDesc('total')
                        ->get(),
                    'payments_by_method' => $this->paymentMethods->consolidate($methodRows),
                    'daily_revenue' => (clone $paymentBase)
                        ->selectRaw('DATE(payments.created_at) as date, SUM(payments.paying_amount) as total')
                        ->groupBy('date')
                        ->orderBy('date')
                        ->get(),
                    'rows' => $this->paginate($rows, $filter),
                ];
            },
            columns: ['Date', 'Ref', 'Patient', 'Service', 'Amount', 'Status'],
            view: 'reports.billing',
        ));

        $this->register(new ReportDefinition(
            key: 'revenue',
            label: 'Revenue report',
            query: function (ReportFilter $filter): array {
                $base = $this->paymentsBase($filter);

                $methodRows = (clone $base)
                    ->selectRaw('payments.payment_method, SUM(payments.paying_amount) as total, COUNT(*) as count')
                    ->groupBy('payments.payment_method')
                    ->get();

                $rows = (clone $base)
                    ->select([
                        'payments.id as id',
                        'payments.created_at',
                        'payments.bill_ref',
                        'payments.paying_amount',
                        'payments.payment_method',
                        'payments.cashpoint_id',
                        'cash_points.name as cashpoint_name',
                        'billings.service',
                        'branches.name as branch_name',
                    ])
                    ->orderByDesc('payments.created_at');

                return [
                    'total_revenue' => (clone $base)->sum('payments.paying_amount'),
                    'daily_revenue' => (clone $base)
                        ->selectRaw('DATE(payments.created_at) as date, SUM(payments.paying_amount) as total')
                        ->groupBy('date')
                        ->orderBy('date')
                        ->get(),
                    'revenue_by_method' => $this->paymentMethods->consolidate($methodRows),
                    'revenue_by_cashpoint' => (clone $base)
                        ->selectRaw('payments.cashpoint_id, cash_points.name as cashpoint_name, SUM(payments.paying_amount) as total, COUNT(*) as count')
                        ->groupBy('payments.cashpoint_id', 'cash_points.name')
                        ->orderByDesc('total')
                        ->get(),
                    'revenue_by_service' => (clone $base)
                        ->selectRaw('billings.service, SUM(payments.paying_amount) as total, COUNT(*) as count')
                        ->groupBy('billings.service')
                        ->orderByDesc('total')
                        ->get(),
                    'rows' => $this->withMethodNames($this->paginate($rows, $filter)),
                ];
            },
            columns: ['Date', 'Ref', 'Patient', 'Service', 'Cash Point', 'Method', 'Amount'],
            view: 'reports.revenue',
        ));

        $this->register(new ReportDefinition(
            key: 'cashpoint-revenue',
            label: 'Cash point revenue',
            query: function (ReportFilter $filter): array {
                $base = $this->paymentsBase($filter);

                $methodRows = (clone $base)
                    ->selectRaw('payments.cashpoint_id, cash_points.name as cashpoint_name, payments.payment_method, SUM(payments.paying_amount) as total, COUNT(*) as count')
                    ->groupBy('payments.cashpoint_id', 'cash_points.name', 'payments.payment_method')
                    ->get();

                $rows = (clone $base)
                    ->select([
                        'payments.id as id',
                        'payments.created_at',
                        'payments.bill_ref',
                        'payments.paying_amount',
                        'payments.payment_method',
                        'payments.cashpoint_id',
                        'cash_points.name as cashpoint_name',
                        'billings.service',
                        'branches.name as branch_name',
                    ])
                    ->orderByDesc('payments.created_at');

                return [
                    'total_revenue' => (clone $base)->sum('payments.paying_amount'),
                    'revenue_by_cashpoint' => (clone $base)
                        ->selectRaw('payments.cashpoint_id, cash_points.name as cashpoint_name, SUM(payments.paying_amount) as total, COUNT(*) as count')
                        ->groupBy('payments.cashpoint_id', 'cash_points.name')
                        ->orderByDesc('total')
                        ->get(),
                    'daily_by_cashpoint' => (clone $base)
                        ->selectRaw('payments.cashpoint_id, cash_points.name as cashpoint_name, DATE(payments.created_at) as date, SUM(payments.paying_amount) as total, COUNT(*) as count')
                        ->groupBy('payments.cashpoint_id', 'cash_points.name', 'date')
                        ->orderBy('date')
                        ->get(),
                    'method_by_cashpoint' => $methodRows
                        ->groupBy('cashpoint_id')
                        ->flatMap(function (Collection $group) {
                            return $this->paymentMethods->consolidate($group)->map(function ($row) use ($group) {
                                $row->cashpoint_id = $group->first()->cashpoint_id;
                                $row->cashpoint_name = $group->first()->cashpoint_name;

                                return $row;
                            });
                        })
                        ->values(),
                    'rows' => $this->withMethodNames($this->paginate($rows, $filter)),
                ];
            },
            columns: ['Date', 'Ref', 'Patient', 'Service', 'Cash Point', 'Method', 'Amount'],
            view: 'reports.cashpoint-revenue',
        ));

        $this->register(new ReportDefinition(
            key: 'cashier-end-of-day',
            label: 'Cashier end of day',
            query: function (ReportFilter $filter): array {
                $base = $this->paymentsBase($filter)
                    ->join('users', 'payments.user_id', '=', 'users.id');

                if ($filter->has('user_id')) {
                    $base->where('payments.user_id', $filter->get('user_id'));
                }

                $methodRows = (clone $base)
                    ->selectRaw('payments.payment_method, SUM(payments.paying_amount) as total, COUNT(*) as count')
                    ->groupBy('payments.payment_method')
                    ->get();

                $rows = (clone $base)
                    ->select([
                        'payments.id as id',
                        'payments.created_at',
                        'payments.bill_ref',
                        'payments.paying_amount',
                        'payments.payment_method',
                        'payments.cashpoint_id',
                        'payments.user_id',
                        'cash_points.name as cashpoint_name',
                        'users.firstname',
                        'users.lastname',
                        'billings.service',
                        'branches.name as branch_name',
                    ])
                    ->orderByDesc('payments.created_at');

                return [
                    'date' => $filter->start->toDateString(),
                    'total_revenue' => (clone $base)->sum('payments.paying_amount'),
                    'cashier_summary' => (clone $base)
                        ->selectRaw('payments.user_id, users.firstname, users.lastname, payments.cashpoint_id, cash_points.name as cashpoint_name, SUM(payments.paying_amount) as total, COUNT(*) as count')
                        ->groupBy('payments.user_id', 'users.firstname', 'users.lastname', 'payments.cashpoint_id', 'cash_points.name')
                        ->get(),
                    'method_breakdown' => $this->paymentMethods->consolidate($methodRows),
                    'rows' => $this->withMethodNames($this->paginate($rows, $filter)),
                ];
            },
            columns: ['Time', 'Ref', 'Patient', 'Service', 'Cashier', 'Cash Point', 'Method', 'Amount'],
            view: 'reports.cashier-end-of-day',
        ));

        $this->register(new ReportDefinition(
            key: 'billing.cancelled',
            label: 'Cancelled bills',
            query: function (ReportFilter $filter): array {
                [$start, $end] = $filter->dateRange();

                // There is no cancelled_at column; a void flip updates
                // updated_at, so that is the closest available cancellation time.
                $base = Billing::query()
                    ->leftJoin('patients', 'patients.id', '=', 'billings.user_id')
                    ->leftJoin('users', 'patients.user_id', '=', 'users.id')
                    ->leftJoin('branches', 'billings.branch_id', '=', 'branches.id')
                    ->where('billings.status', Billing::STATUS_VOID)
                    ->whereBetween('billings.updated_at', [$start, $end]);

                $filter->applyBranchScope($base, 'billings.branch_id');

                if ($filter->has('service')) {
                    $base->where('billings.service', 'LIKE', $filter->get('service').'%');
                }

                if ($filter->has('plan_id')) {
                    $base->where('billings.plan_id', $filter->get('plan_id'));
                }

                $rows = (clone $base)
                    ->select([
                        'billings.id as id',
                        'billings.updated_at as cancelled_at',
                        'billings.bill_ref',
                        'billings.service',
                        'billings.amount',
                        'billings.payable_amount',
                        'billings.written_off_amount',
                        'billings.cancelled_reason',
                        'billings.status',
                        'billings.branch_id',
                        'branches.name as branch_name',
                        'patients.hospital_no',
                        'users.firstname',
                        'users.lastname',
                    ])
                    ->orderByDesc('billings.updated_at');

                return [
                    'total_cancelled' => (clone $base)->count('billings.id'),
                    'total_amount' => (clone $base)->sum('billings.amount'),
                    'total_written_off' => (clone $base)->sum('billings.written_off_amount'),
                    'cancelled_by_service' => (clone $base)
                        ->selectRaw('billings.service, COUNT(*) as count, SUM(billings.amount) as total')
                        ->groupBy('billings.service')
                        ->orderByDesc('total')
                        ->get(),
                    'rows' => $this->paginate($rows, $filter),
                ];
            },
            columns: ['Cancelled', 'Ref', 'Patient', 'Service', 'Amount', 'Written Off', 'Reason', 'Status'],
            view: 'reports.cancelled-bills',
        ));

        $this->register(new ReportDefinition(
            key: 'billing.enrollees',
            label: 'Insurance enrollees',
            query: function (ReportFilter $filter): array {
                // A current roster, not a date-bound series.
                $base = Patient::query()
                    ->join('hmo_plans', 'patients.hmo_plan_id', '=', 'hmo_plans.id')
                    ->leftJoin('hmo_groups', 'hmo_plans.hmo_id', '=', 'hmo_groups.id')
                    ->leftJoin('users', 'patients.user_id', '=', 'users.id')
                    ->leftJoin('branches', 'patients.branch_id', '=', 'branches.id')
                    ->whereNotNull('patients.hmo_plan_id');

                $filter->applyBranchScope($base, 'patients.branch_id');

                $this->applyFilters($base, $filter, [
                    'plan_id' => 'patients.hmo_plan_id',
                    'dependent' => 'patients.dependent',
                ]);

                $rows = (clone $base)
                    ->select([
                        'patients.id as id',
                        'patients.hospital_no',
                        'patients.member_no',
                        'patients.dependent',
                        'patients.plan_valid_from',
                        'patients.plan_valid_to',
                        'patients.branch_id',
                        'branches.name as branch_name',
                        'users.firstname',
                        'users.lastname',
                        'hmo_plans.name as plan_name',
                        'hmo_groups.name as hmo_name',
                    ])
                    ->orderBy('hmo_groups.name')
                    ->orderBy('hmo_plans.name')
                    ->orderBy('users.lastname');

                return [
                    'total_enrollees' => (clone $base)->count('patients.id'),
                    'primary_count' => (clone $base)
                        ->whereRaw("LOWER(COALESCE(patients.dependent, 'no')) <> 'yes'")
                        ->count('patients.id'),
                    'dependent_count' => (clone $base)
                        ->whereRaw("LOWER(patients.dependent) = 'yes'")
                        ->count('patients.id'),
                    'groups' => (clone $base)
                        ->selectRaw('hmo_groups.name as hmo_name, hmo_plans.name as plan_name, COUNT(*) as count')
                        ->groupBy('hmo_groups.name', 'hmo_plans.name')
                        ->orderBy('hmo_groups.name')
                        ->orderBy('hmo_plans.name')
                        ->get(),
                    'rows' => $this->paginate($rows, $filter),
                ];
            },
            columns: ['Patient', 'Hospital No', 'Member No', 'Plan', 'HMO', 'Dependent', 'Valid From', 'Valid To'],
            view: 'reports.enrollees',
        ));
    }

    /** Attach the resolved method name to every row of a paginator. */
    private function withMethodNames(LengthAwarePaginator $paginator): LengthAwarePaginator
    {
        return $paginator->through(function ($row) {
            $row->method_name = $this->paymentMethods->name($row->payment_method ?? null);

            return $row;
        });
    }

    /** @param array<string, string> $columns filter key => qualified column */
    private function applyFilters(Builder $query, ReportFilter $filter, array $columns): void
    {
        foreach ($columns as $key => $column) {
            if ($filter->has($key)) {
                $query->where($column, $filter->get($key));
            }
        }
    }

    private function paginate(Builder|\Illuminate\Database\Query\Builder $query, ReportFilter $filter): LengthAwarePaginator
    {
        return $query->paginate($filter->perPage, ['*'], 'page', $filter->page);
    }

    /**
     * Every row of a report, using the same query the page runs.
     *
     * @return Collection<int, mixed>
     */
    public function exportRows(string $key, ReportFilter $filter): Collection
    {
        $result = $this->get($key)->run($filter->forExport());
        $rows = is_array($result) ? ($result['rows'] ?? []) : $result;

        if ($rows instanceof LengthAwarePaginator) {
            $rows = $rows->items();
        }

        return collect($rows);
    }

    public function register(ReportDefinition $definition): void
    {
        $this->definitions[$definition->key] = $definition;
    }

    public function has(string $key): bool
    {
        return isset($this->definitions[$key]);
    }

    public function get(string $key): ReportDefinition
    {
        if (!$this->has($key)) {
            throw new \InvalidArgumentException("Unknown report [{$key}].");
        }

        return $this->definitions[$key];
    }

    /** @return Collection<int, ReportDefinition> */
    public function all(): Collection
    {
        return collect(array_values($this->definitions));
    }
}
