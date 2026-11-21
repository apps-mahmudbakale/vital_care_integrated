<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            if (!Schema::hasColumn('billings', 'is_transferred')) {
                $table->boolean('is_transferred')->default(false)->after('is_approved');
            }
            if (!Schema::hasColumn('billings', 'transferred_at')) {
                $table->timestamp('transferred_at')->nullable()->after('is_transferred');
            }
            if (!Schema::hasColumn('billings', 'written_off_amount')) {
                $table->decimal('written_off_amount', 15, 2)->default(0)->after('payable_amount');
            }
            if (!Schema::hasColumn('billings', 'cancelled_reason')) {
                $table->string('cancelled_reason', 255)->nullable()->after('transferred_at');
            }
            if (!Schema::hasColumn('billings', 'admission_id')) {
                $table->foreignId('admission_id')->nullable()->after('bill_ref')->constrained('admissions')->nullOnDelete();
            }
        });

        // Existing bed charges were written as "BED-CHARGE-{admission}-{Ymd}"; link them to their admission.
        // The referenced admission can be missing on long-lived databases (for
        // example after an admissions cleanup), so skip orphans instead of
        // violating the new foreign key and aborting the migration.
        DB::table('billings')
            ->where('bill_ref', 'like', 'BED-CHARGE-%')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $parts = explode('-', (string) $row->bill_ref);
                    if (!isset($parts[2]) || !ctype_digit($parts[2])) {
                        continue;
                    }

                    $admissionId = (int) $parts[2];
                    if (!DB::table('admissions')->where('id', $admissionId)->exists()) {
                        continue;
                    }

                    DB::table('billings')->where('id', $row->id)->update(['admission_id' => $admissionId]);
                }
            });

        Schema::table('billings', function (Blueprint $table) {
            if (!Schema::hasIndex('billings', 'billings_insurance_review_idx')) {
                $table->index(['is_insurance_bill', 'is_approved', 'status'], 'billings_insurance_review_idx');
            }
            if (!Schema::hasIndex('billings', 'billings_admission_status_idx')) {
                $table->index(['admission_id', 'status'], 'billings_admission_status_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            $table->dropIndex('billings_insurance_review_idx');
            $table->dropIndex('billings_admission_status_idx');
            $table->dropForeign(['admission_id']);
            $table->dropColumn(['admission_id', 'is_transferred', 'transferred_at', 'written_off_amount', 'cancelled_reason']);
        });
    }
};
