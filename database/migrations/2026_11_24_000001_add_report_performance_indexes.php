<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Composite indexes matching the predicates used by ReportRegistry. Each
     * entry is guarded so fresh and long-lived databases converge safely.
     *
     * @var array<string, array{0: string, 1: array<int, string>}>
     */
    private const INDEXES = [
        // Phase 1-3 detail and financial reports.
        'billings_report_created_idx' => ['billings', ['branch_id', 'created_at', 'status']],
        'billings_report_cancelled_idx' => ['billings', ['branch_id', 'status', 'updated_at']],
        'payments_report_created_idx' => ['payments', ['created_at']],
        'payments_report_billing_idx' => ['payments', ['billing_id', 'created_at']],
        'payments_report_cashpoint_idx' => ['payments', ['cashpoint_id', 'created_at']],
        'payments_report_user_idx' => ['payments', ['user_id', 'created_at']],
        'payments_report_method_idx' => ['payments', ['payment_method', 'created_at']],
        'queue_entries_report_idx' => ['queue_entries', ['branch_id', 'service_type', 'status', 'queue_entry_time']],
        'patient_medical_reports_report_idx' => ['patient_medical_reports', ['branch_id', 'status', 'created_at']],
        'online_consultations_report_status_idx' => ['online_consultations', ['status', 'created_at']],
        'online_consultations_report_specialty_idx' => ['online_consultations', ['specialty_id', 'created_at']],
        'online_consultations_report_doctor_idx' => ['online_consultations', ['doctor_id', 'created_at']],
        'admissions_report_idx' => ['admissions', ['branch_id', 'admitted_at', 'status', 'ward_id', 'outcome']],
        'vital_readings_report_patient_idx' => ['vital_readings', ['patient_id', 'created_at']],
        'vital_readings_report_reference_idx' => ['vital_readings', ['vital_reference_id', 'created_at']],
        'appointments_report_start_idx' => ['appointments', ['branch_id', 'start_at', 'status']],
        'appointments_report_patient_idx' => ['appointments', ['patient_id', 'start_at']],
        'drug_requests_report_idx' => ['drug_requests', ['branch_id', 'created_at', 'status', 'store_id']],
        'lab_requests_report_idx' => ['lab_requests', ['branch_id', 'created_at', 'status', 'test_id', 'priority']],
        'radiology_requests_report_idx' => ['radiology_requests', ['branch_id', 'created_at', 'status', 'radiology_test_id', 'priority']],
        'check_ins_report_idx' => ['check_ins', ['branch_id', 'check_in_date', 'status', 'clinic_id', 'specialty_id']],

        // Phase 5 specialty reports.
        'dental_records_report_idx' => ['dental_records', ['branch_id', 'visit_date']],
        'dental_procedures_performed_report_idx' => ['dental_procedures_performed', ['dental_record_id', 'procedure_id', 'status']],
        'ophthalmology_records_report_idx' => ['ophthalmology_records', ['branch_id', 'visit_date']],
        'ophthalmology_procedures_performed_report_idx' => ['ophthalmology_procedures_performed', ['ophthalmology_record_id', 'procedure_id', 'status']],
        'antenatal_enrollments_report_idx' => ['antenatal_enrollments', ['branch_id', 'start_date', 'is_active', 'antenatal_package_id']],
        'antenatal_visits_report_idx' => ['antenatal_visits', ['branch_id', 'visit_date', 'antenatal_enrollment_id', 'status']],
        'dialysis_sessions_report_idx' => ['dialysis_sessions', ['branch_id', 'scheduled_at', 'status', 'station_id', 'machine_id']],
        'radiologist_earnings_report_idx' => ['radiologist_earnings', ['created_at', 'status']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $name => [$table, $columns]) {
            $this->addIndex($table, $columns, $name);
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::INDEXES, true) as $name => [$table]) {
            if (! Schema::hasTable($table) || ! Schema::hasIndex($table, $name)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($name) {
                $blueprint->dropIndex($name);
            });
        }
    }

    /** @param array<int, string> $columns */
    private function addIndex(string $table, array $columns, string $name): void
    {
        if (! Schema::hasTable($table) || Schema::hasIndex($table, $name)) {
            return;
        }

        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return;
            }
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $name) {
            $blueprint->index($columns, $name);
        });
    }
};
