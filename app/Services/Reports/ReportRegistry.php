<?php

namespace App\Services\Reports;

use App\Models\Admission;
use App\Models\AntenatalEnrollment;
use App\Models\AntenatalVisit;
use App\Models\Billing;
use App\Models\CheckIn;
use App\Models\DentalProcedurePerformed;
use App\Models\DentalRecord;
use App\Models\Diagnosis;
use App\Models\DrugBatch;
use App\Models\DrugRequest;
use App\Models\DialysisSession;
use App\Models\LabRequest;
use App\Models\OphthalmologyProcedurePerformed;
use App\Models\OphthalmologyRecord;
use App\Models\OnlineConsultation;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Procedure;
use App\Models\ProcedureOrder;
use App\Models\Payment;
use App\Models\RadiologistEarning;
use App\Models\RadiologistProfile;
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
        $this->registerProcedures();
        $this->registerFinancial();
        $this->registerPhase5();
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

                // Consultations have no clinic column: scope through the patient's visits.
                if ($filter->has('clinic_id')) {
                    $query->whereHas('patient.checkIns', function ($q) use ($filter) {
                        $q->where('clinic_id', $filter->get('clinic_id'));
                    });
                }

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
                    'dispensed_requests' => (clone $base)->where('drug_requests.status', 'done')->count(),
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

        $this->register(new ReportDefinition(
            key: 'pharmacy.prescribed',
            label: 'Prescribed drugs',
            query: function (ReportFilter $filter): LengthAwarePaginator {
                [$start, $end] = $filter->dateRange();

                $query = Prescription::query()
                    ->join('patients', 'prescriptions.patient_id', '=', 'patients.id')
                    ->leftJoin('users as patient_users', 'patients.user_id', '=', 'patient_users.id')
                    ->leftJoin('users as prescribers', 'prescriptions.user_id', '=', 'prescribers.id')
                    ->leftJoin('drugs', 'prescriptions.drug_id', '=', 'drugs.id')
                    ->select([
                        'prescriptions.id as id',
                        'prescriptions.created_at',
                        'prescriptions.dosage',
                        'prescriptions.frequency',
                        'prescriptions.duration',
                        'prescriptions.status',
                        'patients.hospital_no',
                        'patient_users.firstname',
                        'patient_users.lastname',
                        'drugs.name as drug_name',
                        'prescribers.firstname as prescriber_firstname',
                        'prescribers.lastname as prescriber_lastname',
                    ]);

                // Prescription is not BranchAware: scope through the patient.
                $filter->applyBranchScope($query, 'patients.branch_id');
                $query->whereBetween('prescriptions.created_at', [$start, $end]);
                $this->applyFilters($query, $filter, [
                    'status' => 'prescriptions.status',
                    'user_id' => 'prescriptions.user_id',
                ]);

                return $this->paginate($query->orderByDesc('prescriptions.created_at'), $filter);
            },
            columns: ['Prescribed', 'Patient', 'Drug', 'Dosage', 'Frequency', 'Duration', 'Prescriber', 'Status'],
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
                    ->whereRaw('stock.available_stock <= CAST(drugs.threshold AS DECIMAL(10,2))')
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

    private function registerProcedures(): void
    {
        $this->register(new ReportDefinition(
            key: 'procedures',
            label: 'Procedure report',
            query: function (ReportFilter $filter): LengthAwarePaginator {
                [$start, $end] = $filter->dateRange();

                $query = ProcedureOrder::query()
                    ->join('patients', 'procedure_orders.patient_id', '=', 'patients.id')
                    ->leftJoin('users as patient_users', 'patients.user_id', '=', 'patient_users.id')
                    ->leftJoin('users as performers', 'procedure_orders.user_id', '=', 'performers.id')
                    ->leftJoin('procedures', 'procedure_orders.procedure_id', '=', 'procedures.id')
                    ->leftJoin('icd10s', 'procedure_orders.icd_10_id', '=', 'icd10s.id')
                    ->select([
                        'procedure_orders.id as id',
                        'procedure_orders.created_at',
                        'procedure_orders.status',
                        'procedure_orders.start_time',
                        'procedure_orders.end_time',
                        'patients.hospital_no',
                        'patient_users.firstname',
                        'patient_users.lastname',
                        'procedures.name as procedure_name',
                        'icd10s.number as icd_code',
                        'icd10s.name as icd_name',
                        'performers.firstname as performer_firstname',
                        'performers.lastname as performer_lastname',
                    ]);

                $filter->applyBranchScope($query, 'procedure_orders.branch_id');
                $query->whereBetween('procedure_orders.created_at', [$start, $end]);
                $this->applyFilters($query, $filter, [
                    'status' => 'procedure_orders.status',
                    'procedure_id' => 'procedure_orders.procedure_id',
                    'user_id' => 'procedure_orders.user_id',
                ]);

                return $this->paginate($query->orderByDesc('procedure_orders.created_at'), $filter);
            },
            columns: ['Date', 'Patient', 'Procedure', 'ICD', 'Status', 'Clinician'],
            view: 'reports.procedures',
        ));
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
                [$start, $end] = $filter->dateRange();

                $base = Billing::query()
                    ->leftJoin('patients', 'patients.id', '=', 'billings.user_id')
                    ->leftJoin('users', 'patients.user_id', '=', 'users.id')
                    ->leftJoin('hmo_plans', 'billings.plan_id', '=', 'hmo_plans.id')
                    ->leftJoin('branches', 'billings.branch_id', '=', 'branches.id')
                    ->whereBetween('billings.created_at', [$start, $end]);

                $filter->applyBranchScope($base, 'billings.branch_id');

                // Revenue is every service charge raised — paid or unpaid,
                // self-pay or insurance. Voided charges only appear when the
                // status filter explicitly asks for them.
                if ($filter->has('status')) {
                    $base->where('billings.status', $filter->get('status'));
                } else {
                    $base->where('billings.status', '!=', Billing::STATUS_VOID);
                }

                if ($filter->has('bill_type')) {
                    if ($filter->get('bill_type') === 'insurance') {
                        $base->where('billings.is_insurance_bill', true);
                    } else {
                        $base->where(fn ($q) => $q->where('billings.is_insurance_bill', false)->orWhereNull('billings.is_insurance_bill'));
                    }
                }

                if ($filter->has('service')) {
                    $base->where('billings.service', 'LIKE', $filter->get('service').'%');
                }

                if ($filter->has('plan_id')) {
                    $base->where('billings.plan_id', $filter->get('plan_id'));
                }

                $rows = (clone $base)
                    ->select([
                        'billings.id as id',
                        'billings.created_at',
                        'billings.bill_ref',
                        'billings.service',
                        'billings.amount',
                        'billings.payable_amount',
                        'billings.gross_amount',
                        'billings.covered_amount',
                        'billings.status',
                        'billings.is_insurance_bill',
                        'hmo_plans.name as plan_name',
                        'patients.hospital_no',
                        'users.firstname',
                        'users.lastname',
                        'branches.name as branch_name',
                    ])
                    ->orderByDesc('billings.created_at');

                return [
                    'total_revenue' => (clone $base)->selectRaw('SUM(COALESCE(billings.gross_amount, billings.amount)) as total')->value('total') ?? 0,
                    'rows' => $this->paginate($rows, $filter)->through(fn ($row) => tap($row, function ($row) {
                        $row->payer_name = $row->is_insurance_bill
                            ? ($row->plan_name ?: 'Insurance')
                            : 'Self Pay';
                        $row->charge_amount = $row->gross_amount ?? $row->amount;
                    })),
                ];
            },
            columns: ['Date', 'Service', 'Payer', 'Charge', 'Branch'],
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
                    'cashier_summary' => (clone $base)
                        ->selectRaw('payments.user_id, users.firstname, users.lastname, payments.payment_method, SUM(payments.paying_amount) as total, COUNT(*) as count')
                        ->groupBy('payments.user_id', 'users.firstname', 'users.lastname', 'payments.payment_method')
                        ->orderByDesc('total')
                        ->get()
                        ->map(function ($row) {
                            $row->method_name = $this->paymentMethods->name($row->payment_method);

                            return $row;
                        }),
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
                    ->leftJoin('users as cancel_users', 'billings.cancelled_by', '=', 'cancel_users.id')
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
                        'cancel_users.firstname as cancelled_by_firstname',
                        'cancel_users.lastname as cancelled_by_lastname',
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
            columns: ['Cancelled', 'Patient', 'Service', 'Amount', 'Reason', 'Cancelled By'],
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
                    'hmo_group_id' => 'hmo_plans.hmo_id',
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
                    'group_plans' => (clone $base)
                        ->selectRaw('hmo_groups.id as hmo_id, hmo_groups.name as hmo_name, hmo_plans.id as plan_id, hmo_plans.name as plan_name, COUNT(*) as enrollees')
                        ->selectRaw("SUM(CASE WHEN LOWER(COALESCE(patients.dependent, 'no')) = 'yes' THEN 1 ELSE 0 END) as dependents")
                        ->groupBy('hmo_groups.id', 'hmo_groups.name', 'hmo_plans.id', 'hmo_plans.name')
                        ->orderBy('hmo_groups.name')
                        ->orderBy('hmo_plans.name')
                        ->get(),
                    'hmo_groups' => (clone $base)
                        ->selectRaw('hmo_groups.id as id, hmo_groups.name as name, COUNT(*) as count')
                        ->groupBy('hmo_groups.id', 'hmo_groups.name')
                        ->orderBy('hmo_groups.name')
                        ->get(),
                    'rows' => $this->paginate($rows, $filter),
                ];
            },
            columns: ['Patient', 'Hospital No', 'Member No', 'Plan', 'HMO', 'Dependent', 'Valid From', 'Valid To'],
            view: 'reports.enrollees',
        ));
    }

    private function registerPhase5(): void
    {
        $this->registerDental();
        $this->registerOphthalmology();
        $this->registerAntenatal();
        $this->registerDialysis();
        $this->registerRadiologists();
    }

    private function registerRadiologists(): void
    {
        $this->register(new ReportDefinition(
            key: 'radiologists',
            label: 'Radiologists report',
            query: function (ReportFilter $filter): array {
                [$start, $end] = $filter->dateRange();

                $earnings = RadiologistEarning::query()
                    ->whereBetween('radiologist_earnings.created_at', [$start, $end]);

                $rows = (clone $earnings)
                    ->leftJoin('radiologist_profiles', 'radiologist_earnings.radiologist_profile_id', '=', 'radiologist_profiles.id')
                    ->leftJoin('users', 'radiologist_profiles.user_id', '=', 'users.id')
                    ->select([
                        'radiologist_earnings.id as id',
                        'radiologist_earnings.created_at',
                        'radiologist_earnings.amount',
                        'radiologist_earnings.status',
                        'users.firstname',
                        'users.lastname',
                    ])
                    ->orderByDesc('radiologist_earnings.created_at');

                return [
                    'total_radiologists' => RadiologistProfile::where('is_active', true)->count(),
                    'total_reports' => (clone $earnings)->count(),
                    'total_earnings' => (clone $earnings)->sum('radiologist_earnings.amount'),
                    'paid_earnings' => (clone $earnings)->where('radiologist_earnings.status', 'paid')->sum('radiologist_earnings.amount'),
                    'pending_earnings' => (clone $earnings)->where('radiologist_earnings.status', 'pending')->sum('radiologist_earnings.amount'),
                    'radiologists_performance' => RadiologistProfile::with(['user', 'earnings' => function ($query) use ($start, $end) {
                        $query->whereBetween('created_at', [$start, $end]);
                    }])
                        ->get()
                        ->map(function (RadiologistProfile $radiologist) {
                            return [
                                'name' => trim(($radiologist->user?->firstname ?? '').' '.($radiologist->user?->lastname ?? '')) ?: 'Unknown',
                                'reports_count' => $radiologist->earnings->count(),
                                'total_earnings' => (float) $radiologist->earnings->sum('amount'),
                                'paid_earnings' => (float) $radiologist->earnings->where('status', 'paid')->sum('amount'),
                                'pending_earnings' => (float) $radiologist->earnings->where('status', 'pending')->sum('amount'),
                            ];
                        })
                        ->values(),
                    'earnings_by_status' => (clone $earnings)
                        ->selectRaw('radiologist_earnings.status, COUNT(*) as count, SUM(radiologist_earnings.amount) as total')
                        ->groupBy('radiologist_earnings.status')
                        ->get(),
                    'daily_reports' => (clone $earnings)
                        ->selectRaw('DATE(radiologist_earnings.created_at) as date, COUNT(*) as count, SUM(radiologist_earnings.amount) as total')
                        ->groupBy('date')
                        ->orderBy('date')
                        ->get(),
                    'rows' => $this->paginate($rows, $filter),
                ];
            },
            columns: ['Recorded', 'Radiologist', 'Amount', 'Status'],
            view: 'reports.radiologists',
        ));
    }

    private function registerDental(): void
    {
        $this->register(new ReportDefinition(
            key: 'dental',
            label: 'Dental report',
            query: function (ReportFilter $filter): array {
                $base = $this->dentalBase($filter);
                $procedures = (clone $base)->leftJoin(
                    'dental_procedures_performed as dpp',
                    'dpp.dental_record_id',
                    '=',
                    'dental_records.id'
                );

                return [
                    'total_records' => (clone $base)->count('dental_records.id'),
                    'unique_patients' => (clone $base)->distinct()->count('dental_records.patient_id'),
                    'total_procedures' => (clone $procedures)->count('dpp.id'),
                    'records_by_diagnosis' => (clone $base)
                        ->selectRaw("COALESCE(dental_records.diagnosis, 'Not recorded') as label, COUNT(*) as count")
                        ->groupBy('label')
                        ->orderByDesc('count')
                        ->get(),
                    'daily_records' => (clone $base)
                        ->selectRaw('DATE(dental_records.visit_date) as date, COUNT(*) as count')
                        ->groupBy('date')
                        ->orderBy('date')
                        ->get(),
                    'rows' => $this->paginate(
                        (clone $base)->select($this->dentalColumns())->orderByDesc('dental_records.visit_date'),
                        $filter
                    ),
                ];
            },
            columns: ['Visit Date', 'Patient', 'Hospital No', 'Clinician', 'Diagnosis', 'Treatment Plan'],
            view: 'reports.dental',
        ));

        $this->register(new ReportDefinition(
            key: 'dental.procedures',
            label: 'Dental procedures',
            query: function (ReportFilter $filter): LengthAwarePaginator {
                [$start, $end] = $filter->dateRange();

                $query = DentalProcedurePerformed::query()
                    ->join('dental_records', 'dental_procedures_performed.dental_record_id', '=', 'dental_records.id')
                    ->join('patients', 'dental_records.patient_id', '=', 'patients.id')
                    ->leftJoin('users', 'patients.user_id', '=', 'users.id')
                    ->leftJoin('dental_procedures', 'dental_procedures_performed.procedure_id', '=', 'dental_procedures.id')
                    ->whereNull('dental_records.deleted_at')
                    ->whereBetween('dental_records.visit_date', [$start, $end])
                    ->select([
                        'dental_procedures_performed.id as id',
                        'dental_records.visit_date',
                        'patients.hospital_no',
                        'users.firstname',
                        'users.lastname',
                        'dental_procedures.name as procedure_name',
                        'dental_procedures_performed.tooth_number',
                        'dental_procedures_performed.status',
                        'dental_procedures_performed.notes',
                    ]);

                // The joined child tables do not carry a branch, so scope by
                // the parent dental record exactly like the page-level report.
                $filter->applyBranchScope($query, 'dental_records.branch_id');
                $this->applyFilters($query, $filter, [
                    'procedure_id' => 'dental_procedures_performed.procedure_id',
                ]);
                $this->applyStatusFilter($query, $filter, 'dental_procedures_performed.status');

                return $this->paginate($query->orderByDesc('dental_records.visit_date'), $filter);
            },
            columns: ['Visit Date', 'Patient', 'Hospital No', 'Procedure', 'Tooth', 'Status', 'Notes'],
        ));
    }

    private function registerOphthalmology(): void
    {
        $this->register(new ReportDefinition(
            key: 'ophthalmology',
            label: 'Ophthalmology report',
            query: function (ReportFilter $filter): array {
                $base = $this->ophthalmologyBase($filter);
                $procedures = (clone $base)->leftJoin(
                    'ophthalmology_procedures_performed as opp',
                    'opp.ophthalmology_record_id',
                    '=',
                    'ophthalmology_records.id'
                );

                return [
                    'total_records' => (clone $base)->count('ophthalmology_records.id'),
                    'unique_patients' => (clone $base)->distinct()->count('ophthalmology_records.patient_id'),
                    'total_procedures' => (clone $procedures)->count('opp.id'),
                    'records_by_diagnosis' => (clone $base)
                        ->selectRaw("COALESCE(ophthalmology_records.diagnosis, 'Not recorded') as label, COUNT(*) as count")
                        ->groupBy('label')
                        ->orderByDesc('count')
                        ->get(),
                    'daily_records' => (clone $base)
                        ->selectRaw('DATE(ophthalmology_records.visit_date) as date, COUNT(*) as count')
                        ->groupBy('date')
                        ->orderBy('date')
                        ->get(),
                    'rows' => $this->paginate(
                        (clone $base)->select($this->ophthalmologyColumns())->orderByDesc('ophthalmology_records.visit_date'),
                        $filter
                    ),
                ];
            },
            columns: ['Visit Date', 'Patient', 'Hospital No', 'Clinician', 'Diagnosis', 'Treatment Plan'],
            view: 'reports.ophthalmology',
        ));

        $this->register(new ReportDefinition(
            key: 'ophthalmology.procedures',
            label: 'Ophthalmology procedures',
            query: function (ReportFilter $filter): LengthAwarePaginator {
                [$start, $end] = $filter->dateRange();

                $query = OphthalmologyProcedurePerformed::query()
                    ->join('ophthalmology_records', 'ophthalmology_procedures_performed.ophthalmology_record_id', '=', 'ophthalmology_records.id')
                    ->join('patients', 'ophthalmology_records.patient_id', '=', 'patients.id')
                    ->leftJoin('users', 'patients.user_id', '=', 'users.id')
                    ->leftJoin('ophthalmology_procedures', 'ophthalmology_procedures_performed.procedure_id', '=', 'ophthalmology_procedures.id')
                    ->whereNull('ophthalmology_records.deleted_at')
                    ->whereBetween('ophthalmology_records.visit_date', [$start, $end])
                    ->select([
                        'ophthalmology_procedures_performed.id as id',
                        'ophthalmology_records.visit_date',
                        'patients.hospital_no',
                        'users.firstname',
                        'users.lastname',
                        'ophthalmology_procedures.name as procedure_name',
                        'ophthalmology_procedures_performed.status',
                        'ophthalmology_procedures_performed.notes',
                    ]);

                $filter->applyBranchScope($query, 'ophthalmology_records.branch_id');
                $this->applyFilters($query, $filter, [
                    'procedure_id' => 'ophthalmology_procedures_performed.procedure_id',
                ]);
                $this->applyStatusFilter($query, $filter, 'ophthalmology_procedures_performed.status');

                return $this->paginate($query->orderByDesc('ophthalmology_records.visit_date'), $filter);
            },
            columns: ['Visit Date', 'Patient', 'Hospital No', 'Procedure', 'Status', 'Notes'],
        ));
    }

    private function registerAntenatal(): void
    {
        $this->register(new ReportDefinition(
            key: 'antenatal',
            label: 'Antenatal register',
            query: function (ReportFilter $filter): array {
                $base = $this->antenatalBase($filter);

                return [
                    'total_enrollments' => (clone $base)->count('antenatal_enrollments.id'),
                    'active_enrollments' => (clone $base)->where('antenatal_enrollments.is_active', true)->count('antenatal_enrollments.id'),
                    'completed_enrollments' => (clone $base)->where('antenatal_enrollments.is_active', false)->count('antenatal_enrollments.id'),
                    'unique_patients' => (clone $base)->distinct()->count('antenatal_enrollments.patient_id'),
                    'enrollments_by_package' => (clone $base)
                        ->selectRaw('COALESCE(antenatal_packages.name, ?) as label, COUNT(*) as count', ['No package'])
                        ->groupBy('label')
                        ->orderByDesc('count')
                        ->get(),
                    'daily_enrollments' => (clone $base)
                        ->selectRaw('DATE(antenatal_enrollments.start_date) as date, COUNT(*) as count')
                        ->groupBy('date')
                        ->orderBy('date')
                        ->get(),
                    'rows' => $this->paginate(
                        (clone $base)->select($this->antenatalColumns())->orderByDesc('antenatal_enrollments.start_date'),
                        $filter
                    ),
                ];
            },
            columns: ['Enrolled', 'Enrollment No', 'Patient', 'Hospital No', 'Package', 'LMP', 'EDD', 'Status'],
            view: 'reports.antenatal',
        ));

        $this->register(new ReportDefinition(
            key: 'antenatal.visits',
            label: 'Antenatal visits',
            query: function (ReportFilter $filter): LengthAwarePaginator {
                [$start, $end] = $filter->dateRange();

                $query = AntenatalVisit::query()
                    ->join('antenatal_enrollments', 'antenatal_visits.antenatal_enrollment_id', '=', 'antenatal_enrollments.id')
                    ->join('patients', 'antenatal_visits.patient_id', '=', 'patients.id')
                    ->leftJoin('users', 'patients.user_id', '=', 'users.id')
                    ->leftJoin('users as authors', 'antenatal_visits.user_id', '=', 'authors.id')
                    ->leftJoin('antenatal_packages', 'antenatal_enrollments.antenatal_package_id', '=', 'antenatal_packages.id')
                    ->whereNull('antenatal_visits.deleted_at')
                    ->whereBetween('antenatal_visits.visit_date', [$start, $end])
                    ->select([
                        'antenatal_visits.id as id',
                        'antenatal_visits.visit_date',
                        'antenatal_visits.visit_no',
                        'antenatal_visits.status',
                        'antenatal_visits.weight_kg',
                        'antenatal_visits.systolic',
                        'antenatal_visits.diastolic',
                        'antenatal_visits.pulse',
                        'antenatal_enrollments.enrollment_no',
                        'patients.hospital_no',
                        'users.firstname',
                        'users.lastname',
                        'authors.firstname as author_firstname',
                        'authors.lastname as author_lastname',
                        'antenatal_packages.name as package_name',
                    ]);

                $filter->applyBranchScope($query, 'antenatal_visits.branch_id');
                $this->applyFilters($query, $filter, [
                    'enrollment_id' => 'antenatal_visits.antenatal_enrollment_id',
                    'package_id' => 'antenatal_enrollments.antenatal_package_id',
                ]);
                $this->applyStatusFilter($query, $filter, 'antenatal_visits.status');

                return $this->paginate($query->orderByDesc('antenatal_visits.visit_date'), $filter);
            },
            columns: ['Visit', 'Enrollment', 'Patient', 'Hospital No', 'Package', 'Weight', 'BP', 'Pulse', 'Author', 'Status'],
        ));
    }

    private function registerDialysis(): void
    {
        $this->register(new ReportDefinition(
            key: 'dialysis',
            label: 'Dialysis register',
            query: function (ReportFilter $filter): array {
                $base = $this->dialysisBase($filter);
                $utilisation = $this->dialysisUtilisation($filter);

                return array_merge($utilisation, [
                    'rows' => $this->paginate(
                        (clone $base)->select($this->dialysisColumns())->orderByDesc('dialysis_sessions.scheduled_at'),
                        $filter
                    ),
                ]);
            },
            columns: ['Scheduled', 'Session No', 'Patient', 'Hospital No', 'Station', 'Machine', 'Status', 'Outcome', 'Amount'],
            view: 'reports.dialysis',
        ));

        $this->register(new ReportDefinition(
            key: 'dialysis.utilisation',
            label: 'Dialysis utilisation',
            query: function (ReportFilter $filter): array {
                return $this->dialysisUtilisation($filter);
            },
            columns: ['Type', 'Resource', 'Sessions', 'Completed', 'Cancelled', 'Hours'],
            view: 'reports.dialysis',
        ));
    }

    /** Shared filtered query for the dental page and its procedure tab. */
    private function dentalBase(ReportFilter $filter): Builder
    {
        [$start, $end] = $filter->dateRange();

        $query = DentalRecord::query()
            ->leftJoin('patients', 'dental_records.patient_id', '=', 'patients.id')
            ->leftJoin('users', 'patients.user_id', '=', 'users.id')
            ->leftJoin('users as clinicians', 'dental_records.user_id', '=', 'clinicians.id')
            ->leftJoin('branches', 'dental_records.branch_id', '=', 'branches.id')
            ->whereBetween('dental_records.visit_date', [$start, $end]);

        $filter->applyBranchScope($query, 'dental_records.branch_id');
        $this->applyFilters($query, $filter, ['user_id' => 'dental_records.user_id']);

        if ($filter->has('procedure_id')) {
            $query->whereHas('proceduresPerformed', function ($procedure) use ($filter) {
                $procedure->where('procedure_id', $filter->get('procedure_id'));
            });
        }

        return $query;
    }

    /** @return array<int, string> */
    private function dentalColumns(): array
    {
        return [
            'dental_records.id as id',
            'dental_records.visit_date',
            'patients.hospital_no',
            'users.firstname',
            'users.lastname',
            'clinicians.firstname as clinician_firstname',
            'clinicians.lastname as clinician_lastname',
            'dental_records.diagnosis',
            'dental_records.treatment_plan',
            'branches.name as branch_name',
        ];
    }

    /** Shared filtered query for the ophthalmology page and its procedure tab. */
    private function ophthalmologyBase(ReportFilter $filter): Builder
    {
        [$start, $end] = $filter->dateRange();

        $query = OphthalmologyRecord::query()
            ->leftJoin('patients', 'ophthalmology_records.patient_id', '=', 'patients.id')
            ->leftJoin('users', 'patients.user_id', '=', 'users.id')
            ->leftJoin('users as clinicians', 'ophthalmology_records.user_id', '=', 'clinicians.id')
            ->leftJoin('branches', 'ophthalmology_records.branch_id', '=', 'branches.id')
            ->whereBetween('ophthalmology_records.visit_date', [$start, $end]);

        $filter->applyBranchScope($query, 'ophthalmology_records.branch_id');
        $this->applyFilters($query, $filter, ['user_id' => 'ophthalmology_records.user_id']);

        if ($filter->has('procedure_id')) {
            $query->whereHas('proceduresPerformed', function ($procedure) use ($filter) {
                $procedure->where('procedure_id', $filter->get('procedure_id'));
            });
        }

        return $query;
    }

    /** @return array<int, string> */
    private function ophthalmologyColumns(): array
    {
        return [
            'ophthalmology_records.id as id',
            'ophthalmology_records.visit_date',
            'patients.hospital_no',
            'users.firstname',
            'users.lastname',
            'clinicians.firstname as clinician_firstname',
            'clinicians.lastname as clinician_lastname',
            'ophthalmology_records.diagnosis',
            'ophthalmology_records.treatment_plan',
            'branches.name as branch_name',
        ];
    }

    /** Shared filtered query for the ANC register and visit tab. */
    private function antenatalBase(ReportFilter $filter): Builder
    {
        [$start, $end] = $filter->dateRange();

        $query = AntenatalEnrollment::query()
            ->leftJoin('patients', 'antenatal_enrollments.patient_id', '=', 'patients.id')
            ->leftJoin('users', 'patients.user_id', '=', 'users.id')
            ->leftJoin('antenatal_packages', 'antenatal_enrollments.antenatal_package_id', '=', 'antenatal_packages.id')
            ->leftJoin('branches', 'antenatal_enrollments.branch_id', '=', 'branches.id')
            ->whereBetween('antenatal_enrollments.start_date', [$start, $end]);

        $filter->applyBranchScope($query, 'antenatal_enrollments.branch_id');
        $this->applyFilters($query, $filter, ['package_id' => 'antenatal_enrollments.antenatal_package_id']);
        $this->applyStatusFilter($query, $filter, 'antenatal_enrollments.is_active', true);

        return $query;
    }

    /** @return array<int, string> */
    private function antenatalColumns(): array
    {
        return [
            'antenatal_enrollments.id as id',
            'antenatal_enrollments.start_date',
            'antenatal_enrollments.enrollment_no',
            'patients.hospital_no',
            'users.firstname',
            'users.lastname',
            'antenatal_packages.name as package_name',
            'antenatal_enrollments.lmp',
            DB::raw("CASE WHEN antenatal_enrollments.is_active = 1 THEN 'Active' ELSE 'Completed' END as status"),
            'branches.name as branch_name',
        ];
    }

    /** Shared filtered query for the dialysis register and utilisation tab. */
    private function dialysisBase(ReportFilter $filter): Builder
    {
        [$start, $end] = $filter->dateRange();

        $query = DialysisSession::query()
            ->join('patients', 'dialysis_sessions.patient_id', '=', 'patients.id')
            ->leftJoin('users', 'patients.user_id', '=', 'users.id')
            ->leftJoin('dialysis_stations', 'dialysis_sessions.station_id', '=', 'dialysis_stations.id')
            ->leftJoin('dialysis_machines', 'dialysis_sessions.machine_id', '=', 'dialysis_machines.id')
            ->leftJoin('branches', 'dialysis_sessions.branch_id', '=', 'branches.id')
            ->whereBetween('dialysis_sessions.scheduled_at', [$start, $end]);

        $filter->applyBranchScope($query, 'dialysis_sessions.branch_id');
        $this->applyFilters($query, $filter, [
            'station_id' => 'dialysis_sessions.station_id',
            'machine_id' => 'dialysis_sessions.machine_id',
        ]);
        $this->applyStatusFilter($query, $filter, 'dialysis_sessions.status');

        return $query;
    }

    /** @return array<int, string> */
    private function dialysisColumns(): array
    {
        return [
            'dialysis_sessions.id as id',
            'dialysis_sessions.scheduled_at',
            'dialysis_sessions.session_no',
            'patients.hospital_no',
            'users.firstname',
            'users.lastname',
            'dialysis_stations.name as station_name',
            'dialysis_machines.serial_no as machine_serial',
            'dialysis_sessions.status',
            'dialysis_sessions.outcome',
            'dialysis_sessions.amount_billed',
            'dialysis_sessions.bill_ref',
            'branches.name as branch_name',
        ];
    }

    /**
     * Utilisation is derived from the same filtered sessions as the register,
     * so resource totals can never disagree with the detail table.
     *
     * @return array<string, mixed>
     */
    private function dialysisUtilisation(ReportFilter $filter): array
    {
        $sessions = (clone $this->dialysisBase($filter))
            ->select([
                'dialysis_sessions.id as id',
                'dialysis_sessions.station_id',
                'dialysis_sessions.machine_id',
                'dialysis_sessions.started_at',
                'dialysis_sessions.ended_at',
                'dialysis_sessions.status',
                'dialysis_sessions.outcome',
                'dialysis_stations.name as station_name',
                'dialysis_machines.serial_no as machine_serial',
            ])
            ->get();

        $byStation = $sessions->groupBy(fn ($session) => $session->station_name ?: 'Unassigned')
            ->map(fn (Collection $group) => [
                'label' => $group->first()->station_name ?: 'Unassigned',
                'sessions' => $group->count(),
                'completed' => $group->where('status', DialysisSession::STATUS_COMPLETED)->count(),
                'cancelled' => $group->where('status', DialysisSession::STATUS_CANCELLED)->count(),
                'hours' => $this->sessionHours($group),
            ])
            ->sortByDesc('sessions')
            ->values();

        $byMachine = $sessions->groupBy(fn ($session) => $session->machine_serial ?: 'Unassigned')
            ->map(fn (Collection $group) => [
                'label' => $group->first()->machine_serial ?: 'Unassigned',
                'sessions' => $group->count(),
                'completed' => $group->where('status', DialysisSession::STATUS_COMPLETED)->count(),
                'cancelled' => $group->where('status', DialysisSession::STATUS_CANCELLED)->count(),
                'hours' => $this->sessionHours($group),
            ])
            ->sortByDesc('sessions')
            ->values();

        $outcomes = $sessions->groupBy(fn ($session) => $session->outcome ?: 'Not recorded')
            ->map(fn (Collection $group, string $outcome) => [
                'label' => $outcome,
                'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->values();

        $rows = $byStation->map(fn (array $row) => ['type' => 'Station'] + $row)
            ->concat($byMachine->map(fn (array $row) => ['type' => 'Machine'] + $row))
            ->values();

        return [
            'sessions' => $sessions->count(),
            'completed' => $sessions->where('status', DialysisSession::STATUS_COMPLETED)->count(),
            'cancelled' => $sessions->where('status', DialysisSession::STATUS_CANCELLED)->count(),
            'hours' => $this->sessionHours($sessions),
            'by_station' => $byStation,
            'by_machine' => $byMachine,
            'outcomes' => $outcomes,
            'rows' => $rows,
        ];
    }

    /** @param Collection<int, mixed> $sessions */
    private function sessionHours(Collection $sessions): float
    {
        return round($sessions->sum(function ($session) {
            if (!$session->started_at || !$session->ended_at) {
                return 0;
            }

            return max(0, $session->started_at->diffInMinutes($session->ended_at)) / 60;
        }), 1);
    }

    /**
     * `status=all` is the module reports' "no filter" value; boolean columns
     * also accept the legacy 1/0 and active/completed wording.
     */
    private function applyStatusFilter(Builder $query, ReportFilter $filter, string $column, bool $boolean = false): void
    {
        if (!$filter->has('status') || $filter->get('status') === 'all') {
            return;
        }

        $value = $filter->get('status');

        if ($boolean) {
            $truthy = ['1', 'true', 'active', 'completed'];

            $query->where($column, in_array(strtolower((string) $value), $truthy, true));

            return;
        }

        $query->where($column, $value);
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

}
