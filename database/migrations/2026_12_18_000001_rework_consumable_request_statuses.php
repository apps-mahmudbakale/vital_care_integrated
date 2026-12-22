<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consumable_requests', function (Blueprint $table) {
            $table->foreignId('batch_id')->nullable()->after('consumable_id')
                ->constrained('consumable_batches')->nullOnDelete();
            $table->text('cancellation_reason')->nullable()->after('notes');
        });

        DB::statement("ALTER TABLE consumable_requests MODIFY status ENUM('pending','packaged','done','cancelled') NOT NULL DEFAULT 'pending'");
        DB::table('consumable_requests')->where('status', 'dispensed')->update(['status' => 'done']);
    }

    public function down(): void
    {
        DB::table('consumable_requests')->where('status', 'packaged')->update(['status' => 'dispensed']);
        DB::table('consumable_requests')->where('status', 'done')->update(['status' => 'dispensed']);
        DB::statement("ALTER TABLE consumable_requests MODIFY status ENUM('pending','dispensed','cancelled') NOT NULL DEFAULT 'pending'");

        Schema::table('consumable_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('batch_id');
            $table->dropColumn('cancellation_reason');
        });
    }
};
