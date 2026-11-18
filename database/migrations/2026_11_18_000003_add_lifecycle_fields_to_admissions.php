<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            if (!Schema::hasColumn('admissions', 'admission_no')) {
                $table->string('admission_no', 40)->nullable()->unique()->after('id');
            }
            if (!Schema::hasColumn('admissions', 'consultant_id')) {
                $table->foreignId('consultant_id')->nullable()->after('bed_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('admissions', 'outcome')) {
                $table->string('outcome', 30)->nullable()->after('reason');
            }
            if (!Schema::hasColumn('admissions', 'cause_of_death')) {
                $table->text('cause_of_death')->nullable()->after('outcome');
            }
            if (!Schema::hasColumn('admissions', 'is_critical')) {
                $table->boolean('is_critical')->default(false)->after('cause_of_death');
            }
            if (!Schema::hasColumn('admissions', 'discharged_by')) {
                $table->foreignId('discharged_by')->nullable()->after('discharged_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('admissions', 'settlement_waiver_reason')) {
                $table->text('settlement_waiver_reason')->nullable()->after('discharged_by');
            }
            // Per-day bed charge scheduler bookkeeping.
            if (!Schema::hasColumn('admissions', 'bed_charged_through')) {
                $table->date('bed_charged_through')->nullable()->after('admitted_at');
            }
            if (!Schema::hasColumn('admissions', 'expected_discharge_at')) {
                $table->timestamp('expected_discharge_at')->nullable()->after('bed_charged_through');
            }
            if (!Schema::hasColumn('admissions', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            }
        });

        if (!Schema::hasTable('admission_transfers')) {
            Schema::create('admission_transfers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('admission_id')->constrained('admissions')->cascadeOnDelete();
                $table->foreignId('from_ward_id')->nullable()->constrained('wards')->nullOnDelete();
                $table->foreignId('from_bed_id')->nullable()->constrained('beds')->nullOnDelete();
                $table->foreignId('to_ward_id')->nullable()->constrained('wards')->nullOnDelete();
                $table->foreignId('to_bed_id')->nullable()->constrained('beds')->nullOnDelete();
                $table->timestamp('transferred_at');
                $table->text('reason')->nullable();
                $table->foreignId('transferred_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_transfers');
        Schema::table('admissions', function (Blueprint $table) {
            $table->dropForeign(['consultant_id']);
            $table->dropForeign(['discharged_by']);
            $table->dropForeign(['branch_id']);
            $table->dropColumn([
                'admission_no', 'consultant_id', 'outcome', 'cause_of_death', 'is_critical',
                'discharged_by', 'settlement_waiver_reason', 'bed_charged_through',
                'expected_discharge_at', 'branch_id',
            ]);
        });
    }
};
